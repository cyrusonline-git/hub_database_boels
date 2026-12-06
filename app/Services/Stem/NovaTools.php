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
                'apps_vragenlijst' => ['vragen' => collect(Catalogus::voor($user))->flatten(1)->map(fn ($v) => ['id' => $v->id, 'titel' => $v->titel, 'app' => $v->bron])->values()->all()],
                'apps_vraag' => self::appsVraag($user, (string) $in['vraag_id'], (string) ($in['vraag'] ?? '')),
                default => ['fout' => 'Onbekende tool'],
            };
        } catch (\Throwable $e) {
            report($e);

            return ['fout' => 'Ophalen mislukt: '.mb_substr($e->getMessage(), 0, 150)];
        }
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
