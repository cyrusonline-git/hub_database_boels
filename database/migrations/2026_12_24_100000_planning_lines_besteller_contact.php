<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Besteller-contact uit de 8.A (Wim 24-12-2026): CRMDELEMAIL, CRMDELMOBNO, CRMDELTELNO.
 * Alleen kolommen toevoegen; bestaande gegevens blijven ongemoeid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planning_lines', function (Blueprint $t) {
            if (! Schema::hasColumn('planning_lines', 'besteller_email')) $t->string('besteller_email')->nullable();
            if (! Schema::hasColumn('planning_lines', 'besteller_mobiel')) $t->string('besteller_mobiel', 64)->nullable();
            if (! Schema::hasColumn('planning_lines', 'besteller_telefoon')) $t->string('besteller_telefoon', 64)->nullable();
        });
    }

    public function down(): void
    {
        // Niets verwijderen (live gegevens)
    }
};
