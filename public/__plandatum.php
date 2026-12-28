<?php
/**
 * Alleen-lezen (Wim 18-12-2026): welke datum toont de planning per order, en welke datums staan er in de exports?
 * 8.7 DelDate, 3.4 DELIVERY DATE (contract) en ITEM DELIVERY DATE (per regel), 8.A DELIVER DATE, HIRE START. Wijzigt niets.
 * ?nr=… voor één order. Sleutel via header X-Deploy-Key.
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

$p = \App\Models\SapUpload::laatste('planning'); $r = \App\Models\SapUpload::laatste('reserveringen'); $pl = \App\Models\SapUpload::laatste('planning_regels');
echo "8.7 {$p?->created_at} · 3.4 {$r?->created_at} · 8.A {$pl?->created_at}\n";
// ?profiel26=1 (Wim 28-12-2026): kolommen van de laatste 2.6 met gevuld/waarden
if (!empty($_GET['profiel26'])) {
    $u = \App\Models\SapUpload::laatste('reserveringen_26');
    $sv = $u?->samenvatting ?? [];
    echo "2.6 upload #" . ($u?->id ?? '-') . ' ' . ($u?->created_at ?? '') . ', ' . ($u?->regels ?? 0) . " regels\n";
    if (empty($sv['profiel'])) { echo "(nog geen kolomprofiel: upload de 2.6 opnieuw)\n"; exit; }
    foreach ($sv['profiel'] as $c) {
        $letter = ''; $n = $c['kol'] + 1; while ($n > 0) { $m = ($n - 1) % 26; $letter = chr(65 + $m) . $letter; $n = intdiv($n - 1, 26); }
        echo str_pad($letter, 3) . ' ' . str_pad(mb_substr($c['kop'] ?: '(geen kop)', 0, 34), 35) . ' gevuld ' . str_pad((string) $c['gevuld'], 5) . ' versch. ' . str_pad((string) $c['verschillend'], 4) . ' · '
            . implode(' | ', array_map(fn ($w, $n) => "$w ($n)", array_keys($c['top']), $c['top'])) . "\n";
    }
    exit;
}
// ?dekking=1 (Wim 28-12-2026): leveringen uit de 3.4 (vandaag t/m +7) — staan ze in de 8.7, per contractstatus
if (!empty($_GET['dekking'])) {
    $in87 = DB::table('planning_orders')->where('upload_id', $p->id)->pluck('order_number')->map(fn ($x) => (string) $x)->flip();
    $rijen = DB::table('reservation_lines')->where('upload_id', $r->id)->where('is_contract', 1)
        ->whereRaw('COALESCE(item_delivery_date, delivery_date) BETWEEN ? AND ?', [date('Y-m-d'), date('Y-m-d', strtotime('+7 days'))])
        ->selectRaw('contract_number, MAX(contract_status) st, MAX(offerte_status) os, MAX(delivery_name) dn, MAX(street) str')->groupBy('contract_number')->get();
    $t = [];
    foreach ($rijen as $x) { $k = ($x->st ?: '?') . ' / ' . ($x->os ?: '-') . ' / ' . ($x->str || $x->dn ? 'met adres' : 'GEEN adres'); $t[$k][isset($in87[(string) $x->contract_number]) ? 'in' : 'uit'][] = $x->contract_number; }
    ksort($t);
    echo "3.4-contracten met leverdatum vandaag t/m +7: " . count($rijen) . "\n(status / offerte / adres): in 8.7 · niet in 8.7\n";
    foreach ($t as $k => $v) echo "  $k: " . count($v['in'] ?? []) . ' · ' . count($v['uit'] ?? []) . (isset($v['uit']) ? '  bv. ' . implode(', ', array_slice($v['uit'], 0, 4)) : '') . "\n";
    exit;
}
// ?bestellers=1 (Wim 24-12-2026): hoeveel 8.A-regels hebben besteller-contact, met voorbeelden
if (!empty($_GET['bestellers'])) {
    $n = DB::table('planning_lines')->where('upload_id', $pl->id)->count();
    $m = DB::table('planning_lines')->where('upload_id', $pl->id)->where(fn ($q) => $q->whereNotNull('besteller_email')->orWhereNotNull('besteller_mobiel')->orWhereNotNull('besteller_telefoon'))->count();
    echo "8.A upload #{$pl->id}: $n regels, waarvan $m met besteller-contact\n";
    $sv = is_array($pl->samenvatting) ? $pl->samenvatting : (json_decode((string) $pl->samenvatting, true) ?: []);
    echo "kolommen in het bestand: " . (isset($sv['koppen']) ? implode(' | ', $sv['koppen']) : '(niet bewaard bij deze upload)') . "\n";
    foreach (DB::table('planning_lines')->where('upload_id', $pl->id)->whereNotNull('besteller_email')->selectRaw('contract_number, MAX(besteller_email) e, MAX(besteller_mobiel) m, MAX(besteller_telefoon) t')->groupBy('contract_number')->limit(3)->get() as $x)
        echo "  {$x->contract_number}: " . ($x->e ? 'e-mail ja' : '-') . ' · ' . ($x->m ? 'mobiel ja' : '-') . ' · ' . ($x->t ? 'tel ja' : '-') . "\n";
    exit;
}
// ?project=nr (Wim 22-12-2026): per contract onder welk projectnummer het in 8.A / WOW staat + referentie; ook contracten met dezelfde referentie buiten het project
if ($proj = preg_replace('/\D/', '', (string) ($_GET['project'] ?? ''))) {
    $w = \App\Models\SapUpload::laatste('wow');
    $c = [];
    if ($pl) foreach (DB::table('planning_lines')->where('upload_id', $pl->id)->where('project_number', $proj)->selectRaw('contract_number, MAX(project_number) p, MAX(their_ref) ref')->groupBy('contract_number')->get() as $x) $c[$x->contract_number]['8.A'] = "project {$x->p} · ref " . ($x->ref ?: '-');
    if ($w) foreach (DB::table('hire_lines')->where('upload_id', $w->id)->where('project_number', $proj)->selectRaw('contract_number, MAX(project_number) p, MAX(your_reference) ref')->groupBy('contract_number')->get() as $x) $c[$x->contract_number]['WOW'] = "project {$x->p} · ref " . ($x->ref ?: '-');
    if ($r && $c) foreach (DB::table('reservation_lines')->where('upload_id', $r->id)->whereIn('contract_number', array_keys($c))->selectRaw('contract_number, MAX(customer_reference) ref')->groupBy('contract_number')->get() as $x) $c[$x->contract_number]['3.4'] = 'ref ' . ($x->ref ?: '-');
    ksort($c);
    echo "\nProject $proj: " . count($c) . " contracten\n";
    foreach ($c as $k => $b) echo "$k  " . implode('  |  ', array_map(fn ($s, $v) => "$s: $v", array_keys($b), $b)) . "\n";
    exit;
}
// ?raw=nr: alle regels van dit contract uit 3.4 / 8.A / 8.7 / WOW met alle kolommen (Wim 21-12-2026: afhaalorders herkennen)
if ($raw = preg_replace('/\D/', '', (string) ($_GET['raw'] ?? ''))) {
    $w = \App\Models\SapUpload::laatste('wow');
    $r26 = \App\Models\SapUpload::laatste('transport_26');
    echo "2.6 (transport): " . ($r26 ? "upload #{$r26->id} {$r26->created_at}, " . DB::table('reservation_lines')->where('upload_id', $r26->id)->count() . ' regels, waarvan transport=ja ' . DB::table('reservation_lines')->where('upload_id', $r26->id)->where('transport', true)->count() : 'nog niet') . "\n";
    if ($r26) foreach (DB::table('reservation_lines')->where('upload_id', $r26->id)->where('contract_number', $raw)->selectRaw('transport, unconfirmed_collection, COUNT(*) n')->groupBy('transport', 'unconfirmed_collection')->get() as $x) echo "  2.6 $raw: transport=" . (int) $x->transport . " unconfirmed=" . (int) $x->unconfirmed_collection . " ({$x->n} regels)\n";
    echo "  afhaal-signaal: " . json_encode(app(\App\Services\Sap\Leveringen::class)->afhaalSignalen([$raw])) . "\n";
    foreach ([['8.7 planning_orders', 'planning_orders', 'order_number', $p], ['3.4 reservation_lines', 'reservation_lines', 'contract_number', $r], ['8.A planning_lines', 'planning_lines', 'contract_number', $pl], ['WOW hire_lines', 'hire_lines', 'contract_number', $w]] as [$titel, $tabel, $kol, $up]) {
        echo "\n== $titel ==\n";
        if (!$up) { echo "(geen upload)\n"; continue; }
        foreach (DB::table($tabel)->where('upload_id', $up->id)->where($kol, $raw)->limit(6)->get() as $rij) {
            foreach ((array) $rij as $k => $v) if ($v !== null && $v !== '' && !in_array($k, ['id', 'upload_id', 'created_at', 'updated_at'], true)) echo "  $k: " . (is_string($v) ? mb_substr($v, 0, 200) : json_encode($v)) . "\n";
            echo "  --\n";
        }
    }
    exit;
}
$rijen = app(\App\Services\Sap\PlanningOverzicht::class)->rijen([]);
$nrFilter = preg_replace('/\D/', '', (string) ($_GET['nr'] ?? ''));
$n = 0; $afwijkend = 0;
foreach ($rijen as $o) {
    $nr = $o->order_number;
    if ($nrFilter && $nr !== $nrFilter) continue;
    $d87 = $p ? DB::table('planning_orders')->where('upload_id', $p->id)->where('order_number', $nr)->value('delivery_date') : null;
    $l34 = $r ? DB::table('reservation_lines')->where('upload_id', $r->id)->where('contract_number', $nr)->selectRaw('MIN(delivery_date) dc, MIN(item_delivery_date) di, MAX(item_delivery_date) dimax, MIN(hire_start_date) hs, COUNT(*) n')->first() : null;
    $d8a = $pl ? DB::table('planning_lines')->where('upload_id', $pl->id)->where('contract_number', $nr)->selectRaw('MIN(delivery_date) d, COUNT(*) n')->first() : null;
    $toon = substr((string) $o->delivery_date, 0, 10);
    $item = $l34?->di ? substr((string) $l34->di, 0, 10) : null;
    $a8 = $d8a?->d ? substr((string) $d8a->d, 0, 10) : null;
    $verschil = ($item && $item !== $toon) || ($a8 && $a8 !== $toon) || (($_GET['laat'] ?? '') === '1' && $toon < date('Y-m-d'));
    $n++;
    if (!$nrFilter && !$verschil) continue;
    $afwijkend++;
    printf("%s %-9s toont %s | 8.7 DelDate %s | 3.4 contract %s, regels %s..%s (%d) | 8.A %s (%d) | huur %s | %s\n", $nr, $o->soort, $toon, substr((string) $d87, 0, 10) ?: '-',
        $l34?->dc ? substr((string) $l34->dc, 0, 10) : '-', $item ?: '-', $l34?->dimax ? substr((string) $l34->dimax, 0, 10) : '-', (int) ($l34->n ?? 0), $a8 ?: '-', (int) ($d8a->n ?? 0), $l34?->hs ? substr((string) $l34->hs, 0, 10) : '-', mb_substr((string) $o->customer_name, 0, 30));
}
echo "\n$n orders, $afwijkend met een andere datum in 3.4-regels of 8.A\n";
