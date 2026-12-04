<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard-rol werkplaatschef (Wim 04-12-2026): wijst op het werkplaatsbord toe welke monteur (rol werkplaats)
 * welke subgroep nakijkt. Additief en idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $appId = DB::table('applications')->where('slug', 'dashboard')->value('id');
        if (! $appId) {
            return;
        }
        $bestaat = DB::table('roles')->where('application_id', $appId)->where('slug', 'werkplaatschef')->whereNull('deleted_at')->exists();
        if (! $bestaat) {
            DB::table('roles')->insert([
                'name' => 'Werkplaatschef', 'slug' => 'werkplaatschef',
                'description' => 'Werkplaatsbord: wijst toe welke monteur welke subgroep nakijkt; ziet alles van de werkplaats',
                'is_system' => false, 'application_id' => $appId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Bewust leeg: rollen blijven staan.
    }
};
