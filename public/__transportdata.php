<?php
/**
 * Alleen-lezen verkenning (Wim 15-12-2026): welke Smartview-data in CORE zegt iets over transport/ritten?
 * Per bron (laatste upload): aantal regels, vulgraad van lever-/ophaal-/adresvelden, waarden van type/methode-velden
 * en artikelregels die op transport lijken. Wijzigt niets. Sleutel via header X-Deploy-Key.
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

use App\Models\SapUpload;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$bronnen = [
    'planning' => 'planning_orders', 'planning_regels' => 'planning_lines', 'reserveringen' => 'reservation_lines',
    'wow' => 'hire_lines', 'goederen_in' => 'goods_in_lines',
];
$transportWoorden = ['%transport%', '%vracht%', '%vervoer%', '%bezorg%', '%levering%', '%ophaal%', '%delivery%', '%collection%', '%freight%', '%haulage%', '%kraan%'];

echo "CORE — transportdata in Smartview-uploads (" . now()->format('d-m-Y H:i') . ")\n" . str_repeat('=', 70) . "\n";

foreach ($bronnen as $soort => $tabel) {
    echo "\n### $soort ($tabel)\n";
    if (! Schema::hasTable($tabel)) { echo "  (tabel bestaat niet)\n"; continue; }
    $u = SapUpload::laatste($soort);
    $q = fn () => DB::table($tabel)->when($u && Schema::hasColumn($tabel, 'upload_id'), fn ($x) => $x->where('upload_id', $u->id));
    echo '  laatste upload: ' . ($u ? ($u->created_at?->format('d-m-Y H:i') . ' · ' . ($u->bestandsnaam ?? $u->original_name ?? '')) : 'geen') . "\n";
    $n = $q()->count();
    echo "  regels: $n\n";
    if (! $n) continue;
    $kols = Schema::getColumnListing($tabel);
    // Vulgraad van velden die voor een rit nodig zijn
    $nuttig = array_values(array_intersect($kols, ['delivery_date', 'delivery_time', 'hire_start_date', 'hire_end_date', 'hire_end_time', 'coll_date', 'coll_time', 'collection_date',
        'place_of_delivery', 'location', 'del_memo', 'pick_up_info', 'delivery_name', 'delivery_address', 'delivery_postal_code', 'street', 'city', 'transport', 'unconfirmed_collection',
        'memo', 'notes', 'project_number', 'customer_number', 'type', 'type_raw', 'soort', 'depot', 'hiring_depot', 'ordered_by', 'your_reference', 'their_ref']));
    foreach ($nuttig as $k) {
        $gevuld = $q()->whereNotNull($k)->where($k, '<>', '')->count();
        echo '  ' . str_pad($k, 24) . str_pad(round($gevuld / $n * 100) . '%', 6) . " gevuld\n";
    }
    // Waarden van type-achtige velden
    foreach (array_intersect($kols, ['type', 'type_raw', 'soort', 'contract_status', 'item_status', 'transport', 'unconfirmed_collection', 'offerte_status']) as $k) {
        $w = $q()->select($k, DB::raw('count(*) n'))->groupBy($k)->orderByDesc('n')->limit(12)->pluck('n', $k)->all();
        echo "  waarden $k: " . json_encode($w, JSON_UNESCAPED_UNICODE) . "\n";
    }
    // Artikelregels die op transport lijken
    if (in_array('item_description', $kols, true)) {
        $t = $q()->where(function ($w) use ($transportWoorden) { foreach ($transportWoorden as $p) $w->orWhere('item_description', 'like', $p); })
            ->select('item_number', 'item_description', DB::raw('count(*) n'))->groupBy('item_number', 'item_description')->orderByDesc('n')->limit(15)->get();
        echo '  artikelregels die op transport lijken: ' . ($t->isEmpty() ? 'geen' : '') . "\n";
        foreach ($t as $r) echo "    {$r->n}× {$r->item_number} · {$r->item_description}\n";
    }
    // Voorbeeld van memo/locatie-teksten (eerste 6, ingekort)
    foreach (array_intersect($kols, ['del_memo', 'pick_up_info', 'place_of_delivery', 'location', 'memo']) as $k) {
        $vb = $q()->whereNotNull($k)->where($k, '<>', '')->limit(6)->pluck($k)->map(fn ($s) => mb_substr(preg_replace('/\s+/', ' ', (string) $s), 0, 90))->all();
        if ($vb) { echo "  voorbeelden $k:\n"; foreach ($vb as $s) echo "    - $s\n"; }
    }
}

// Transportkosten-instellingen (transportcalculator) ter info
if (Schema::hasTable('transport_settings')) echo "\ntransport_settings: " . DB::table('transport_settings')->count() . " regel(s)\n";
echo "\n(alleen gelezen — niets gewijzigd)\n";
