<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tweestapsverificatie (TOTP, bv. Wachtwoorden-app op iPhone) — Wim 07-12-2026. Additief; standaard uit voor iedereen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'two_factor_secret')) {
                $t->text('two_factor_secret')->nullable();            // versleuteld (APP_KEY)
                $t->text('two_factor_recovery_codes')->nullable();    // versleuteld, gehasht per code
                $t->timestamp('two_factor_confirmed_at')->nullable();
                $t->unsignedBigInteger('two_factor_last_step')->nullable();   // laatst gebruikte code (geen hergebruik)
            }
        });
    }

    public function down(): void
    {
        // Bewust leeg.
    }
};
