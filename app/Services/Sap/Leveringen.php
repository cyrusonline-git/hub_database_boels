<?php

namespace App\Services\Sap;

use App\Models\SapUpload;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aankomende leveringen uit de Smartview-uploads, voor de transportplanner (Wim 15-12-2026, eerst als proef).
 * Eén levering = contract + leverdatum. Bronnen (laatste upload):
 *  - 3.4 (reservation_lines): contractregels met leverdatum, artikelen, afleveradres (deels);
 *  - 8.A (planning_lines): levertijd, plaats van levering, projectnummer;
 *  - WOW (hire_lines): afleveradres van hetzelfde contract (lopende contracten / bijhuur).
 * Offertes tellen niet mee. "Afhaal" / "wordt afgehaald" wordt gemarkeerd (klant haalt zelf).
 */
class Leveringen
{
    public function lijst(?string $vanaf = null, int $dagen = 14): array
    {
        $van = Carbon::parse($vanaf ?: now()->toDateString())->toDateString();
        $tot = Carbon::parse($van)->addDays(max(1, min($dagen, 90)))->toDateString();
        $res = SapUpload::laatste('reserveringen');
        $plan = SapUpload::laatste('planning_regels');
        $wow = SapUpload::laatste('wow');

        $lev = [];
        $sleutel = fn ($c, $d) => $c.'|'.$d;
        if ($res) {
            $rows = DB::table('reservation_lines')->where('upload_id', $res->id)->whereBetween('delivery_date', [$van, $tot])
                ->where(fn ($q) => $q->whereNull('contract_status')->orWhereNotIn('contract_status', ['Offerte']))
                ->where(fn ($q) => $q->whereNull('offerte_status')->orWhere('offerte_status', '<>', 'Offerte')->orWhere('contract_status', 'Ingegeven'))
                ->get();
            foreach ($rows as $r) {
                $k = $sleutel($r->contract_number, substr((string) $r->delivery_date, 0, 10));
                $l = $lev[$k] ??= $this->nieuw($r->contract_number, substr((string) $r->delivery_date, 0, 10), $r->customer_number, $r->customer_name);
                $l['bron'][] = '3.4';
                $l['naam'] = $l['naam'] ?: $r->delivery_name;
                $l['straat'] = $l['straat'] ?: $r->street;
                $l['plaats'] = $l['plaats'] ?: $r->city;
                $l['besteld_door'] = $l['besteld_door'] ?: $r->ordered_by;
                $l['referentie'] = $l['referentie'] ?: $r->customer_reference;
                $l['artikelen'][] = ['nummer' => $r->item_number, 'omschrijving' => $r->item_description, 'aantal' => (float) $r->qty];
                $lev[$k] = $l;
            }
        }
        if ($plan) {
            $rows = DB::table('planning_lines')->where('upload_id', $plan->id)->whereBetween('delivery_date', [$van, $tot])->get();
            foreach ($rows as $r) {
                $k = $sleutel($r->contract_number, substr((string) $r->delivery_date, 0, 10));
                $nieuw = ! isset($lev[$k]);
                $l = $lev[$k] ??= $this->nieuw($r->contract_number, substr((string) $r->delivery_date, 0, 10), $r->customer_number, $r->customer_name);
                $l['bron'][] = '8.A';
                $l['tijd'] = $l['tijd'] ?: ($r->delivery_time ? substr((string) $r->delivery_time, 0, 5) : null);
                $l['plaats_levering'] = $l['plaats_levering'] ?: $r->place_of_delivery;
                $l['project'] = $l['project'] ?: $r->project_number;
                $l['referentie'] = $l['referentie'] ?: $r->their_ref;
                if ($r->memo) $l['memo'][] = $r->memo;
                if ($nieuw || ! in_array('3.4', $l['bron'], true)) {
                    $l['artikelen'][] = ['nummer' => $r->item_number, 'omschrijving' => $r->item_description, 'aantal' => (float) $r->qty];
                }
                $lev[$k] = $l;
            }
        }
        // Afleveradres uit de WOW voor hetzelfde contract
        if ($wow && $lev) {
            $contracten = array_values(array_unique(array_column($lev, 'contract')));
            $adr = DB::table('hire_lines')->where('upload_id', $wow->id)->whereIn('contract_number', $contracten)
                ->whereNotNull('delivery_address')->select('contract_number', 'delivery_name', 'delivery_address', 'delivery_postal_code', 'project_number')
                ->get()->groupBy('contract_number');
            foreach ($lev as $k => $l) {
                $w = $adr->get($l['contract'])?->first();
                if (! $w) continue;
                $delen = array_values(array_filter(array_map('trim', explode(',', (string) $w->delivery_address)), fn ($d) => $d !== '' && ! preg_match('/^(nederland|netherlands|nl)$/i', $d)));
                $lev[$k]['wow_naam'] = $w->delivery_name;
                $lev[$k]['wow_straat'] = $delen[0] ?? null;
                $lev[$k]['wow_plaats'] = count($delen) > 1 ? end($delen) : null;
                $lev[$k]['wow_postcode'] = $w->delivery_postal_code;
                $lev[$k]['project'] = $l['project'] ?: $w->project_number;
            }
        }
        // Projectomschrijving uit de WOW (via het projectnummer; ook voor contracten die nog niet in huur staan)
        if ($wow && $lev) {
            $projecten = array_values(array_unique(array_filter(array_column($lev, 'project'))));
            $oms = $projecten ? DB::table('hire_lines')->where('upload_id', $wow->id)->whereIn('project_number', $projecten)
                ->whereNotNull('project_description')->where('project_description', '<>', '')
                ->select('project_number', 'project_description')->get()->groupBy('project_number')->map(fn ($g) => $g->first()->project_description) : collect();
            foreach ($lev as $k => $l) {
                $lev[$k]['project_omschrijving'] = $l['project'] ? ($oms[$l['project']] ?? null) : null;
            }
        }
        $afhaal = $this->afhaalSignalen(array_values(array_unique(array_column($lev, 'contract'))));
        foreach ($lev as &$l) {
            $tekst = mb_strtolower(implode(' ', array_filter([$l['naam'], $l['straat'], $l['wow_naam'] ?? null, $l['wow_straat'] ?? null, $l['plaats_levering']])));
            // Afhaalorder (Wim 21-12-2026): 2.6 TRANSPORT gaat voor; anders tekst in adres of in de 8.7 PickUpInfo/memo
            $sig = $afhaal[(string) $l['contract']] ?? null;
            if ($sig && $sig['bron'] === '2.6') {
                $l['afhaal'] = $sig['afhaal']; $l['afhaal_bron'] = $sig['afhaal'] ? '2.6' : null;
            } elseif (self::afhaalTekst($tekst)) {
                $l['afhaal'] = true; $l['afhaal_bron'] = 'adres';
            } else {
                $l['afhaal'] = (bool) ($sig['afhaal'] ?? false); $l['afhaal_bron'] = $l['afhaal'] ? 'pickupinfo' : null;
            }
            $l['depot'] = substr(preg_replace('/\D/', '', (string) $l['contract']), 0, 3);
            $l['bron'] = array_values(array_unique($l['bron']));
            $l['memo'] = array_values(array_unique($l['memo']));
        }
        unset($l);
        usort($lev, fn ($a, $b) => [$a['datum'], $a['tijd'] ?? '99', $a['contract']] <=> [$b['datum'], $b['tijd'] ?? '99', $b['contract']]);

        return ['van' => $van, 'tot' => $tot, 'uploads' => ['3.4' => $res?->created_at?->toDateTimeString(), '8.A' => $plan?->created_at?->toDateTimeString(), 'wow' => $wow?->created_at?->toDateTimeString()],
            'leveringen' => array_values($lev)];
    }

