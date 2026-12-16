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

if (($_GET['transfers'] ?? '') === '1') {
    $p = \App\Models\SapUpload::laatste('planning');
    echo "8.7 " . $p->created_at . "\n";
    $kol = \Illuminate\Support\Facades\Schema::getColumnListing('planning_orders');
    echo "kolommen: " . implode(', ', $kol) . "\n";
    $res = \App\Models\SapUpload::laatste('reserveringen'); $pr = \App\Models\SapUpload::laatste('planning_regels'); $wow = \App\Models\SapUpload::laatste('wow');
    foreach (DB::table('planning_orders')->where('upload_id', $p->id)->whereIn('soort', ['transfer_uit', 'transfer_in'])->orderBy('delivery_date')->limit(12)->get() as $o) {
        $n34 = $res ? DB::table('reservation_lines')->where('upload_id', $res->id)->where('contract_number', $o->order_number)->count() : 0;
        $n8a = $pr ? DB::table('planning_lines')->where('upload_id', $pr->id)->where('contract_number', $o->order_number)->count() : 0;
        $nw = $wow ? DB::table('hire_lines')->where('upload_id', $wow->id)->where('contract_number', $o->order_number)->count() : 0;
        echo json_encode((array) $o, JSON_UNESCAPED_UNICODE) . "  | regels 3.4=$n34 8.A=$n8a WOW=$nw\n";
    }
    exit;
}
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
// Kruiscontrole per machinenummer (Wim 16-12-2026): "Beschikbaar" op 759 tegen WOW / 3.4 / 0.05 / 8.A
if (($_GET['kruis'] ?? '') === '1' && $groepen->count()) {
    $g = (string) $groepen->first()->group_code;
    $items = DB::table('fleet_items')->where('upload_id', $vl->id)->where('group_code', $g)->where('depot', '759')->where('status_key', 'beschikbaar')->get(['item_number', 'item_description']);
    $nrs = $items->pluck('item_number')->map(fn ($x) => (string) $x)->all();
    $wow = \App\Models\SapUpload::laatste('wow'); $res0 = \App\Models\SapUpload::laatste('reserveringen'); $gi = \App\Models\SapUpload::laatste('goederen_in'); $pr = \App\Models\SapUpload::laatste('planning_regels');
    $inWow = $wow ? DB::table('hire_lines')->where('upload_id', $wow->id)->whereIn('item_number', $nrs)->get(['item_number', 'contract_number', 'status'])->keyBy('item_number') : collect();
    $in34 = $res0 ? DB::table('reservation_lines')->where('upload_id', $res0->id)->whereIn('item_number', $nrs)->get(['item_number', 'contract_number', 'type', 'contract_status'])->keyBy('item_number') : collect();
    $inGi = $gi ? DB::table('goods_in_lines')->where('upload_id', $gi->id)->whereIn('item_number', $nrs)->get(['item_number', 'contract_number'])->keyBy('item_number') : collect();
    $in8a = $pr ? DB::table('planning_lines')->where('upload_id', $pr->id)->whereIn('item_number', $nrs)->get(['item_number', 'contract_number', 'item_status'])->keyBy('item_number') : collect();
    echo "\nKRUISCONTROLE subgroep $g: " . count($nrs) . " machines 'Beschikbaar' op 759\n";
    $tel = ['WOW (in huur)' => 0, '3.4 (aan contract)' => 0, '0.05 (nog af te melden)' => 0, '8.A (toegekend)' => 0, 'nergens' => 0];
    foreach ($items->sortBy('item_description') as $it) {
        $n = (string) $it->item_number; $waar = [];
        if ($w = $inWow->get($n)) { $waar[] = 'WOW ' . $w->contract_number . ' ' . $w->status; $tel['WOW (in huur)']++; }
        if ($r = $in34->get($n)) { $waar[] = '3.4 ' . $r->contract_number . ' ' . $r->type; $tel['3.4 (aan contract)']++; }
        if ($x = $inGi->get($n)) { $waar[] = '0.05 ' . $x->contract_number; $tel['0.05 (nog af te melden)']++; }
        if ($p = $in8a->get($n)) { $waar[] = '8.A ' . $p->contract_number . ' ' . $p->item_status; $tel['8.A (toegekend)']++; }
        if (!$waar) $tel['nergens']++;
        echo '  ' . str_pad($n, 12) . str_pad(mb_substr($it->item_description, 0, 38), 39) . ($waar ? implode(' | ', $waar) : '-') . "\n";
    }
    echo "  Samenvatting: " . json_encode($tel, JSON_UNESCAPED_UNICODE) . "\n";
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
