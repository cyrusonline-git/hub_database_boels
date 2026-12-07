<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Nova spreekt voortaan met het zuinige Flash-model (½ credit per teken) — Wim 07-12-2026. Alleen de modelinstelling. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('core_instellingen')) {
            return;
        }
        DB::table('core_instellingen')->updateOrInsert(['sleutel' => 'elevenlabs_model'], ['waarde' => 'eleven_flash_v2_5', 'updated_at' => now()]);
        Cache::forget('core_instellingen');
    }

    public function down(): void
    {
        // Bewust leeg.
    }
};
