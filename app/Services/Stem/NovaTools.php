<?php

namespace App\Services\Stem;

use App\Models\User;
use App\Vraagbaak\Catalogus;

/**
 * Tools voor Nova/Claude: ALLEEN LEZEN, met de rechten van de gebruiker. Elke tool geeft compacte JSON terug
 * (alleen wat nodig is voor een gesproken antwoord), zodat het snel en goedkoop blijft.
 */
class NovaTools
{
    private const DEPOT = '759';

    public static function definities(): array
    {
        $obj = fn (array $props, array $req = []) => ['type' => 'object', 'properties' => (object) $props, 'required' => $req];

        return [
            ['name' => 'kerncijfers', 'description' => 'Actuele cijfers van vandaag: orders vandaag/morgen/deze week, ophalingen (en te laat), contracten en klanten in huur, factuurrun, vloot (totaal, verhuurd, beschikbaar, onderhoud, bezetting), werkplaats na te kijken, wanneer de data is bijgewerkt.',
                'inputSchema' => $obj([])],
            ['name' => 'vloot_zoeken', 'description' => 'Zoek materieel in de vlootlijst op omschrijving of subgroepnummer (bv. "brandstoftank 1000 liter", "aggregaat 100 kva", "74022") en geef per subgroep hoeveel beschikbaar, verhuurd, in onderhoud en in reparatie zijn. Standaard depot Rotterdam (759).',
                'inputSchema' => $obj(['omschrijving' => ['type' => 'string'], 'depotnummer' => ['type' => 'string', 'description' => '3 cijfers, bv. 759 Rotterdam, 763 Emmen, 764 Appingedam, 760 Dordrecht, 762 Antwerpen, 765 Geleen']], ['omschrijving'])],
            ['name' => 'vloot_per_depot', 'description' => 'Voor één subgroep: per depot hoeveel er beschikbaar/verhuurd/onderhoud zijn. Gebruik als iets in Rotterdam op is, om te zien waar het nog wel is.',
                'inputSchema' => $obj(['subgroep' => ['type' => 'string']], ['subgroep'])],
            ['name' => 'contract_opzoeken', 'description' => 'Wat staat er in huur op een contractnummer (10 cijfers): klant, project, afleveradres, regels, weekhuur, inhuurartikelen.',
                'inputSchema' => $obj(['contractnummer' => ['type' => 'string']], ['contractnummer'])],
            ['name' => 'klant_in_huur', 'description' => 'Wat een klant in huur heeft: aantal contracten en regels, weekhuur, grootste contracten, wat op te halen staat.',
                'inputSchema' => $obj(['klantnaam' => ['type' => 'string']], ['klantnaam'])],
            ['name' => 'machine_zoeken', 'description' => 'Waar staat een machine (machinenummer): bij welke klant en op welk contract in huur.',
                'inputSchema' => $obj(['machinenummer' => ['type' => 'string']], ['machinenummer'])],
            ['name' => 'ophaallijst', 'description' => 'Afgemelde contracten die nog opgehaald moeten worden, met geplande ophaaldatum. Optioneel tot en met een datum (JJJJ-MM-DD).',
                'inputSchema' => $obj(['tot_en_met' => ['type' => 'string']])],
            ['name' => 'collega_zoeken', 'description' => 'Telefoonnummer, functie en vestiging van een collega, op naam of op functie (bv. "vlootmanager", "werkplaatschef").',
                'inputSchema' => $obj(['naam' => ['type' => 'string', 'description' => 'naam of functie']], ['naam'])],
            ['name' => 'app_tabellen', 'description' => 'Tabellen en kolommen (met aantal rijen) van de database van een app in CORE. Apps: offertes (Boels Offertes), inhuur (oude inhuur-app), inhuur_nieuw (nieuwe inhuur-app), projectschade (schades), tankapp, scanner, voorraad (Voorraad tool), spoedverhuur, planner (transportplanner), servicedesk (onderdelen), keuringen, shell (Shell-portaal). Roep dit eerst aan om te zien welke tabellen en kolommen er zijn.',
                'inputSchema' => $obj(['app' => ['type' => 'string']], ['app'])],
            ['name' => 'app_query', 'description' => 'Voer één SELECT uit op de database van een app (alleen lezen, max 50 rijen). Gebruik alleen tabellen en kolommen uit app_tabellen; tel met COUNT(*) en groepeer met GROUP BY waar dat kan. SQLite-datumfuncties: date(\'now\'), strftime.',
                'inputSchema' => $obj(['app' => ['type' => 'string'], 'sql' => ['type' => 'string']], ['app', 'sql'])],
            ['name' => 'apps_vragenlijst', 'description' => 'Lijst van vragen die over de andere apps beantwoord kunnen worden (tankapp, inhuur, projectschade, spoedverhuur, voorraad, scanner, Shell, en combinaties). Gebruik dit om de juiste vraag-id te vinden voor apps_vraag.',
                'inputSchema' => $obj([])],
            ['name' => 'apps_vraag', 'description' => 'Beantwoord een vraag uit apps_vragenlijst met data uit die app(s). Geef de vraag-id en de oorspronkelijke vraag (voor depot en periode, bv. "deze maand in Rotterdam").',
                'inputSchema' => $obj(['vraag_id' => ['type' => 'string'], 'vraag' => ['type' => 'string']], ['vraag_id', 'vraag'])],
        ];
    }

