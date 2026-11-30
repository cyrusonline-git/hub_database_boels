<?php

use App\Models\BuyoutPrice;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Herstel afkoopprijzen (Wim 30-11-2026): "23.376" (= 23,376 uit Excel) werd gelezen als 23.376,00.
 * Berekent de prijs opnieuw uit de bewaarde originele waarde (price_raw) met de verbeterde omzetting en past
 * alleen regels aan waarvan de prijs verschilt. Niets wordt verwijderd; idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('buyout_prices') || ! Schema::hasColumn('buyout_prices', 'price_raw')) {
            return;
        }
        $aangepast = 0;
        DB::table('buyout_prices')->whereNotNull('price_raw')->whereNotNull('price')->orderBy('id')
            ->chunkById(500, function ($rijen) use (&$aangepast) {
                foreach ($rijen as $r) {
                    $nieuw = BuyoutPrice::bedragUitTekst($r->price_raw);
                    if ($nieuw === null) {
                        continue;
                    }
                    $nieuw = round($nieuw, 2);
                    if (abs((float) $r->price - $nieuw) >= 0.005) {
                        DB::table('buyout_prices')->where('id', $r->id)->update(['price' => $nieuw]);
                        $aangepast++;
                    }
                }
            });
        Log::info("Afkoopprijzen hersteld (decimalen): $aangepast regel(s) aangepast.");
    }

    public function down(): void
    {
        // Bewust leeg: de oude (foute) bedragen komen niet terug.
    }
};
