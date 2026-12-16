<?php

namespace App\Services\Sap;

use App\Models\FleetItem;
use App\Models\SapUpload;

/**
 * Vlootvoorraad (laatste upload "Items With Every Status") voor meters, werkplaats en zoeken.
 * Bezetting = verhuurd / alle machines (zoals Smartview de vloot telt, incl. onderhoud/reparatie).
 */
class VlootData
{
    public function laatste(): ?SapUpload
    {
        return SapUpload::laatste('vloot');
    }

    private ?array $gekoppeldCache = null;

    /**
     * Machines met status "Beschikbaar" in de vlootexport die al als uniek nummer aan een contract hangen (3.4 TYPE
     * "Verhuur", nog niet geleverd): in InspHire NIET beschikbaar (Wim 16-12-2026, luchtslang 86581: 83 → 19).
     * @return array{per: array<string, array<string, int>>, depot: array<string, int>, groep: array<string, int>, totaal: int}
     */
    public function gekoppeld(): array
    {
        if ($this->gekoppeldCache !== null) {
            return $this->gekoppeldCache;
        }
        $leeg = ['per' => [], 'depot' => [], 'groep' => [], 'totaal' => 0];
        $vl = $this->laatste();
        if (! $vl) {
            return $this->gekoppeldCache = $leeg;
        }
        $vast = array_keys(app(VoorraadCheck::class)->vastAanContract());
        $uit = $leeg;
        foreach (array_chunk($vast, 500) as $deel) {
            foreach (FleetItem::where('upload_id', $vl->id)->where('status_key', 'beschikbaar')->whereIn('item_number', $deel)
                ->selectRaw('depot, group_code, COUNT(*) AS n')->groupBy('depot', 'group_code')->get() as $r) {
                $d = (string) $r->depot;
                $g = (string) $r->group_code;
                $uit['per'][$d][$g] = ($uit['per'][$d][$g] ?? 0) + (int) $r->n;
                $uit['depot'][$d] = ($uit['depot'][$d] ?? 0) + (int) $r->n;
                $uit['groep'][$g] = ($uit['groep'][$g] ?? 0) + (int) $r->n;
                $uit['totaal'] += (int) $r->n;
            }
        }

        return $this->gekoppeldCache = $uit;
    }

    /** Aantallen corrigeren: n van 'beschikbaar' naar 'gekoppeld' (totaal blijft gelijk). */
    private static function verschuif(array $st, int $n): array
    {
        $n = min($n, (int) ($st['beschikbaar'] ?? 0));
        $st['beschikbaar'] = (int) ($st['beschikbaar'] ?? 0) - $n;
        $st['gekoppeld'] = (int) ($st['gekoppeld'] ?? 0) + $n;

        return $st;
    }