    public static function voerUit(string $naam, array $in, User $user): array
    {
        try {
            return match ($naam) {
                'kerncijfers' => self::kerncijfers(),
                'vloot_zoeken' => ['resultaten' => collect(app(\App\Services\Sap\VlootData::class)->zoekSubgroepen(preg_replace('/\D/', '', (string) ($in['depotnummer'] ?? '')) ?: self::DEPOT, (string) $in['omschrijving'], 5))
                    ->map(fn ($r) => array_intersect_key($r, array_flip(['subgroep', 'omschrijving', 'totaal', 'beschikbaar', 'verhuurd', 'onderhoud', 'reparatie', 'onderweg'])))->values()->all()],
                'vloot_per_depot' => ['per_depot' => collect(app(\App\Services\Sap\VlootData::class)->subgroep((string) $in['subgroep'])['depots'] ?? [])
                    ->map(fn ($d) => array_intersect_key((array) $d, array_flip(['depot', 'naam', 'totaal', 'beschikbaar', 'verhuurd', 'onderhoud', 'reparatie'])))->values()->take(15)->all()],
                'contract_opzoeken' => self::contract((string) $in['contractnummer']),
                'klant_in_huur' => self::klant((string) $in['klantnaam']),
                'machine_zoeken' => ['regels' => app(\App\Services\Sap\HireData::class)->machine(trim((string) $in['machinenummer']))
                    ->map(fn ($r) => ['contract' => $r->contract_number, 'klant' => $r->customer_name, 'omschrijving' => $r->item_description, 'sinds' => $r->hire_date?->toDateString(), 'status' => $r->status])->take(5)->values()->all()],
                'ophaallijst' => ['op_te_halen' => app(\App\Services\Sap\HireData::class)->opTeHalen(null, $in['tot_en_met'] ?? null)
                    ->map(fn ($r) => ['contract' => $r->contract_number, 'klant' => $r->customer_name, 'ophaaldatum' => $r->coll_date, 'regels' => (int) $r->regels, 'te_laat' => (bool) ($r->te_laat ?? false)])->take(25)->values()->all()],
                'collega_zoeken' => ['collegas' => self::collega((string) $in['naam'])],
                'app_tabellen' => self::appTabellen((string) $in['app']),
                'app_query' => self::appQuery((string) $in['app'], (string) $in['sql']),
                'apps_vragenlijst' => ['vragen' => collect(Catalogus::voor($user))->flatten(1)->map(fn ($v) => ['id' => $v->id, 'titel' => $v->titel, 'app' => $v->bron])->values()->all()],
                'apps_vraag' => self::appsVraag($user, (string) $in['vraag_id'], (string) ($in['vraag'] ?? '')),
                default => ['fout' => 'Onbekende tool'],
            };
        } catch (\Throwable $e) {
            report($e);

            return ['fout' => 'Ophalen mislukt: '.mb_substr($e->getMessage(), 0, 150)];
        }
    }

