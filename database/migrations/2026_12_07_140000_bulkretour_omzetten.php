<?php

use App\Models\CoreInstelling;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Bulkretour omzetten naar V2 in CORE (Wim 07-12-2026: "zet om"). In één keer, zodat er tussendoor niets verloren gaat:
 * 1. laatste stand uit de oude app overnemen (oude database alleen lezen);
 * 2. testfase uit → mail weer naar de binnendienst;
 * 3. tegel 'bulkretour' wijst naar https://databasehub.sorai.nl/bulkretour;
 * 4. oude site bulkretour.sorai.nl stuurt alles door (alleen een .htaccess TOEGEVOEGD; bestanden en data/ blijven staan).
 * Terugdraaien: .htaccess in bulkretour.sorai.nl/public_html verwijderen en de tegel-URL terugzetten.
 */
return new class extends Migration
{
    public function up(): void
    {
        $doel = 'https://databasehub.sorai.nl/bulkretour';

        // 1. Laatste stand overnemen (alleen als de oude database er is)
        try {
            if (\App\Services\Bulkretour\OudeAppImport::pad()) {
                $r = app(\App\Services\Bulkretour\OudeAppImport::class)->importeer();
                Log::info('Bulkretour omgezet: overgenomen', $r);
            }
        } catch (\Throwable $e) {
            Log::warning('Bulkretour omzetten: import mislukt — '.$e->getMessage());
        }

        // 2. Testfase uit
        CoreInstelling::zet('bulkretour_testfase', '0');

        // 3. Tegel naar de nieuwe versie
        DB::table('applications')->where('slug', 'bulkretour')->update(['url' => $doel, 'updated_at' => now()]);

        // 4. Oude site doorsturen (data/.htaccess blijft de database afschermen)
        try {
            $root = \App\Vraagbaak\DataBrug::domainsDir().'/bulkretour.sorai.nl/public_html';
            if (is_dir($root)) {
                if (is_file($root.'/.htaccess')) {
                    @copy($root.'/.htaccess', $root.'/.htaccess.voor-omzetten-20261207');
                }
                @file_put_contents($root.'/.htaccess', "# Bulkretour is verhuisd naar Boels CORE (07-12-2026). Alles doorsturen; bestanden en data/ blijven bewaard.\n"
                    ."# Terugdraaien: dit bestand verwijderen.\nOptions -Indexes\n<IfModule mod_rewrite.c>\n    RewriteEngine On\n    RewriteRule ^ {$doel} [R=302,L]\n</IfModule>\n");
            }
        } catch (\Throwable $e) {
            Log::warning('Bulkretour omzetten: doorsturen mislukt — '.$e->getMessage());
        }
    }

    public function down(): void
    {
        // Bewust leeg.
    }
};
