<?php
/**
 * Boels CORE — medewerkerkaarten bijwerken uit het HR-overzicht ("Overzicht medewerkers industrial") — Wim 10-12-2026.
 *
 * Waarom geen Import Engine: die herkent eerst op personeelsnummer; de kaarten hebben (meestal) een AUTO-nummer, dus
 * een nummerkolom koppelen zou 145 dubbele kaarten maken. Dit script herkent op e-mail (anders op naam) en werkt
 * alleen gericht bij.
 *
 * Gebruik (CSV met ;, kop: email;naam;id_gebruiker;persoons_id;leidinggevende;locatie;functie;afdeling):
 *   proefdraaien:  curl -H "X-Deploy-Key: …" -F csv=@hr.csv "https://databasehub.sorai.nl/__medewerkers.php"
 *   wegschrijven:  … "__medewerkers.php?apply=1"            (leidinggevende + personeelsnummer)
 *   extra:         &nr=a  personeelsnummer uit "Id gebruiker/medewerker" i.p.v. "Persoons-id" (standaard)
 *                  &depot=1  ook de locatie (depot) overnemen als die afwijkt
 *                  &maak=1   kaart aanmaken voor wie in het bestand staat maar niet in CORE (naam, e-mail, nummer,
 *                            leidinggevende, depot + area/land van dat depot, functie vertaald naar het Nederlands,
 *                            business unit Industrial)
 *                  &deactiveer=1  actieve Industrial-kaarten die NIET in het bestand staan (uit dienst): kaart op inactief
 *                            en het gekoppelde inlogaccount uitgeschakeld (niets verwijderd; terug te zetten)
 *
 * Regels:
 *  - leidinggevende: overgenomen uit het bestand ("Achternaam, Voornaam tussenvoegsel" → "Voornaam tussenvoegsel Achternaam");
 *  - personeelsnummer: gezet als het huidige nummer leeg of zelfgemaakt is ("AUTO-…" of niet-numeriek); een ander echt
 *    nummer blijft staan (CONFLICT);
 *  - locatie wordt eerst vertaald naar de CORE-depotnaam ("Rotterdam-Europoort; Industrial" → "Rotterdam-Europoort");
 *  - functie, area, land, naam: NIET aangeraakt (eigen Nederlandse functies/correcties blijven staan);
 *  - niemand wordt aangemaakt, gedeactiveerd of verwijderd; het rapport toont wie niet gevonden is en wie ontbreekt.
 * Wijzigingen lopen via het Employee-model (audit-log).
 */

require __DIR__ . '/__sleutel.php';
boels_controleer_sleutel();
header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(120);

$root = null;
foreach ([__DIR__ . '/../laravel_app', __DIR__ . '/..'] as $p) { if (file_exists($p . '/vendor/autoload.php')) { $root = realpath($p); break; } }
if (! $root) exit("FOUT: Laravel niet gevonden.\n");
require $root . '/vendor/autoload.php';
$app = require_once $root . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$apply = ($_GET['apply'] ?? '') === '1';
$nrKolom = ($_GET['nr'] ?? 'b') === 'a' ? 'id_gebruiker' : 'persoons_id';
$metDepot = ($_GET['depot'] ?? '') === '1';
$maak = ($_GET['maak'] ?? '') === '1';
$deactiveer = ($_GET['deactiveer'] ?? '') === '1';   // wie niet meer in het bestand staat: kaart inactief + account uit   // kaarten aanmaken voor wie nog niet in CORE staat

echo "Boels CORE — medewerkers bijwerken uit HR-overzicht (" . ($apply ? 'WEGSCHRIJVEN' : 'PROEFDRAAIEN, niets wordt gewijzigd') . ")\n";
echo "Personeelsnummer uit: " . ($nrKolom === 'id_gebruiker' ? 'Id gebruiker/medewerker' : 'Persoons-id') . " · depot overnemen: " . ($metDepot ? 'ja' : 'nee') . "\n" . str_repeat('=', 78) . "\n\n";

