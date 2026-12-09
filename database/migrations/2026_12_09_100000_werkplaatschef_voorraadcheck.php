<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Werkplaatschef ziet ook de voorraadcheck (Wim 09-12-2026, Erik van Bregt 759): tegels Voorraadcheck en Stockplanner
 * toevoegen aan de startpagina van de dashboardrol werkplaatschef. Alleen toevoegen; bestaande keuzes blijven staan.
 */
return new class extends Migration
{
    public function up(): void
    {
        $appId = DB::table('applications')->where('slug', 'dashboard')->value('id');
        $rolId = $appId ? DB::table('roles')->where('application_id', $appId)->where('slug', 'werkplaatschef')->value('id') : null;
        if (! $rolId) {
            return;
        }
        $rij = DB::table('dashboard_rol_instellingen')->where('role_id', $rolId)->first();
        if (! $rij) {
            return;   // geen rij = standaard uit DashboardTegels (daar staan ze nu al in)
        }
        $tegels = json_decode((string) $rij->tegels, true) ?: [];
        foreach (['voorraad', 'planner'] as $t) {
            if (! in_array($t, $tegels, true)) {
                $tegels[] = $t;
            }
        }
        DB::table('dashboard_rol_instellingen')->where('id', $rij->id)->update(['tegels' => json_encode(array_values($tegels)), 'updated_at' => now()]);
    }

    public function down(): void {}
};
