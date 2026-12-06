<?php
/**
 * Boels CORE — ALLEEN-LEZEN controle: staan inhuurartikelen (item description "Inhuurartikel", "Inhuur…",
 * "Diverse huur", "Several rental") met hun memo in de SAP-uploads? Wijzigt niets.
 *   https://databasehub.sorai.nl/__inhuurcheck.php?k=<DEPLOY_SECRET>
 * Let op: item_status 'Inhuur' (= staat in huur) is iets anders en wordt hier alleen ter vergelijking geteld.
 */
$secret = null;
foreach ([__DIR__ . '/../laravel_app/.env', __DIR__ . '/../.env'] as $envFile) {
    if (file_exists($envFile) && preg_match('/^DEPLOY_SECRET=(.+)$/m', file_get_contents($envFile), $m)) { $secret = trim($m[1]); break; }
}
if ($secret === null || $secret === '' || ! hash_equals($secret, (string) ($_GET['k'] ?? ''))) { http_response_code(403); exit('forbidden'); }
header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(120);
$root = null;
foreach ([__DIR__ . '/../laravel_app', __DIR__ . '/..'] as $p) { if (file_exists($p . '/vendor/autoload.php')) { $root = realpath($p); break; } }
if (! $root) exit("FOUT: Laravel niet gevonden.\n");
require $root . '/vendor/autoload.php';
$app = require_once $root . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

if (isset($_GET['orgdepots'])) {
    foreach (DB::table('org_depots')->leftJoin('org_areas', 'org_areas.id', '=', 'org_depots.area_id')->orderBy('org_depots.number')->get(['org_depots.id', 'org_depots.name', 'org_depots.number', 'org_areas.name as area']) as $d) echo "  #{$d->id} | {$d->number} | {$d->name} | {$d->area}\n";
    exit;
}
if (isset($_GET['depots'])) {
    echo "== laatste uploads per soort: regels / overgeslagen\n";
    foreach (DB::table('sap_uploads')->orderByDesc('id')->limit(12)->get(['id', 'soort', 'bestandsnaam', 'regels', 'overgeslagen', 'created_at']) as $u) echo "  #{$u->id} {$u->soort} | {$u->regels} regels | {$u->overgeslagen} overgeslagen | {$u->bestandsnaam} | {$u->created_at}\n";
    echo "  config sap.depot = '" . config('sap.depot') . "'\n";
    foreach (['hire_lines', 'planning_lines', 'reservation_lines'] as $t) {
        $up = DB::table($t)->max('upload_id');
        echo "== $t (upload $up): contractprefix → aantal contracten\n";
        foreach (DB::table($t)->where('upload_id', $up)->selectRaw('substr(contract_number,1,3) p, count(distinct contract_number) n')->groupBy('p')->orderByDesc('n')->get() as $r) echo "  {$r->p}: {$r->n}\n";
        if ($t === 'hire_lines') foreach (DB::table($t)->where('upload_id', $up)->selectRaw('depot, count(*) n')->groupBy('depot')->get() as $r) echo "  depotkolom {$r->depot}: {$r->n}\n";
    }
    $pad = dirname($root, 2) . '/boels.sorai.nl/public_html/data/boels_inhuur.sqlite';
    $pdo = new PDO('sqlite:' . $pad); $pdo->exec('PRAGMA query_only = ON');
    echo "== oude app: depot → contractprefixen (alle regels)\n";
    foreach ($pdo->query("SELECT d.name, substr(r.contract_number,1,3) p, count(*) n FROM rentals r LEFT JOIN depots d ON d.id=r.depot_id GROUP BY d.name, p ORDER BY d.name") as $r) echo "  {$r['name']} | {$r['p']} | {$r['n']}\n";
    exit;
}