if (empty($_FILES['csv']['tmp_name'])) exit("Geen bestand ontvangen (upload-veld 'csv').\n");
$fh = fopen($_FILES['csv']['tmp_name'], 'r');
$kop = array_map(fn ($k) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $k))), fgetcsv($fh, 0, ';') ?: []);
$rijen = [];
while (($r = fgetcsv($fh, 0, ';')) !== false) {
    if (count($r) < count($kop)) continue;
    $rij = array_combine($kop, array_map(fn ($v) => trim((string) $v), array_slice($r, 0, count($kop))));
    if (($rij['email'] ?? '') === '' && ($rij['naam'] ?? '') === '') continue;
    $rijen[] = $rij;
}
fclose($fh);
echo "Regels in bestand: " . count($rijen) . "\n\n";

$norm = function (string $s): string {
    $t = array_values(array_filter(explode(' ', strtolower(preg_replace('/[^a-zA-Z ]+/', ' ', \Illuminate\Support\Str::ascii($s))))));
    sort($t);
    return implode(' ', $t);
};
// "Giessen, Jeroen van der" → "Jeroen van der Giessen"
$omdraaien = function (string $n): string {
    if (! str_contains($n, ',')) return trim($n);
    [$achter, $voor] = array_map('trim', explode(',', $n, 2));
    return trim($voor . ' ' . $achter);
};

// HR-locatie → depotnaam zoals CORE (en de apps) die gebruiken
$vertaalLocatie = function (string $l): string {
    $kaart = [
        'rotterdam-europoort bp' => 'BP Rotterdam-Europoort', 'rotterdam - botlek exxon' => 'Exxon Rotterdam', 'rtd-europoort gunvor' => 'Gunvor Rotterdam -Europoort',
        'rotterdam-europoort' => 'Rotterdam-Europoort', 'appingedam' => 'Appingedam', 'oude-tonge' => 'Oude-Tonge', 'emmen' => 'Emmen',
        'geleen - chemelot - safety shop' => 'Geleen - Chemelot - Safety Shop', 'geleen - chemelot' => 'Geleen - Chemelot', 'geleen' => 'Geleen',
        'antwerpen' => 'Antwerpen', 'moerdijk shell' => 'Shell Moerdijk', 'pernis shell' => 'Shell Pernis',
    ];
    $k = strtolower(trim($l));
    foreach ($kaart as $begin => $naam) {
        if (str_starts_with($k, $begin)) return $naam;
    }
    return trim($l);
};

$medewerkers = \App\Models\Employee::query()->get();
$opMail = []; $opNaam = [];
foreach ($medewerkers as $e) {
    if ($e->email) $opMail[strtolower(trim($e->email))][] = $e;
    if ($e->name) $opNaam[$norm($e->name)][] = $e;
}

$stat = ['gevonden_mail' => 0, 'gevonden_naam' => 0, 'niet_gevonden' => 0, 'meerdere' => 0, 'manager_wijzigt' => 0, 'manager_al_goed' => 0,
    'nr_gezet' => 0, 'nr_al_goed' => 0, 'nr_conflict' => 0, 'depot_wijkt_af' => 0, 'huidig_is_a' => 0, 'huidig_is_b' => 0];
$nietGevonden = []; $conflicten = []; $depotAfwijkend = []; $gezien = []; $voorbeelden = [];