    /** Kolommen die nooit naar Claude gaan. */
    private const GEVOELIG = '/(pass|wachtwoord|token|secret|geheim|hash|api_?key|sleutel|remember|two_factor|salt|pin)/i';

    /** Tabellen en kolommen van een app-database (zonder gevoelige kolommen), 10 min gecachet. */
    private static function appTabellen(string $app): array
    {
        if (! config("vraagbaak.bronnen.$app")) {
            return ['fout' => 'Onbekende app. Kies uit: '.implode(', ', array_keys((array) config('vraagbaak.bronnen')))];
        }

        return \Illuminate\Support\Facades\Cache::remember('nova:schema:'.$app, 600, function () use ($app) {
            $pdo = app(\App\Vraagbaak\DataBrug::class)->pdo($app);
            if (! $pdo) {
                return ['fout' => 'Database van deze app is niet bereikbaar.'];
            }
            $sqlite = config("vraagbaak.bronnen.$app.type") === 'sqlite';
            $tabellen = $sqlite
                ? $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(\PDO::FETCH_COLUMN)
                : $pdo->query('SELECT table_name FROM information_schema.tables WHERE table_schema = database() ORDER BY table_name')->fetchAll(\PDO::FETCH_COLUMN);
            $uit = [];
            foreach (array_slice($tabellen, 0, 60) as $t) {
                if (preg_match('/^(migrations|sessions|cache|cache_locks|jobs|job_batches|failed_jobs|password_reset_tokens|personal_access_tokens)$/', $t)) {
                    continue;
                }
                $kol = $sqlite ? array_column($pdo->query('PRAGMA table_info("'.$t.'")')->fetchAll(), 'name')
                    : $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_schema = database() AND table_name = ".$pdo->quote($t).' ORDER BY ordinal_position')->fetchAll(\PDO::FETCH_COLUMN);
                $kol = array_values(array_filter($kol, fn ($k) => ! preg_match(self::GEVOELIG, (string) $k)));
                $n = (int) $pdo->query('SELECT COUNT(*) FROM "'.str_replace('"', '', $t).'"')->fetchColumn();
                $uit[$t] = ['rijen' => $n, 'kolommen' => $kol];
            }

            return ['app' => $app, 'type' => $sqlite ? 'sqlite' : 'mysql', 'tabellen' => $uit, 'vandaag' => now()->toDateString()];
        });
    }

    /** Eén SELECT op een app-database: alleen lezen, max 50 rijen, geen gevoelige kolommen. */
    private static function appQuery(string $app, string $sql): array
    {
        $sql = trim(rtrim(trim($sql), ';'));
        if (! config("vraagbaak.bronnen.$app")) {
            return ['fout' => 'Onbekende app.'];
        }
        if (! preg_match('/^(select|with)\b/i', $sql) || str_contains($sql, ';')
            || preg_match('/\b(insert|update|delete|drop|alter|create|replace|attach|detach|pragma|vacuum|grant|truncate|into\s+outfile|load_file|sleep|benchmark)\b/i', $sql)) {
            return ['fout' => 'Alleen één SELECT-opdracht is toegestaan.'];
        }
        if (preg_match(self::GEVOELIG, $sql) || preg_match('/select\s+\*/i', $sql) && self::heeftGevoeligeKolom($app, $sql)) {
            return ['fout' => 'Deze kolommen mogen niet worden opgevraagd; noem de kolommen die je nodig hebt.'];
        }
        if (! preg_match('/\blimit\s+\d+/i', $sql)) {
            $sql .= ' LIMIT 50';
        }
        $pdo = app(\App\Vraagbaak\DataBrug::class)->pdo($app);
        if (! $pdo) {
            return ['fout' => 'Database van deze app is niet bereikbaar.'];
        }
        $st = $pdo->prepare($sql);
        $st->execute();
        $rijen = array_slice($st->fetchAll(), 0, 50);
        $rijen = array_map(fn ($r) => array_filter((array) $r, fn ($k) => ! preg_match(self::GEVOELIG, (string) $k), ARRAY_FILTER_USE_KEY), $rijen);

        return ['aantal_rijen' => count($rijen), 'rijen' => $rijen];
    }