if (isset($_GET['schema'])) {
    $pad = dirname($root, 2) . '/boels.sorai.nl/public_html/data/boels_inhuur.sqlite';
    if (! is_file($pad)) $pad = dirname($root, 3) . '/boels.sorai.nl/public_html/data/boels_inhuur.sqlite';
    echo "pad: " . (is_file($pad) ? 'gevonden ' . filesize($pad) . ' bytes' : 'NIET gevonden') . "\n";
    echo "root: $root\n";
    $pdo = new PDO('sqlite:' . $pad, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA query_only = ON');
    foreach ($pdo->query("SELECT name, sql FROM sqlite_master WHERE type IN ('table','index') AND sql IS NOT NULL ORDER BY type DESC, name") as $r) {
        $n = '';
        if (strpos($r['sql'], 'CREATE TABLE') === 0) $n = ' -- ' . $pdo->query('SELECT count(*) FROM "' . $r['name'] . '"')->fetchColumn() . ' rijen';
        echo $r['sql'] . ";" . $n . "\n";
    }
    echo "\n-- statussen\n";
    foreach ($pdo->query("SELECT status, count(*) n FROM rentals GROUP BY status") as $r) echo "{$r['n']}x {$r['status']}\n";
    echo "\n-- settings-sleutels\n";
    foreach ($pdo->query("SELECT key FROM settings") as $r) echo $r['key'] . "\n";
    echo "\n-- mail_templates\n";
    foreach ($pdo->query("SELECT * FROM mail_templates") as $r) { echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n"; }
    $base = dirname($pad, 2);
    echo "\n-- uploads onder $base\n";
    foreach (['uploads', 'uploads/supplier_documents', 'uploads/return_photos', 'data'] as $d) {
        $f = glob($base . '/' . $d . '/*') ?: [];
        echo "$d: " . count($f) . " items, " . round(array_sum(array_map(fn ($x) => is_file($x) ? filesize($x) : 0, $f)) / 1048576, 1) . " MB; " . implode(', ', array_map('basename', array_slice($f, 0, 6))) . "\n";
    }
    exit;
}

$isInhuur = function ($q, $col = 'item_description') {
    $q->where(function ($w) use ($col) {
        $w->where($col, 'like', 'Inhuur%')->orWhere($col, 'like', 'Diverse huur%')->orWhere($col, 'like', 'Several rental%');
    });
};
$contracten = [];

foreach ([['hire_lines', 'notes', 'WOW'], ['planning_lines', 'memo', '3.4 Contractregels'], ['reservation_lines', null, 'Reserveringen']] as [$tabel, $memo, $naam]) {
    $up = DB::table($tabel)->max('upload_id');
    echo "=== $naam ($tabel), upload $up ===\n";
    if (! $up) { echo "geen regels\n\n"; continue; }
    $u = DB::table('sap_uploads')->where('id', $up)->first(['bestandsnaam', 'created_at', 'regels']);
    echo "bestand: {$u->bestandsnaam} · {$u->created_at} · {$u->regels} regels\n";
    $basis = DB::table($tabel)->where('upload_id', $up);
    $q = (clone $basis); $isInhuur($q);
    echo "inhuurartikel-regels: " . (clone $q)->count() . "\n";
    if ($memo) echo "  waarvan met $memo gevuld: " . (clone $q)->whereNotNull($memo)->where($memo, '!=', '')->count() . "\n";
    echo "  per omschrijving:\n";
    foreach ((clone $q)->select('item_description', DB::raw('count(*) n'))->groupBy('item_description')->orderByDesc('n')->limit(25)->get() as $r) echo "    {$r->n}× {$r->item_description}\n";
    echo "  per artikelnummer:\n";
    foreach ((clone $q)->select('item_number', DB::raw('count(*) n'))->groupBy('item_number')->orderByDesc('n')->limit(15)->get() as $r) echo "    {$r->n}× {$r->item_number}\n";
    if ($tabel === 'planning_lines') {
        echo "  item_status van inhuurartikelen:\n";
        foreach ((clone $q)->select('item_status', DB::raw('count(*) n'))->groupBy('item_status')->get() as $r) echo "    {$r->n}× {$r->item_status}\n";
        echo "  (ter vergelijking) ALLE regels met item_status 'Inhuur': " . (clone $basis)->where('item_status', 'Inhuur')->count() . "\n";
    }
    if ($tabel === 'hire_lines') {
        echo "  status van inhuurartikelen:\n";
        foreach ((clone $q)->select('status', DB::raw('count(*) n'))->groupBy('status')->get() as $r) echo "    {$r->n}× {$r->status}\n";
    }
    echo "  voorbeelden:\n";
    $cols = array_values(array_filter(['contract_number', 'item_number', 'item_description', $memo, $tabel === 'planning_lines' ? 'item_status' : ($tabel === 'hire_lines' ? 'status' : null), 'customer_name']));
    foreach ((clone $q)->orderByDesc('id')->limit(25)->get($cols) as $r) {
        $a = (array) $r; $contracten[$tabel][] = $a['contract_number'];
        echo '    ' . implode(' | ', array_map(fn ($v) => mb_strimwidth((string) $v, 0, 70, '…'), $a)) . "\n";
    }
    $contracten[$tabel] = (clone $q)->distinct()->pluck('contract_number')->all();
    echo "\n";
}

// Vergelijking met de oude inhuur-app (alleen lezen)
$pad = dirname($root, 2) . '/boels.sorai.nl/public_html/data/boels_inhuur.sqlite';
if (! is_file($pad)) $pad = dirname($root, 3) . '/boels.sorai.nl/public_html/data/boels_inhuur.sqlite';
echo "=== Oude inhuur-app ===\n";
if (is_file($pad)) {
    $pdo = new PDO('sqlite:' . $pad, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA query_only = ON');
    $rij = $pdo->query("SELECT contract_number, status FROM rentals WHERE COALESCE(deleted_by_admin,0)=0 AND status IN ('IN HUUR','OPDRACHT VERZONDEN','AFGEMELD','RETOUR NIET AFGEMELD')")->fetchAll(PDO::FETCH_ASSOC);
    $open = array_unique(array_column($rij, 'contract_number'));
    echo "open inhuurcontracten in oude app: " . count($open) . "\n";
    $wow = array_flip($contracten['hire_lines'] ?? []); $pl = array_flip($contracten['planning_lines'] ?? []);
    $inWow = 0; $inPl = 0; $geen = [];
    foreach ($open as $c) { $a = isset($wow[$c]); $b = isset($pl[$c]); $inWow += $a; $inPl += $b; if (! $a && ! $b) $geen[] = $c; }
    echo "  daarvan met inhuurartikel in WOW: $inWow · in 3.4: $inPl\n";
    echo "  zonder inhuurartikel in SAP-uploads (" . count($geen) . "): " . implode(', ', array_slice($geen, 0, 30)) . "\n";
    // staan die contracten überhaupt in WOW (met andere omschrijving)?
    if ($geen) {
        $up = DB::table('hire_lines')->max('upload_id');
        foreach (array_slice($geen, 0, 8) as $c) {
            $r = DB::table('hire_lines')->where('upload_id', $up)->where('contract_number', $c)->limit(6)->get(['item_number', 'item_description', 'notes']);
            echo "    $c in WOW: " . ($r->isEmpty() ? 'niet aanwezig' : $r->map(fn ($x) => $x->item_number . ' ' . $x->item_description . ($x->notes ? ' [' . mb_strimwidth($x->notes, 0, 40, '…') . ']' : ''))->implode(' ; ')) . "\n";
        }
    }
    $sapNiet = array_diff($contracten['hire_lines'] ?? [], $open);
    echo "  inhuurartikel-contracten in WOW die NIET open staan in oude app: " . count($sapNiet) . "\n";
} else {
    echo "database niet gevonden ($pad)\n";
}
echo "\nklaar\n";
