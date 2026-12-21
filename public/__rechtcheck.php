<?php
/** Alleen-lezen (Wim 21-12-2026): welke CORE-rollen hebben recht X (?key=smartview.upload), en alle platformrollen. Header X-Deploy-Key. */
require __DIR__ . '/__sleutel.php';
boels_controleer_sleutel();
header('Content-Type: text/plain; charset=utf-8');
$root = null;
foreach ([__DIR__ . '/../laravel_app', __DIR__ . '/..'] as $p) { if (file_exists($p . '/vendor/autoload.php')) { $root = realpath($p); break; } }
require $root . '/vendor/autoload.php';
$app = require_once $root . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$key = preg_replace('/[^a-z0-9._-]/', '', (string) ($_GET['key'] ?? 'smartview.upload'));
$pid = DB::table('permissions')->whereNull('application_id')->where('key', $key)->value('id');
echo "recht $key: " . ($pid ? "id $pid" : 'bestaat niet') . "\n";
foreach (DB::table('roles')->whereNull('application_id')->whereNull('deleted_at')->orderBy('name')->get() as $r) {
    $heeft = $pid && DB::table('role_permissions')->where('role_id', $r->id)->where('permission_id', $pid)->exists();
    $n = DB::table('user_roles')->where('role_id', $r->id)->count();
    printf("%-30s %-25s %3d gebruikers  %s\n", $r->name, $r->slug, $n, $heeft ? 'HEEFT RECHT' : '');
}
echo "\nAfdelingen / functies met 'binnen':\n";
foreach (DB::table('employees as e')->leftJoin('departments as d', 'd.id', '=', 'e.department_id')->where('e.active', 1)
    ->selectRaw("COALESCE(d.name, '-') afd, COALESCE(e.function, '-') fn, COUNT(*) n, SUM(EXISTS(SELECT 1 FROM users u WHERE u.employee_id = e.id)) met_login")
    ->groupBy('afd', 'fn')->orderByDesc('n')->get() as $r) {
    if (stripos($r->afd . ' ' . $r->fn, 'binnen') !== false) printf("  %-30s %-35s %3d medewerkers, %d met login\n", $r->afd, $r->fn, $r->n, $r->met_login);
}
echo "\nAlle afdelingen: " . implode(', ', DB::table('departments')->pluck('name')->all()) . "\n";
echo "\nMag Smartviews uploaden (beheer of toegang Dashboard-app):\n";
$n = 0;
foreach (\App\Models\User::where('status', '!=', \App\Models\User::STATUS_DISABLED)->orderBy('name')->get() as $u) {
    if (\App\Http\Middleware\SmartviewUpload::mag($u)) { $n++; echo '  ' . $u->name . "\n"; }
}
echo "totaal $n\n";