    /** Totalen, per depot, trend (alle bewaarde samenvattingen) en desgewenst subgroepen van één depot. */
    public function stand(?string $depot = null, int $dagen = 30): array
    {
        $vl = $this->laatste();
        if (! $vl) {
            return ['upload' => null, 'melding' => 'Nog geen vlootvoorraad geüpload.'];
        }
        $depots = app(VoorraadCheck::class)->depots();
        $s = $vl->samenvatting ?? [];
        $gk = $this->gekoppeld();
        $perDepot = collect($s['per_depot'] ?? [])->map(function ($st, $d) use ($depots, $gk) {
            $tot = array_sum($st);
            $st = self::verschuif($st, $gk['depot'][(string) $d] ?? 0);

            return ['depot' => (string) $d, 'naam' => $depots[$d]['naam'] ?? null, 'area' => $depots[$d]['area'] ?? null, 'totaal' => $tot, 'statussen' => $st + array_fill_keys(array_keys(FleetItem::STATUSSEN), 0), 'bezetting' => $tot ? round(100 * ($st['verhuurd'] ?? 0) / $tot, 1) : 0];
        })->sortByDesc('totaal')->values();

        $trend = SapUpload::where('soort', 'vloot')->where('created_at', '>=', now()->subDays($dagen))->orderBy('id')->get()
            ->map(function ($u) use ($depot, $vl, $gk) {
                $st = $depot ? ($u->samenvatting['per_depot'][$depot] ?? []) : array_intersect_key($u->samenvatting ?? [], FleetItem::STATUSSEN);
                $tot = array_sum($st);
                if ($u->id === $vl->id) {
                    $st = self::verschuif($st, $depot ? ($gk['depot'][$depot] ?? 0) : $gk['totaal']);
                }

                return ['moment' => $u->created_at->toDateTimeString(), 'totaal' => $tot, 'verhuurd' => $st['verhuurd'] ?? 0, 'beschikbaar' => $st['beschikbaar'] ?? 0, 'onderhoud' => $st['onderhoud'] ?? 0, 'reparatie' => $st['reparatie'] ?? 0, 'onderweg' => $st['onderweg'] ?? 0, 'bezetting' => $tot ? round(100 * ($st['verhuurd'] ?? 0) / $tot, 1) : 0];
            })->filter(fn ($t) => $t['totaal'] > 0)->values();

        $totalen = array_intersect_key($s, FleetItem::STATUSSEN);
        $tot = array_sum($totalen);
        $totalen = self::verschuif($totalen, $gk['totaal']);
        if ($depot) {
            $totalen = ($s['per_depot'][$depot] ?? []) + array_fill_keys(array_keys(FleetItem::STATUSSEN), 0);
            $tot = array_sum($totalen);
            $totalen = self::verschuif($totalen, $gk['depot'][$depot] ?? 0);
        }

        return [
            'upload' => ['id' => $vl->id, 'moment' => $vl->created_at->toDateTimeString(), 'door' => $vl->user?->name, 'uren_oud' => (int) $vl->created_at->diffInHours(now())],
            'depot' => $depot,
            'totalen' => $totalen,
            'totaal' => $tot,
            'bezetting' => $tot ? round(100 * ($totalen['verhuurd'] ?? 0) / $tot, 1) : 0,
            'per_depot' => $perDepot,
            'trend' => $trend,
            'statussen' => FleetItem::STATUSSEN,
            'overig_statussen' => $s['overig_statussen'] ?? [],
        ];
    }

    /** Subgroepen (per depot of overal) met aantallen per status en bezetting. */
    public function subgroepen(?string $depot = null, ?string $q = null, ?array $groepen = null, int $limiet = 500): array
    {
        $vl = $this->laatste();
        if (! $vl) {
            return [];
        }
        $b = FleetItem::where('upload_id', $vl->id);
        if ($depot) {
            $b->where('depot', $depot);
        }
        if ($groepen) {
            $b->whereIn('group_code', $groepen);
        }
        if ($q) {
            $b->where(fn ($w) => $w->where('group_code', $q)->orWhere('item_description', 'like', '%'.$q.'%'));
        }
        $rijen = [];
        foreach ($b->selectRaw('group_code, status_key, COUNT(*) AS n, MAX(item_description) AS oms')->groupBy('group_code', 'status_key')->get() as $r) {
            $g = (string) $r->group_code;
            $rijen[$g] ??= ['subgroep' => $g, 'omschrijving' => $r->oms, 'totaal' => 0] + array_fill_keys(array_keys(FleetItem::STATUSSEN), 0);
            $rijen[$g][$r->status_key] += (int) $r->n;
            $rijen[$g]['totaal'] += (int) $r->n;
        }

        $gk = $this->gekoppeld();
        foreach ($rijen as $g => $r) {
            $n = $depot ? ($gk['per'][$depot][$g] ?? 0) : ($gk['groep'][$g] ?? 0);
            $rijen[$g] = self::verschuif($r, $n);
        }

        return collect($rijen)->map(fn ($r) => $r + ['bezetting' => $r['totaal'] ? round(100 * $r['verhuurd'] / $r['totaal'], 1) : 0])
            ->sortByDesc('totaal')->take($limiet)->values()->all();
    }

