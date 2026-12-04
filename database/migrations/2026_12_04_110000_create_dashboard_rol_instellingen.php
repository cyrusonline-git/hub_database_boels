<?php

use App\Support\DashboardTegels;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Startpagina per dashboardrol (Wim 04-12-2026). Additief; vult de standaard zodat de huidige startpagina gelijk blijft. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dashboard_rol_instellingen')) {
            Schema::create('dashboard_rol_instellingen', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('role_id')->unique();
                $t->string('indeling', 20)->default('dashboard');
                $t->json('tegels')->nullable();
                $t->timestamps();
            });
        }
        $appId = DB::table('applications')->where('slug', 'dashboard')->value('id');
        if (! $appId) {
            return;
        }
        foreach (DB::table('roles')->where('application_id', $appId)->whereNull('deleted_at')->get(['id', 'slug']) as $r) {
            if (DB::table('dashboard_rol_instellingen')->where('role_id', $r->id)->exists()) {
                continue;
            }
            $std = DashboardTegels::standaard(str_replace('-', '_', $r->slug));
            DB::table('dashboard_rol_instellingen')->insert(['role_id' => $r->id, 'indeling' => $std['indeling'],
                'tegels' => json_encode($std['tegels']), 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Bewust leeg: instellingen blijven staan.
    }
};
