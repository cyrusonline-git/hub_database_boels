<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Algemene CORE-instellingen (sleutel/waarde), o.a. de stemassistent (Wim 06-12-2026). Additief. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('core_instellingen')) {
            Schema::create('core_instellingen', function (Blueprint $t) {
                $t->id();
                $t->string('sleutel', 100)->unique();
                $t->text('waarde')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Bewust leeg.
    }
};