    /**
     * Tolerant zoeken (Nova): woord voor woord in de omschrijving of op subgroepnummer, getallen met eenheid
     * gelijkgetrokken ("1000l" = "1000 liter" = "1000"). Eerst alle woorden moeten passen; anders de subgroepen die
     * de meeste woorden bevatten. Het getal (bv. 1000) weegt zwaar zodat "tank 1000" niet de 500-tank geeft.
     */
    public function zoekSubgroepen(?string $depot, string $q, int $limiet = 3): array
    {
        $woorden = self::zoekWoorden($q);
        if (! $woorden) {
            return [];
        }
        $vl = $this->laatste();
        if (! $vl) {
            return [];
        }
        if (count($woorden) === 1 && preg_match('/^\d{4,6}$/', $woorden[0])) {
            return $this->subgroepen($depot, $woorden[0], null, $limiet);   // subgroepnummer
        }
        $alt = fn (string $x) => array_merge([$x], self::VERWANT[$x] ?? []);
        $tekst = collect($woorden)->reject(fn ($x) => ctype_digit($x));
        $alleTermen = ($tekst->isNotEmpty() ? $tekst : collect($woorden))->flatMap($alt)->unique()->values();
        $kandidaten = FleetItem::where('upload_id', $vl->id)->when($depot, fn ($b) => $b->where('depot', $depot))
            ->where(fn ($w) => $alleTermen->each(fn ($x) => $w->orWhere('item_description', 'like', '%'.$x.'%')))
            ->selectRaw('group_code, MAX(item_description) AS oms')->groupBy('group_code')->get();
        $score = [];
        foreach ($kandidaten as $k) {
            $oms = mb_strtolower(str_replace(['-', '/'], ' ', (string) $k->oms));
            $p = 0;
            $tekstGeraakt = false;
            preg_match_all('/\d+(?:[.,]\d+)?/', $oms, $m);
            $getallen = array_map(fn ($g) => (float) str_replace(',', '.', $g), $m[0]);
            foreach ($woorden as $x) {
                if (ctype_digit($x)) {
                    // getal: exact 3 punten, binnen 10% (995L ≈ 1000 liter) 2 punten, ander getal telt tegen
                    $v = (float) $x;
                    $best = collect($getallen)->map(fn ($g) => $v > 0 ? abs($g - $v) / $v : 1)->min() ?? 1;
                    $p += $best == 0.0 ? 3 : ($best <= 0.1 ? 2 : -2);
                } elseif (str_contains($oms, $x)) {
                    $p += 2;
                    $tekstGeraakt = true;
                } elseif (collect(self::VERWANT[$x] ?? [])->contains(fn ($v) => str_contains($oms, $v))) {
                    $p += 1;   // verwant woord (brandstoftank ↔ dieseltank)
                    $tekstGeraakt = true;
                }
            }
            $heeftTekst = collect($woorden)->contains(fn ($x) => ! ctype_digit($x));
            if ($p > 0 && (! $heeftTekst || $tekstGeraakt)) {
                $score[(string) $k->group_code] = $p;
            }
        }
        if (! $score) {
            return [];
        }
        arsort($score);
        $groepen = array_slice(array_keys($score), 0, max($limiet, 5));
        $rijen = collect($this->subgroepen($depot, null, $groepen, 50))->keyBy('subgroep');

        return collect($groepen)->map(fn ($g) => $rijen[$g] ?? null)->filter()->take($limiet)->values()->all();
    }