foreach ($rijen as $rij) {
    $kand = $opMail[strtolower($rij['email'] ?? '')] ?? [];
    $via = 'mail';
    if (! $kand) { $kand = $opNaam[$norm($rij['naam'] ?? '')] ?? []; $via = 'naam'; }
    if (count($kand) !== 1) {
        if (! $kand) { $stat['niet_gevonden']++; $nietGevonden[] = $rij; } else { $stat['meerdere']++; $conflicten[] = "MEERDERE KAARTEN: {$rij['naam']} <{$rij['email']}>"; }
        continue;
    }
    $e = $kand[0];
    $stat[$via === 'mail' ? 'gevonden_mail' : 'gevonden_naam']++;
    $gezien[$e->id] = true;
    $wijz = [];

    $huidigNr = (string) $e->employee_number;
    if ($huidigNr !== '' && $huidigNr === ($rij['id_gebruiker'] ?? null)) $stat['huidig_is_a']++;
    if ($huidigNr !== '' && $huidigNr === ($rij['persoons_id'] ?? null)) $stat['huidig_is_b']++;

    // Leidinggevende
    $mgr = $omdraaien($rij['leidinggevende'] ?? '');
    if ($mgr !== '' && $mgr !== (string) $e->manager) { $wijz['manager'] = $mgr; $stat['manager_wijzigt']++; }
    elseif ($mgr !== '') { $stat['manager_al_goed']++; }

    // Personeelsnummer: alleen als leeg of AUTO-
    $nieuwNr = (string) ($rij[$nrKolom] ?? '');
    if ($nieuwNr !== '') {
        if ($huidigNr === $nieuwNr) { $stat['nr_al_goed']++; }
        elseif ($huidigNr === '' || str_starts_with($huidigNr, 'AUTO-') || ! preg_match('/^\d+$/', $huidigNr)) {   // zelfgemaakt (AUTO-…, AAAAA) → altijd overschrijven
            $bezet = \App\Models\Employee::where('employee_number', $nieuwNr)->where('id', '!=', $e->id)->first();
            if ($bezet) { $stat['nr_conflict']++; $conflicten[] = "NUMMER {$nieuwNr} al in gebruik door #{$bezet->id} {$bezet->name} (voor {$e->name})"; }
            else { $wijz['employee_number'] = $nieuwNr; $stat['nr_gezet']++; }
        } else { $stat['nr_conflict']++; $conflicten[] = "NUMMER: {$e->name} heeft {$huidigNr}, bestand zegt {$nieuwNr} — blijft staan"; }
    }

    // Depot (alleen melden, overnemen met &depot=1) — HR-locatie eerst vertalen naar de CORE-depotnaam
    $loc = $vertaalLocatie($rij['locatie'] ?? '');
    if ($loc !== '' && $loc !== (string) $e->depot) {
        $stat['depot_wijkt_af']++;
        $depotAfwijkend[] = "{$e->name}: CORE '{$e->depot}' → bestand '{$loc}'";
        if ($metDepot) $wijz['depot'] = $loc;
    }

    if ($wijz && count($voorbeelden) < 8) $voorbeelden[] = "#{$e->id} {$e->name}: " . json_encode($wijz, JSON_UNESCAPED_UNICODE);
    if ($wijz && $apply) {
        $e->fill($wijz)->save();
    }
}

