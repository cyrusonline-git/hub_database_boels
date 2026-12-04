<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Vloottrend (Wim 04-12-2026): per dag per subgroep de vlootstand (aantallen per status) uit de laatste
 * "Items With Every Status"-upload van die dag. De gewone vloot-snapshots worden na 6 uploads opgeruimd;
 * deze dagstanden blijven bewaard, zodat bezetting per subgroep over weken/maanden te volgen is.
 * Terugvullen uit de vloot-uploads die nog regels hebben.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vloot_dagstanden')) {
            Schema::create('vloot_dagstanden', function (Blueprint $t) {
                $t->id();
                $t->date('datum');
                $t->string('group_code', 20);
                $t->string('omschrijving')->nullable();
                foreach (['verhuurd', 'beschikbaar', 'onderhoud', 'reparatie', 'onderweg', 'overig', 'totaal'] as $k) {
                    $t->unsignedInteger($k)->default(0);
                }
                $t->unsignedBigInteger('upload_id')->nullable();
                $t->timestamps();
                $t->unique(['datum', 'group_code']);
                $t->index('group_code');
            });
        }

        // Terugvullen: per dag de laatste vloot-upload die nog regels heeft
        $uploads = DB::table('sap_uploads')->where('soort', 'vloot')->orderBy('id')->get(['id', 'created_at']);
        $perDag = [];
        foreach ($uploads as $u) {
            if (DB::table('fleet_items')->where('upload_id', $u->id)->exists()) {
                $perDag[substr((string) $u->created_at, 0, 10)] = $u->id;
            }
        }
        foreach ($perDag as $datum => $uploadId) {
            \App\Services\Sap\VlootData::bewaarDagstand($uploadId, $datum);
        }
    }

    public function down(): void
    {
        // Bewust leeg: historie niet weggooien.
    }
};