    /** Verwante woorden voor tolerant zoeken (spreektaal ↔ omschrijving in de vloot). */
    public const VERWANT = [
        'brandstoftank' => ['dieseltank', 'tank', 'brandstof'], 'dieseltank' => ['brandstoftank', 'tank', 'diesel'], 'tank' => ['tank'],
        'aggregaat' => ['generator', 'aggr'], 'generator' => ['aggregaat'], 'heftruck' => ['vorkheftruck', 'heftruck'], 'verreiker' => ['telehandler', 'verreiker'],
        'hoogwerker' => ['schaarlift', 'knikarm', 'hoogwerker'], 'schaarlift' => ['schaarhoogwerker', 'hoogwerker'], 'compressor' => ['compressor'],
        'kachel' => ['heater', 'verwarming'], 'heater' => ['kachel'], 'lamp' => ['verlichting', 'led', 'lamp'], 'verlichting' => ['lamp', 'led'],
        'pomp' => ['pomp', 'dompelpomp'], 'kabel' => ['verlengkabel', 'kabel'], 'container' => ['container', 'unit'],
    ];

    /** "is er nog een brandstoftank 1000l" → ['brandstoftank', '1000'] (getallen zonder eenheid, losse eenheden weg). */
    public static function zoekWoorden(string $q): array
    {
        $q = mb_strtolower($q);
        $q = preg_replace('/(\d)[.,](\d{3})\b/', '$1$2', $q);                 // 1.000 → 1000
        $q = preg_replace('/(\d+)\s*(liter|ltr|l|kva|kw|kg|ton|t|meter|mtr|m|mm|cm|bar|v|volt|a|amp)\b/u', '$1', $q);
        $q = strtr($q, ['duizend' => '1000', 'tweeduizend' => '2000', 'vijfhonderd' => '500']);
        $stop = ['liter', 'ltr', 'l', 'kva', 'kw', 'stuks', 'stuk', 'een', 'de', 'het', 'van', 'voor', 'met', 'nog', 'er', 'is', 'zijn', 'beschikbaar', 'vrij', 'available', 'a', 'an', 'the'];
        $w = array_values(array_filter(preg_split('/[\s\-\/]+/u', $q), fn ($x) => $x !== '' && ! in_array($x, $stop, true) && (mb_strlen($x) > 1 || ctype_digit($x))));

        return array_values(array_unique($w));
    }

    /** Eén subgroep: per depot de aantallen per status. */
    public function subgroep(string $groep): array
    {
        $vl = $this->laatste();
        if (! $vl) {
            return [];
        }
        $depots = app(VoorraadCheck::class)->depots();
        $per = [];
        $oms = null;
        foreach (FleetItem::where('upload_id', $vl->id)->where('group_code', $groep)->selectRaw('depot, status_key, COUNT(*) AS n, MAX(item_description) AS oms')->groupBy('depot', 'status_key')->get() as $r) {
            $d = (string) $r->depot;
            $per[$d] ??= ['depot' => $d, 'naam' => $depots[$d]['naam'] ?? null, 'totaal' => 0] + array_fill_keys(array_keys(FleetItem::STATUSSEN), 0);
            $per[$d][$r->status_key] += (int) $r->n;
            $per[$d]['totaal'] += (int) $r->n;
            $oms ??= $r->oms;
        }

        $gk = $this->gekoppeld();
        foreach ($per as $d => $r) {
            $per[$d] = self::verschuif($r, $gk['per'][$d][$groep] ?? 0);
        }

        return ['subgroep' => $groep, 'omschrijving' => $oms, 'depots' => collect($per)->sortByDesc('beschikbaar')->values()->all()];
    }

    /** Machines van een depot in bepaalde subgroepen en statussen (werkplaats: wat na te kijken). */
    public function machines(string $depot, array $groepen, array $statussen = ['onderhoud', 'reparatie']): array
    {
        $vl = $this->laatste();
        if (! $vl || ! $groepen) {
            return [];
        }

        return FleetItem::where('upload_id', $vl->id)->where('depot', $depot)->whereIn('group_code', $groepen)->whereIn('status_key', $statussen)
            ->orderByRaw("CASE status_key WHEN 'onderhoud' THEN 0 WHEN 'reparatie' THEN 1 ELSE 2 END")->orderBy('item_number')
            ->get(['item_number', 'item_description', 'group_code', 'status', 'status_key', 'location'])->groupBy('group_code')->map->values()->all();
    }

