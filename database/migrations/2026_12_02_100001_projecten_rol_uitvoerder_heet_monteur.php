<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Projecten-app: de rol "Uitvoerder" heet voortaan "Monteur" (Wim 02-12-2026). Alleen naam en omschrijving; de slug
 * 'uitvoerder' blijft, zodat bestaande toekenningen aan medewerkers ongewijzigd blijven werken.
 */
return new class extends Migration
{
    public function up(): void
    {
        $app = DB::table('applications')->where('slug', 'projecten')->value('id');
        if (! $app) {
            return;
        }
        DB::table('roles')->where('application_id', $app)->where('slug', 'uitvoerder')->update([
            'name' => 'Monteur',
            'description' => 'Werkt op het project (Boels-medewerker); vult zijn eigen uren in.',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $app = DB::table('applications')->where('slug', 'projecten')->value('id');
        if ($app) {
            DB::table('roles')->where('application_id', $app)->where('slug', 'uitvoerder')->update(['name' => 'Uitvoerder', 'updated_at' => now()]);
        }
    }
};
