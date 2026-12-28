<?php

namespace App\Services\Sap;

use App\Models\FleetItem;
use App\Models\GoodsInLine;
use App\Models\HireLine;
use App\Models\InvoiceRunLine;
use App\Models\PlanningLine;
use App\Models\PlanningOrder;
use App\Models\ReservationLine;
use App\Models\SapUpload;
use Illuminate\Support\Facades\DB;

/**
 * Orkestratie: bestand lezen → soort herkennen → importer → sap_uploads-rij →
 * oude snapshots opruimen. Geeft een array terug voor de melding in het scherm.
 */
class SapImportService
{
    private const IMPORTERS = [
        'wow' => WowImporter::class,
        'factuurrun' => FactuurrunImporter::class,
        'planning' => PlanningImporter::class,
        'reserveringen' => ReserveringenImporter::class,
        'transport_26' => ReserveringenImporter::class,
        'planning_regels' => PlanningRegelsImporter::class,
        'contract_items' => ContractItemsImporter::class,
        'vloot' => VlootImporter::class,
        'goederen_in' => GoederenInImporter::class,
    ];

    private const REGELS = [
        'wow' => HireLine::class,
        'factuurrun' => InvoiceRunLine::class,
        'planning' => PlanningOrder::class,
        'reserveringen' => ReservationLine::class,
        'reserveringen_26' => ReservationLine::class,
        'planning_regels' => PlanningLine::class,
        'contract_items' => ReservationLine::class,
        'vloot' => FleetItem::class,
        'goederen_in' => GoodsInLine::class,
    ];