    /**
     * Dagstand per subgroep (Wim 04-12-2026) uit één vloot-upload in vloot_dagstanden zetten; de laatste upload van
     * de dag overschrijft eerdere van die dag.
     */
    public static function bewaarDagstand(int $uploadId, string $datum): int
    {
        $per = [];
        foreach (FleetItem::where('upload_id', $uploadId)->selectRaw('group_code, status_key, COUNT(*) AS n, MAX(item_description) AS oms')->groupBy('group_code', 'status_key')->get() as $r) {
            $g = (string) $r->group_code;
            $per[$g] ??= ['datum' => $datum, 'group_code' => $g, 'omschrijving' => $r->oms ? mb_substr($r->oms, 0, 255) : null, 'verhuurd' => 0, 'beschikbaar' => 0, 'onderhoud' => 0, 'reparatie' => 0, 'onderweg' => 0, 'overig' => 0, 'totaal' => 0, 'upload_id' => $uploadId, 'created_at' => now(), 'updated_at' => now()];
            $k = array_key_exists($r->status_key, FleetItem::STATUSSEN) ? $r->status_key : 'overig';
            $per[$g][$k] += (int) $r->n;
            $per[$g]['totaal'] += (int) $r->n;
        }
        if (! $per) {
            return 0;
        }
        \Illuminate\Support\Facades\DB::table('vloot_dagstanden')->where('datum', $datum)->whereNotIn('group_code', array_map('strval', array_keys($per)))->delete();
        foreach (array_chunk(array_values($per), 500) as $deel) {
            \Illuminate\Support\Facades\DB::table('vloot_dagstanden')->upsert($deel, ['datum', 'group_code'], ['omschrijving', 'verhuurd', 'beschikbaar', 'onderhoud', 'reparatie', 'onderweg', 'overig', 'totaal', 'upload_id', 'updated_at']);
        }

        return count($per);
    }