    /**
     * Eén contract voor het aanvraagformulier van de transportplanner (Wim 16-12-2026): klant, besteller, referentie,
     * adres, leverdatum/-tijd, project en artikelen — uit 3.4 (te leveren regels), 8.A (tijd/project) en de WOW (in huur).
     */
    public function contract(string $nr): array
    {
        $nr = preg_replace('/\D/', '', $nr);
        $res = SapUpload::laatste('reserveringen');
        $plan = SapUpload::laatste('planning_regels');
        $wow = SapUpload::laatste('wow');
        $uit = ['gevonden' => false, 'contract' => $nr, 'klantnummer' => null, 'klantnaam' => null, 'besteld_door' => null, 'referentie' => null,
            'aflevernaam' => null, 'straat' => null, 'postcode' => null, 'plaats' => null, 'leverdatum' => null, 'tijd' => null,
            'project' => null, 'project_omschrijving' => null, 'offerte' => false, 'artikelen' => [], 'in_huur' => [], 'bron' => []];
        if ($nr === '') return $uit;

        $regels = $res ? DB::table('reservation_lines')->where('upload_id', $res->id)->where('contract_number', $nr)->get() : collect();
        foreach ($regels as $r) {
            $uit['bron']['3.4'] = true;
            $uit['klantnummer'] ??= (string) $r->customer_number;
            $uit['klantnaam'] ??= (string) $r->customer_name;
            $uit['besteld_door'] ??= $r->ordered_by;
            $uit['referentie'] ??= $r->customer_reference;
            $uit['aflevernaam'] ??= $r->delivery_name;
            $uit['straat'] ??= $r->street;
            $uit['plaats'] ??= $r->city;
            $uit['offerte'] = $uit['offerte'] || mb_strtolower((string) $r->contract_status) === 'offerte';
            $d = substr((string) ($r->item_delivery_date ?? $r->delivery_date), 0, 10) ?: null;
            if ($d && $d >= now()->toDateString() && (! $uit['leverdatum'] || $d < $uit['leverdatum'])) $uit['leverdatum'] = $d;
            $uit['artikelen'][] = ['nummer' => (string) $r->item_number, 'omschrijving' => $r->item_description, 'aantal' => (float) $r->qty, 'type' => $r->type, 'datum' => $d];
        }
        if (! $uit['leverdatum']) {
            $uit['leverdatum'] = collect($uit['artikelen'])->pluck('datum')->filter()->max();
        }
        if ($plan) {
            foreach (DB::table('planning_lines')->where('upload_id', $plan->id)->where('contract_number', $nr)->get() as $p) {
                $uit['bron']['8.A'] = true;
                $uit['project'] ??= $p->project_number;
                $uit['tijd'] ??= $p->delivery_time ? substr((string) $p->delivery_time, 0, 5) : null;
                $uit['referentie'] ??= $p->their_ref;
                $uit['klantnummer'] ??= (string) $p->customer_number;
                $uit['klantnaam'] ??= (string) $p->customer_name;
            }
        }
        if ($wow) {
            foreach (DB::table('hire_lines')->where('upload_id', $wow->id)->where('contract_number', $nr)->get() as $h) {
                $uit['bron']['WOW'] = true;
                $uit['klantnummer'] ??= (string) $h->customer_number;
                $uit['klantnaam'] ??= (string) $h->customer_name;
                $uit['project'] ??= $h->project_number;
                $uit['project_omschrijving'] ??= $h->project_description;
                $uit['referentie'] ??= $h->your_reference;
                if (! $uit['straat'] && $h->delivery_address) {
                    $delen = array_values(array_filter(array_map('trim', explode(',', (string) $h->delivery_address)), fn ($x) => $x !== '' && ! preg_match('/^(nederland|netherlands|nl)$/i', $x)));
                    $uit['aflevernaam'] ??= $h->delivery_name;
                    $uit['straat'] = $delen[0] ?? null;
                    $uit['plaats'] = $uit['plaats'] ?: (count($delen) > 1 ? end($delen) : null);
                }
                $uit['postcode'] ??= $h->delivery_postal_code;
                $uit['in_huur'][] = ['nummer' => (string) $h->item_number, 'omschrijving' => $h->item_description, 'aantal' => (float) $h->qty_out];
            }
        }
        if ($uit['project'] && ! $uit['project_omschrijving'] && $wow) {
            $uit['project_omschrijving'] = DB::table('hire_lines')->where('upload_id', $wow->id)->where('project_number', $uit['project'])->whereNotNull('project_description')->value('project_description');
        }
        $uit['bron'] = array_keys($uit['bron']);
        $uit['gevonden'] = (bool) $uit['bron'];
        // Stand van de exports (voor de melding "nog niet in CORE" in de transportplanner)
        $uit['stand'] = ['3.4' => $res?->created_at?->toDateTimeString(), '8.A' => $plan?->created_at?->toDateTimeString(), 'wow' => $wow?->created_at?->toDateTimeString()];
        // Afhaalorder? (2.6 TRANSPORT of tekst in de 8.7 PickUpInfo / het adres) — waarschuwing bij een handmatige aanvraag
        $sig = $this->afhaalSignalen([$nr])[$nr] ?? null;
        $adresTekst = self::afhaalTekst(implode(' ', array_filter([$uit['aflevernaam'], $uit['straat'], $uit['plaats']])));
        $uit['afhaal'] = $sig && $sig['bron'] === '2.6' ? $sig['afhaal'] : ($adresTekst || ($sig['afhaal'] ?? false));
        $uit['afhaal_bron'] = $uit['afhaal'] ? ($sig['bron'] ?? 'adres') : null;

        return $uit;
    }