    private static function heeftGevoeligeKolom(string $app, string $sql): bool
    {
        $s = self::appTabellen($app);
        foreach (array_keys($s['tabellen'] ?? []) as $t) {
            if (stripos($sql, $t) !== false) {
                return true;   // SELECT * op een tabel: forceer expliciete kolommen (gevoelige zijn dan uitgesloten)
            }
        }

        return false;
    }

    private static function kerncijfers(): array
    {
        $r = app(\App\Http\Controllers\StemController::class)->feiten(request());

        return is_array($r) ? $r : (array) json_decode($r->getContent(), true);
    }

    private static function contract(string $nr): array
    {
        $c = app(\App\Services\Sap\HireData::class)->contractOpzoeken(preg_replace('/\D/', '', $nr));
        if (! $c) {
            return ['gevonden' => false];
        }
        $regels = collect($c['regels'] ?? [])->map(fn ($r) => is_array($r) ? $r : $r->toArray());

        return ['gevonden' => true, 'klant' => $c['customer_name'], 'project' => $c['project_description'] ?? null, 'afleveradres' => trim(($c['delivery_name'] ?? '').' '.($c['delivery_address'] ?? '')),
            'weekhuur' => $c['weekhuur'] ?? null, 'aantal_regels' => $regels->count(),
            'regels' => $regels->take(15)->map(fn ($r) => ['omschrijving' => $r['item_description'] ?? '', 'aantal' => $r['qty_out'] ?? 1, 'status' => $r['status'] ?? ''])->values()->all(),
            'inhuur' => collect($c['inhuurregels'] ?? [])->map(fn ($r) => ($r['memo'] ?: $r['item_description']))->take(10)->values()->all()];
    }

    private static function klant(string $naam): array
    {
        $k = \App\Models\Customer::where('customer_name', 'like', '%'.trim($naam).'%')->orderBy('customer_name')->first(['customer_number', 'customer_name']);
        if (! $k) {
            return ['gevonden' => false];
        }
        $c = app(\App\Services\Sap\KlantContext::class)->voorKlant($k->customer_number, $k->customer_name);

        return ['klant' => $k->customer_name, 'huur' => $c['huur'] ?? null];
    }

    private static function collega(string $naam): array
    {
        $woorden = array_filter(preg_split('/\s+/', trim($naam)), fn ($w) => mb_strlen($w) > 1);

        $op = fn (string $kolom) => \App\Models\Employee::where('active', true)->where(function ($w) use ($woorden, $kolom) {
            foreach ($woorden as $x) {
                $w->where($kolom, 'like', '%'.$x.'%');
            }
        })->orderBy('name')->limit(5)->get(['name', 'function', 'depot', 'phone'])->toArray();

        return $op('name') ?: $op('function');   // eerst op naam, anders op functie ("vlootmanager")
    }

    private static function appsVraag(User $user, string $id, string $tekst): array
    {
        $r = app(\App\Http\Controllers\Tools\VraagbaakController::class)->voorNova($user, ['kies' => $id, 'vraag' => $tekst]);
        $res = $r['resultaat'] ?? $r;
        if (isset($res['rijen']) && is_array($res['rijen'])) {
            $res['rijen'] = array_slice($res['rijen'], 0, 20);
        }

        return $res;
    }
}