    /**
     * Vloothistorie over een periode (Wim 04-12-2026):
     * - dagen: per dag het gemiddelde van de uploads van die dag (hele vloot of één depot) uit de upload-samenvattingen;
     * - depots: gemiddelde bezetting per depot over de periode;
     * - subgroepen: gemiddelde aantallen en bezetting per subgroep uit vloot_dagstanden (hele vloot; sinds de eerste dagstand).
     */
    public function historie(int $dagen = 90, ?string $depot = null, ?string $q = null, int $limiet = 300): array
    {
        $van = now()->subDays(max(1, $dagen) - 1)->startOfDay();
        $depots = app(VoorraadCheck::class)->depots();
        $keys = array_keys(FleetItem::STATUSSEN);
        $uploads = SapUpload::where('soort', 'vloot')->where('created_at', '>=', $van)->orderBy('id')->get(['id', 'created_at', 'samenvatting']);

        // Per dag (gemiddelde van de uploads van die dag)
        $perDag = [];
        $perDepot = [];
        foreach ($uploads as $u) {
            $s = $u->samenvatting ?? [];
            $st = $depot ? ($s['per_depot'][$depot] ?? []) : array_intersect_key($s, FleetItem::STATUSSEN);
            if (array_sum($st) > 0) {
                $d = $u->created_at->toDateString();
                $perDag[$d]['n'] = ($perDag[$d]['n'] ?? 0) + 1;
                foreach ($keys as $k) {
                    $perDag[$d][$k] = ($perDag[$d][$k] ?? 0) + ($st[$k] ?? 0);
                }
            }
            foreach (($s['per_depot'] ?? []) as $dep => $dst) {
                $tot = array_sum($dst);
                if ($tot > 0) {
                    $perDepot[$dep]['som_bezet'] = ($perDepot[$dep]['som_bezet'] ?? 0) + ($dst['verhuurd'] ?? 0) / $tot;
                    $perDepot[$dep]['n'] = ($perDepot[$dep]['n'] ?? 0) + 1;
                    $perDepot[$dep]['totaal'] = $tot;   // laatste stand
                }
            }
        }
        $reeks = [];
        foreach ($perDag as $d => $v) {
            $rij = ['datum' => $d];
            foreach ($keys as $k) {
                $rij[$k] = (int) round($v[$k] / $v['n']);
            }
            $rij['totaal'] = array_sum(array_intersect_key($rij, FleetItem::STATUSSEN));
            $rij['bezetting'] = $rij['totaal'] ? round(100 * $rij['verhuurd'] / $rij['totaal'], 1) : 0;
            $reeks[] = $rij;
        }
        $bez = array_column($reeks, 'bezetting');

        $depotRijen = collect($perDepot)->map(fn ($v, $d) => ['depot' => (string) $d, 'naam' => $depots[$d]['naam'] ?? null, 'totaal' => $v['totaal'], 'bezetting' => round(100 * $v['som_bezet'] / $v['n'], 1)])
            ->sortByDesc('totaal')->values()->all();

        // Per subgroep uit de dagstanden
        $sinds = \Illuminate\Support\Facades\DB::table('vloot_dagstanden')->min('datum');
        $sub = \Illuminate\Support\Facades\DB::table('vloot_dagstanden')->where('datum', '>=', $van->toDateString());
        if ($q) {
            $sub->where(fn ($w) => $w->where('group_code', $q)->orWhere('omschrijving', 'like', '%'.$q.'%'));
        }
        $subgroepen = $sub->selectRaw('group_code, MAX(omschrijving) AS omschrijving, COUNT(*) AS dagen, AVG(totaal) AS totaal, AVG(verhuurd) AS verhuurd, AVG(beschikbaar) AS beschikbaar,
                AVG(onderhoud + reparatie) AS onderhoud, SUM(verhuurd) AS som_verhuurd, SUM(totaal) AS som_totaal,
                MIN(CASE WHEN totaal > 0 THEN verhuurd * 100.0 / totaal END) AS min_bez, MAX(CASE WHEN totaal > 0 THEN verhuurd * 100.0 / totaal END) AS max_bez')
            ->groupBy('group_code')->orderByDesc('totaal')->limit(max(1, min(2000, $limiet)))->get()
            ->map(fn ($r) => [
                'subgroep' => (string) $r->group_code, 'omschrijving' => $r->omschrijving, 'dagen' => (int) $r->dagen,
                'totaal' => round((float) $r->totaal, 1), 'verhuurd' => round((float) $r->verhuurd, 1), 'beschikbaar' => round((float) $r->beschikbaar, 1), 'onderhoud' => round((float) $r->onderhoud, 1),
                'bezetting' => $r->som_totaal ? round(100 * $r->som_verhuurd / $r->som_totaal, 1) : 0,
                'min' => $r->min_bez !== null ? round((float) $r->min_bez, 1) : null, 'max' => $r->max_bez !== null ? round((float) $r->max_bez, 1) : null,
            ])->values()->all();

        return [
            'van' => $van->toDateString(), 'tot' => now()->toDateString(), 'dagen' => $dagen, 'depot' => $depot,
            'dagreeks' => $reeks,
            'samenvatting' => [
                'gemiddeld' => $bez ? round(array_sum($bez) / count($bez), 1) : null,
                'hoogste' => $bez ? max($bez) : null, 'laagste' => $bez ? min($bez) : null,
                'vloot' => $reeks ? end($reeks)['totaal'] : null, 'uploads' => $uploads->count(),
            ],
            'depots' => $depotRijen,
            'subgroepen' => $subgroepen,
            'subgroepen_sinds' => $sinds,
            'statussen' => FleetItem::STATUSSEN,
        ];
    }
}
