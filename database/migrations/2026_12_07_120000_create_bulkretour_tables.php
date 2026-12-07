<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bulkretour V2 IN CORE (Wim 07-12-2026): dezelfde tabellen als de oude app (bulkretour.sorai.nl), met prefix,
 * zodat de import 1-op-1 met behoud van ID's kan. Plus de startlijst, de nieuwe rol 'beheerder' en het afschermen
 * van de data/-map van de oude app (die database was via de browser te downloaden). Alles additief.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bulkretour_artikelen')) {
            Schema::create('bulkretour_artikelen', function (Blueprint $t) {
                $t->id();
                $t->string('naam');
                $t->string('subgroep')->nullable();
                $t->string('categorie', 30)->default('Projecten');
                $t->boolean('actief')->default(true);
                $t->string('toegevoegd_door')->nullable();
                $t->timestamp('created_at')->nullable();
            });
        }
        if (! Schema::hasTable('bulkretour_meldingen')) {
            Schema::create('bulkretour_meldingen', function (Blueprint $t) {
                $t->id();
                $t->string('melder_naam');
                $t->string('melder_email')->nullable()->index();
                $t->string('project')->nullable();
                $t->text('opmerking')->nullable();
                $t->boolean('mail_verstuurd')->default(false);
                $t->string('mail_naar')->nullable();
                $t->text('mail_fout')->nullable();
                $t->timestamp('created_at')->nullable()->index();
            });
        }
        if (! Schema::hasTable('bulkretour_melding_regels')) {
            Schema::create('bulkretour_melding_regels', function (Blueprint $t) {
                $t->id();
                $t->foreignId('melding_id')->constrained('bulkretour_meldingen')->cascadeOnDelete();
                $t->string('artikel_naam');
                $t->string('subgroep')->nullable();
                $t->unsignedInteger('aantal');
                $t->boolean('is_overig')->default(false);
            });
        }

        // Startlijst (papieren bulklijsten), alleen als de lijst leeg is
        if (! DB::table('bulkretour_artikelen')->exists()) {
            $nu = now();
            $rijen = [];
            foreach (\App\Services\Bulkretour\Startlijst::PROJECTEN as [$naam, $sub]) {
                $rijen[] = ['naam' => $naam, 'subgroep' => $sub, 'categorie' => 'Projecten', 'actief' => true, 'toegevoegd_door' => 'startlijst', 'created_at' => $nu];
            }
            foreach (\App\Services\Bulkretour\Startlijst::meszekeringen() as [$naam, $sub]) {
                $rijen[] = ['naam' => $naam, 'subgroep' => $sub, 'categorie' => 'Meszekeringen', 'actief' => true, 'toegevoegd_door' => 'startlijst', 'created_at' => $nu];
            }
            DB::table('bulkretour_artikelen')->insert($rijen);
        }

        // Nieuwe rol 'beheerder' bij de app Bulkretour (met launcher-vinkje, net als 'melder')
        $appId = DB::table('applications')->where('slug', 'bulkretour')->value('id');
        if ($appId && ! DB::table('roles')->where('application_id', $appId)->where('slug', 'beheerder')->exists()) {
            $rolId = DB::table('roles')->insertGetId(['name' => 'Bulkretour beheerder', 'slug' => 'beheerder', 'is_system' => false, 'application_id' => $appId,
                'description' => 'Artikellijst, mailinstellingen en import van Bulkretour beheren', 'created_at' => now(), 'updated_at' => now()]);
            if (Schema::hasTable('application_role')) {
                DB::table('application_role')->insert(['application_id' => $appId, 'role_id' => $rolId, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        // Oude app: data/ (SQLite met namen en e-mailadressen) afschermen tegen downloaden via de browser.
        // Alleen een .htaccess TOEVOEGEN; de database zelf wordt niet aangeraakt.
        try {
            $data = \App\Vraagbaak\DataBrug::domainsDir().'/bulkretour.sorai.nl/public_html/data';
            if (is_dir($data) && ! is_file($data.'/.htaccess')) {
                @file_put_contents($data.'/.htaccess', "# Afgeschermd door Boels CORE (07-12-2026): de database is nooit via de browser op te vragen.\nRequire all denied\n");
            }
        } catch (\Throwable $e) {
            // geen probleem: dan handmatig uploaden
        }
    }

    public function down(): void
    {
        // Bewust leeg: niets verwijderen.
    }
};
