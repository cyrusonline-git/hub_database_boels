<?php
/**
 * Boels CORE — gebruiker/medewerker opzoeken (alleen-lezen, blijft staan).
 * Open: https://databasehub.sorai.nl/__user.php?q=<naam of e-mail>
 * Toont wat child-apps via /api/me krijgen: allowed_depots/areas van het ACCOUNT,
 * met terugval op de medewerkerkaart, plus rollen per app.
 */
require __DIR__ . '/__sleutel.php';
$secret = boels_controleer_sleutel();
header('Content-Type: text/plain; charset=utf-8');
$root = null;
foreach ([__DIR__ . '/../laravel_app', __DIR__ . '/..'] as $p) { if (file_exists($p . '/vendor/autoload.php')) { $root = realpath($p); break; } }
require $root . '/vendor/autoload.php';
$app = require_once $root . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$app_namen = \App\Models\Application::pluck('slug', 'id')->all();
$q = trim((string) ($_GET['q'] ?? ''));
if ($q === '') exit("Geef ?q=<naam of e-mail>\n");
$users = \App\Models\User::with(['employee', 'roles'])->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%"))->limit(10)->get();
if ($users->isEmpty()) echo "Geen gebruikersaccount gevonden voor '$q'.\n";
// Noodgeval (Wim 07-12-2026): tweestapsverificatie uitzetten als telefoon én herstelcodes kwijt zijn.
// Alleen bij precies één gevonden account én ?tweestaps_uit=1 (deze pagina vereist al de deploysleutel).
if (($_GET['tweestaps_uit'] ?? '') === '1') {
    if ($users->count() !== 1) exit("Niet uitgezet: zoek zo dat er precies één account gevonden wordt.\n");
    $users->first()->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null, 'two_factor_last_step' => null])->save();
    echo "Tweestapsverificatie van {$users->first()->email} staat UIT.\n\n";
}
foreach ($users as $u) {
    echo "ACCOUNT #{$u->id} {$u->name} <{$u->email}> status={$u->status} super_admin=" . ($u->is_super_admin ? 'ja' : 'nee') . " tweestaps=" . ($u->heeftTweeStaps() ? 'aan' : 'uit') . "\n";
    echo "  account allowed_depots: " . json_encode($u->allowed_depots) . "\n";
    echo "  account allowed_areas:  " . json_encode($u->allowed_areas) . "\n";
    echo "  medewerkerkaart:        " . ($u->employee ? "#{$u->employee->id} depot='{$u->employee->depot}' area='{$u->employee->area}'" : 'geen') . "\n";
    $depots = $u->allowed_depots ?: ($u->employee?->depot ? [$u->employee->depot] : []);
    $areas = $u->allowed_areas ?: ($u->employee?->area ? [$u->employee->area] : []);
    echo "  → /api/me geeft:        depots=" . json_encode($depots) . " areas=" . json_encode($areas) . "\n";
    echo "  rollen: " . $u->roles->map(fn ($r) => $r->slug . ($r->application_id ? " (app " . ($app_namen[$r->application_id] ?? $r->application_id) . ")" : ''))->implode(', ') . "\n\n";
}
$emps = \App\Models\Employee::where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%"))->limit(10)->get();
foreach ($emps as $e) echo "MEDEWERKERKAART #{$e->id} {$e->name} <{$e->email}> depot='{$e->depot}' area='{$e->area}'\n";
