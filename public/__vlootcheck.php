<?php
/**
 * Alleen-lezen controle beschikbaarheid (Wim 16-12-2026): wat staat er in de laatste vlootupload voor een artikel?
 * ?q=zoektekst (omschrijving) of ?subgroep=12345. Per depot × ruwe status (zoals in Smartview) en de afgeleide status.
 * Sleutel via header X-Deploy-Key. Wijzigt niets.
 */
require __DIR__ . '/__sleutel.php';
boels_controleer_sleutel();
header('Content-Type: text/plain; charset=utf-8');
$root = null;
foreach ([__DIR__ . '/../laravel_app', __DIR__ . '/..'] as $p) { if (file_exists($p . '/vendor/autoload.php')) { $root = realpath($p); break; } }
require $root . '/vendor/autoload.php';
$app = require_once $root . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

$vl = \App\Models\SapUpload::laatste('vloot');
echo "Vlootupload: " . ($vl ? $vl->created_at . ' · ' . $vl->bestandsnaam . ' · rapportdatum ' . ($vl->rapportdatum?->toDateString() ?? '-') . ' · ' . $vl->regels . ' regels' : 'geen') . "\n";
$q = trim((string) ($_GET['q'] ?? '')); $sub = trim((string) ($_GET['subgroep'] ?? ''));
$b = DB::table('fleet_items')->where('upload_id', $vl->id);
if ($sub !== '') $b->where('group_code', $sub); else foreach (preg_split('/\s+/', $q) as $w) if ($w !== '') $b->where('item_description', 'like', "%$w%");
$groepen = (clone $b)->selectRaw('group_code, MAX(item_description) oms, COUNT(*) n')->groupBy('group_code')->orderByDesc('n')->limit(8)->get();
foreach ($groepen as $g) {
    echo "\n=== subgroep {$g->group_code} · {$g->oms} · {$g->n} stuks\n";
    foreach (DB::table('fleet_items')->where('upload_id', $vl->id)->where('group_code', $g->group_code)->selectRaw("depot, status, status_key, COUNT(*) n")->groupBy('depot', 'status', 'status_key')->orderBy('depot')->get() as $r) {
        echo '  depot ' . str_pad((string) $r->depot, 6) . str_pad('"' . $r->status . '"', 26) . ' → ' . str_pad((string) $r->status_key, 12) . $r->n . "\n";
    }
    echo "  per omschrijving (depot 759):\n";
    foreach (DB::table('fleet_items')->where('upload_id', $vl->id)->where('group_code', $g->group_code)->where('depot', '759')->selectRaw("item_description, status_key, COUNT(*) n")->groupBy('item_description', 'status_key')->orderBy('item_description')->get() as $r) {
        echo '    ' . str_pad(mb_substr($r->item_description, 0, 45), 46) . str_pad($r->status_key, 12) . $r->n . "\n";
    }
    $kol = \Illuminate\Support\Facades\Schema::getColumnListing('fleet_items');
    echo "  kolommen: " . implode(', ', $kol) . "\n";
    $vb = DB::table('fleet_items')->where('upload_id', $vl->id)->where('group_code', $g->group_code)->where('depot', '759')->limit(3)->get();
    foreach ($vb as $v) echo '  voorbeeld: ' . json_encode($v, JSON_UNESCAPED_UNICODE) . "\n";
}
$res = \App\Models\SapUpload::laatste('reserveringen');
if ($res && $groepen->count()) {
    $codes = $groepen->pluck('group_code')->all();
    echo "\nReserveringen in 3.4 (" . $res->created_at . ") op deze subgroepen/artikelen:\n";
    foreach (DB::table('reservation_lines')->where('upload_id', $res->id)->where(function ($w) use ($codes) { $w->whereIn('item_number', $codes); })->selectRaw('contract_status, COUNT(*) regels, SUM(qty) stuks')->groupBy('contract_status')->get() as $r) {
        echo "  {$r->contract_status}: {$r->regels} regels, {$r->stuks} stuks\n";
    }
    echo "\nPer regel (subgroep, contract, status, aantal, leverdatum, regel-leverdatum, klant):\n";
    foreach (DB::table('reservation_lines')->where('upload_id', $res->id)->whereIn('item_number', $codes)->orderBy('delivery_date')->get() as $r) {
        echo '  ' . $r->item_number . '  ' . $r->contract_number . '  ' . str_pad((string) $r->contract_status, 10) . str_pad((string) $r->type, 9) . str_pad((string) (float) $r->qty, 6) . substr((string) $r->delivery_date, 0, 10) . '  ' . substr((string) ($r->item_delivery_date ?? ''), 0, 10) . '  ' . mb_substr((string) $r->customer_name, 0, 30) . "\n";
    }
    $plan = \App\Models\SapUpload::laatste('planning_regels');
    if ($plan) {
        echo "\n8.A toegekend (al aan een contract gekoppeld) op deze subgroepen:\n";
        foreach (DB::table('planning_lines')->where('upload_id', $plan->id)->whereIn('item_number', $codes)->selectRaw('contract_number, item_status, SUM(qty) n')->groupBy('contract_number', 'item_status')->get() as $r) {
            echo "  {$r->contract_number} {$r->item_status} {$r->n}\n";
        }
    }
}