echo "HERKEND: {$stat['gevonden_mail']} op e-mail, {$stat['gevonden_naam']} op naam · niet gevonden: {$stat['niet_gevonden']} · meerdere kaarten: {$stat['meerdere']}\n";
echo "LEIDINGGEVENDE: {$stat['manager_wijzigt']} " . ($apply ? 'bijgewerkt' : 'te wijzigen') . ", {$stat['manager_al_goed']} al goed\n";
echo "PERSONEELSNUMMER: {$stat['nr_gezet']} " . ($apply ? 'gezet' : 'te zetten') . ", {$stat['nr_al_goed']} al goed, {$stat['nr_conflict']} conflict\n";
echo "   (huidig nummer gelijk aan Id gebruiker: {$stat['huidig_is_a']}, gelijk aan Persoons-id: {$stat['huidig_is_b']})\n";
echo "DEPOT wijkt af: {$stat['depot_wijkt_af']}" . ($metDepot ? ($apply ? ' — overgenomen' : ' — wordt overgenomen') : ' — niet aangeraakt (zet &depot=1)') . "\n\n";
if ($voorbeelden) echo "Voorbeelden van wijzigingen:\n  " . implode("\n  ", $voorbeelden) . "\n\n";
if ($depotAfwijkend) echo "Depot afwijkend:\n  " . implode("\n  ", $depotAfwijkend) . "\n\n";
if ($conflicten) echo "Let op:\n  " . implode("\n  ", $conflicten) . "\n\n";
// Nieuwe kaarten (&maak=1)
$gemaakt = [];
if ($maak && $nietGevonden) {
    $functieNl = ['mechanic' => 'Monteur', 'driver' => 'Chauffeur', 'warehouse employee' => 'Expeditie', 'commercial administrative employee' => 'Binnendienst',
        'manager area' => 'Area Manager', 'administrative employee' => 'Administrative Employee'];
    $bu = \App\Models\BusinessUnit::whereRaw('LOWER(name) = ?', ['industrial'])->first();
    foreach ($nietGevonden as $i => $r) {
        $depot = $vertaalLocatie($r['locatie'] ?? '');
        $od = \App\Models\OrgDepot::with('area')->where('name', $depot)->first();
        $nr = (string) ($r[$nrKolom] ?? '');
        if ($nr !== '' && \App\Models\Employee::where('employee_number', $nr)->exists()) {
            echo "LET OP: nummer {$nr} van {$r['naam']} is al in gebruik — kaart niet aangemaakt\n";
            continue;
        }
        $data = [
            'name' => $r['naam'], 'email' => $r['email'], 'employee_number' => $nr !== '' ? $nr : null,
            'manager' => $omdraaien($r['leidinggevende'] ?? '') ?: null, 'depot' => $depot ?: null,
            'area' => $od?->area?->name, 'country' => $od?->area?->country ?: ($od ? 'Nederland' : null),
            'function' => $functieNl[strtolower($r['functie'] ?? '')] ?? ($r['functie'] ?: null),
            'business_unit_id' => $bu?->id, 'active' => true,
        ];
        $gemaakt[] = "{$r['naam']} · " . ($data['function'] ?? '-') . " · {$depot} / " . ($data['area'] ?? '?') . " · nr {$nr} · leidinggevende " . ($data['manager'] ?? '-');
        if ($apply) {
            \App\Models\Employee::create($data);
            unset($nietGevonden[$i]);
        }
    }
    echo ($apply ? "AANGEMAAKT" : "WORDT AANGEMAAKT") . " (" . count($gemaakt) . "):\n  " . implode("\n  ", $gemaakt) . "\n\n";
}
if ($nietGevonden) {
    echo "In het bestand maar GEEN kaart in CORE (nieuw? andere e-mail?):\n";
    foreach ($nietGevonden as $r) echo "  - {$r['naam']} <{$r['email']}> · {$r['functie']} · {$r['locatie']}\n";
    echo "\n";
}
$ontbreekt = $medewerkers->filter(fn ($e) => $e->active && ! isset($gezien[$e->id]) && ! in_array((string) $e->source_system, ['handmatig', 'telefoonlijst'], true));
if ($ontbreekt->isNotEmpty()) {
    echo "Actief in CORE maar NIET in het bestand (uit dienst? andere BU?)" . ($deactiveer ? ':' : ' — niets mee gedaan (zet &deactiveer=1):') . "\n";
    foreach ($ontbreekt->sortBy('name') as $e) {
        $accounts = \App\Models\User::where('employee_id', $e->id)->orWhere(fn ($q) => $q->whereNotNull('email')->where('email', $e->email))->get();
        echo "  - #{$e->id} {$e->name} <{$e->email}> · {$e->function} · {$e->depot}" . ($accounts->isNotEmpty() ? ' · account: ' . $accounts->map(fn ($u) => '#' . $u->id . ' ' . $u->status)->implode(', ') : ' · geen account');
        if ($deactiveer) {
            echo $apply ? ' → kaart INACTIEF' . ($accounts->isNotEmpty() ? ', account UIT' : '') : ' → wordt inactief' . ($accounts->isNotEmpty() ? ', account uit' : '');
            if ($apply) {
                $e->fill(['active' => false])->save();
                foreach ($accounts as $u) {
                    $u->forceFill(['active' => false, 'status' => \App\Models\User::STATUS_DISABLED])->save();
                }
            }
        }
        echo "\n";
    }
}