    /**
     * Depottransfer uit de 8.7 (Wim 16-12-2026): van/naar depot, datum, referentie, pickstand. De artikelen van een
     * transfer staan in geen enkele export (3.4/8.A/WOW) — die vult de planner zelf in.
     */
    public function transfer(string $nr): array
    {
        $nr = preg_replace('/\D/', '', $nr);
        $p = SapUpload::laatste('planning');
        $o = $p && $nr !== '' ? DB::table('planning_orders')->where('upload_id', $p->id)->where('order_number', $nr)->first() : null;
        if (! $o) {
            return ['gevonden' => false, 'nummer' => $nr];
        }
        $splits = function (?string $s): array {   // "Industrial Shell Pernis/774" → ['Shell Pernis', '774']
            $s = trim((string) $s);
            $nr = preg_match('~/(\d{3,4})\s*$~', $s, $m) ? $m[1] : null;
            $naam = trim(preg_replace(['~/\d{3,4}\s*$~', '~^Industrial\s+~i'], '', $s));
            return [$naam, $nr];
        };
        [$anderNaam, $anderNr] = $splits($o->customer_name);
        $eigenNaam = trim(preg_replace('~^Industrial\s+~i', '', (string) $o->hiring_depot));
        $uitgaand = $o->soort === 'transfer_uit';

        return [
            'gevonden' => true, 'nummer' => $nr, 'richting' => $uitgaand ? 'uit' : 'in', 'type' => $o->type_raw,
            // Uitgaand: van ons depot naar het andere; inkomend: van het andere depot naar ons
            'van' => $uitgaand ? ['naam' => $eigenNaam, 'nummer' => (string) $o->depot] : ['naam' => $anderNaam, 'nummer' => $anderNr],
            'naar' => $uitgaand ? ['naam' => $anderNaam, 'nummer' => $anderNr] : ['naam' => $eigenNaam, 'nummer' => (string) $o->depot],
            'datum' => $o->delivery_date ? substr((string) $o->delivery_date, 0, 10) : null,
            'referentie' => $o->reference, 'memo' => $o->del_memo, 'picked' => (float) $o->picked, 'total' => (float) $o->total,
            'status' => $o->contract_status, 'stand' => $p->created_at?->toDateTimeString(),
        ];
    }

