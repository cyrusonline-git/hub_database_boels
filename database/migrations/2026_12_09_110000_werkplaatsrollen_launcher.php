<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Launcher-vinkje voor de dashboardrollen werkplaatschef en werkplaats (Wim 09-12-2026): zonder koppeling in
 * application_role zag iemand met alleen die rol de Dashboard-app (en dus geen dashboardtegels) niet op de startpagina.
 * Aanleiding: Erik van Bregt (werkplaatschef 759) zag alleen Schade en Servicedesk. Alleen toevoegen.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('application_role')) {
            return;
        }
        $appId = DB::table('applications')->where('slug', 'dashboard')->value('id');
        if (! $appId) {
            return;
        }
        foreach (['werkplaatschef', 'werkplaats'] as $slug) {
            $rolId = DB::table('roles')->where('application_id', $appId)->where('slug', $slug)->whereNull('deleted_at')->value('id');
            if ($rolId && ! DB::table('application_role')->where('application_id', $appId)->where('role_id', $rolId)->exists()) {
                DB::table('application_role')->insert(['application_id' => $appId, 'role_id' => $rolId, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void {}
};