    /**
     * @param  string  $pad  absoluut pad naar het bestand
     * @param  string|null  $verwacht  soort-sleutel waarop de gebruiker het bestand neerzette (optioneel)
     * @return array{ok: bool, soort?: string, upload?: SapUpload, melding: string, meldingen?: array}
     */
    public function importeer(string $pad, string $bestandsnaam, ?int $userId = null, ?string $verwacht = null): array
    {
        $hash = hash_file('sha256', $pad);
        $rijen = SapBestand::rijen($pad);
        $herkend = Herkenning::herken($rijen);
        if (! $herkend['soort']) {
            return ['ok' => false, 'melding' => $herkend['reden'] ?? 'Bestand niet herkend.'];
        }
        $soort = $herkend['soort'];
        $label = config("sap.soorten.$soort.label", $soort);
        $opslag = config("sap.soorten.$soort.opslaan_als", $soort);   // bv. 3.4 → snapshotreeks 'reserveringen'
        if ($verwacht && $verwacht !== $soort && config("sap.soorten.$soort.alias_van") !== $verwacht && $opslag !== $verwacht) {
            return ['ok' => false, 'melding' => "Dit bestand is herkend als \"$label\", maar je zette het bij \"".config("sap.soorten.$verwacht.label", $verwacht).'". Upload het op de juiste kaart.'];
        }
        $dubbel = SapUpload::where('soort', $opslag)->where('hash', $hash)->orderByDesc('id')->first();
        // Uitzondering: een 8.7-snapshot van vóór de PickUpInfo-kolom mag met hetzelfde bestand opnieuw ingeladen worden
        if ($dubbel && $opslag === 'planning' && empty($dubbel->samenvatting['pickinfo_bekend'])) {
            $dubbel = null;
        }
        // Idem: een 2.6 van vóór het kolomprofiel (Wim 28-12-2026) mag opnieuw
        if ($dubbel && $opslag === 'reserveringen_26' && empty($dubbel->samenvatting['profiel'])) {
            $dubbel = null;
        }
        // Idem: een 8.A van vóór het besteller-contact (Wim 24-12-2026) mag opnieuw
        if ($dubbel && $opslag === 'planning_regels' && empty($dubbel->samenvatting['besteller_bekend'])) {
            $dubbel = null;
        }
        if ($dubbel) {
            return ['ok' => false, 'soort' => $soort, 'melding' => "Dit exacte bestand is al verwerkt op {$dubbel->created_at->format('d-m-Y H:i')} (upload #{$dubbel->id}). Niets gewijzigd."];
        }

        $importer = app(self::IMPORTERS[$soort]);
        $upload = null;
        $res = DB::transaction(function () use ($importer, $rijen, $herkend, $opslag, $bestandsnaam, $userId, $hash, &$upload) {
            $upload = SapUpload::create(['soort' => $opslag, 'bestandsnaam' => $bestandsnaam, 'user_id' => $userId, 'hash' => $hash]);
            /** @var ImportResultaat $res */
            $res = $importer->importeer($rijen, $upload->id, $herkend['koprij'], $herkend['kolommen']);
            $upload->update([
                'rapportdatum' => $res->rapportdatum,
                'regels' => $res->regels,
                'overgeslagen' => $res->overgeslagen,
                'contracten' => $res->contracten,
                'samenvatting' => $res->samenvatting,
            ]);

            return $res;
        });
        $this->ruimOp($opslag);
        \Illuminate\Support\Facades\Cache::forget('sap:stand'); // alle afgeleide caches direct verversen
        if ($opslag === 'wow') {
            // Seintje aan apps die op een nieuwe WOW reageren (inhuur-app: afstemming). Zij halen de data zelf op.
            foreach (array_filter(array_map('trim', explode(',', (string) config('sap.wow_webhooks')))) as $url) {
                try {
                    \Illuminate\Support\Facades\Http::timeout(4)->post($url, ['upload_id' => $upload->id]);
                } catch (\Throwable) {
                }
            }
        }
        // Seintje aan de transportplanner na 3.4 / 8.A / 8.7 / WOW (Wim 15-12-2026): de planner haalt de leveringen zelf op.
        if (in_array($opslag, ['reserveringen', 'reserveringen_26', 'planning_regels', 'planning', 'wow'], true)) {
            foreach (array_filter(array_map('trim', explode(',', (string) config('sap.planner_webhooks').','.(string) config('sap.offerte_webhooks')))) as $url) {
                try {
                    \Illuminate\Support\Facades\Http::timeout(4)->post($url, ['soort' => $opslag]);
                } catch (\Throwable) {
                }
            }
        }
        if (class_exists(\App\Models\AuditLog::class)) {
            try {
                \App\Models\AuditLog::create(['user_id' => $userId, 'event' => 'sap_upload', 'auditable_type' => SapUpload::class, 'auditable_id' => $upload->id, 'new_values' => ['soort' => $soort, 'bestand' => $bestandsnaam, 'regels' => $res->regels]]);
            } catch (\Throwable) {
            }
        }

        return [
            'ok' => true,
            'soort' => $soort,
            'upload' => $upload->fresh(),
            'melding' => $soort === 'vloot'
                ? "$label verwerkt: ".number_format($res->regels, 0, ',', '.')." machines in {$res->contracten} depots, bezetting {$res->samenvatting['bezetting_pct']}."
                : "$label verwerkt: {$res->regels} regels, {$res->contracten} contracten/orders, {$res->overgeslagen} overgeslagen (groepregels, lege regels of ander depot).",
            'meldingen' => $res->meldingen,
        ];
    }

    /** Regels van oude snapshots verwijderen; de upload-rij met samenvatting blijft. */
    public function ruimOp(string $soort): void
    {
        $bewaar = max(1, (int) config("sap.soorten.$soort.bewaar_snapshots", config('sap.bewaar_snapshots', 30)));
        $houden = SapUpload::where('soort', $soort)->orderByDesc('id')->limit($bewaar)->pluck('id');
        $oud = SapUpload::where('soort', $soort)->where('regels_opgeruimd', false)->whereNotIn('id', $houden)->pluck('id');
        if ($oud->isEmpty()) {
            return;
        }
        (self::REGELS[$soort] ?? ReservationLine::class)::withoutGlobalScopes()->whereIn('upload_id', $oud)->delete();   // alle depots
        SapUpload::whereIn('id', $oud)->update(['regels_opgeruimd' => true]);
    }
}