    public static function afhaalTekst(?string $t): bool
    {
        $t = mb_strtolower((string) $t);

        return $t !== '' && (bool) preg_match('/afhaal|afgehaald|afhalen|haalt zelf|haalt (het )?op|komt (zelf )?(halen|ophalen)|zelf ophalen|klant haalt/u', $t);
    }

    /**
     * Afhaalsignaal per contract: 2.6 TRANSPORT (alle regels nee = afhaal, één ja = transport) — anders tekst in de 8.7
     * PickUpInfo/DelMemo. @return array<string, array{afhaal: bool, bron: string}>
     */
    public function afhaalSignalen(array $contracten): array
    {
        $uit = [];
        if (! $contracten) {
            return $uit;
        }
        $r26 = SapUpload::laatste('transport_26');
        // Veiligheid: zonder een enkele regel "transport = ja" is de kolom leeg/ontbreekt hij → 2.6 niet gebruiken
        // (anders zou alles als afhaal gelden en de planning leeglopen)
        // 21-12-2026: in de eerste echte 2.6 stond bij 1 van de 2.434 regels transport = ja, ook bij contracten die wél
        // bezorgd worden → de kolom betekent niet "wij bezorgen". Alleen gebruiken als minstens 20% van de regels "ja" is;
        // anders uitsluitend de tekst (PickUpInfo/adres).
        if ($r26) {
            $n = DB::table('reservation_lines')->where('upload_id', $r26->id)->count();
            $ja = DB::table('reservation_lines')->where('upload_id', $r26->id)->where('transport', true)->count();
            if ($n === 0 || $ja / $n < 0.2) {
                $r26 = null;
            }
        }
        if ($r26) {
            foreach (DB::table('reservation_lines')->where('upload_id', $r26->id)->whereIn('contract_number', $contracten)
                ->selectRaw('contract_number, MAX(CASE WHEN transport THEN 1 ELSE 0 END) ja, COUNT(*) n')->groupBy('contract_number')->get() as $x) {
                $uit[(string) $x->contract_number] = ['afhaal' => (int) $x->ja === 0, 'bron' => '2.6'];
            }
        }
        $p = SapUpload::laatste('planning');
        if ($p) {
            foreach (DB::table('planning_orders')->where('upload_id', $p->id)->whereIn('order_number', $contracten)->get(['order_number', 'pick_up_info', 'del_memo']) as $o) {
                $nr = (string) $o->order_number;
                if (! isset($uit[$nr]) && self::afhaalTekst($o->pick_up_info.' '.$o->del_memo)) {
                    $uit[$nr] = ['afhaal' => true, 'bron' => 'pickupinfo'];
                }
            }
        }

        return $uit;
    }

    private function nieuw($contract, $datum, $klantnr, $klantnaam): array
    {
        return ['contract' => (string) $contract, 'datum' => $datum, 'tijd' => null, 'klantnummer' => (string) $klantnr, 'klantnaam' => (string) $klantnaam,
            'naam' => null, 'straat' => null, 'plaats' => null, 'plaats_levering' => null, 'project' => null, 'referentie' => null, 'besteld_door' => null,
            'memo' => [], 'artikelen' => [], 'bron' => []];
    }
}
