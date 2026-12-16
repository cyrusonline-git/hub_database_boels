<?php

namespace App\Services\Sap;

use App\Models\SapUpload;
use Illuminate\Support\Facades\DB;

/**
 * Offertes uit InspHire (Smartview 3.4) voor de offerte-tool: nabellen en scoren door de binnendienst (Wim 16-12-2026).
 *  - offertes: per offertenummer (depot-prefix) de klant, data, waarde, regels en de maker (code → medewerker);
 *  - status van opgegeven nummers: 'contract' (zelfde nummer nu contract in 3.4, in 8.7 of in de WOW = gescoord),
 *    'offerte' (staat nog als offerte) of 'weg' (niet meer in de exports).
 */
class Offertes
{
    public function overzicht(string $depot = '759', array $nummers = []): array
    {
        $res = SapUpload::laatste('reserveringen');
        $plan = SapUpload::laatste('planning');
        $wow = SapUpload::laatste('wow');
        $offertes = [];
        $contracten = [];

        if ($res) {
            $rows = DB::table('reservation_lines')->where('upload_id', $res->id)->where('contract_number', 'like', $depot.'%')->get();
            foreach ($rows as $r) {
                $nr = (string) $r->contract_number;
                if (mb_strtolower((string) $r->contract_status) !== 'offerte') {
                    $contracten[$nr] = true;
                    continue;
                }
                $o = $offertes[$nr] ?? [
                    'nummer' => $nr, 'klantnummer' => (string) $r->customer_number, 'klantnaam' => (string) $r->customer_name,
                    'besteld_door' => $r->ordered_by, 'referentie' => $r->customer_reference, 'aflevernaam' => $r->delivery_name,
                    'straat' => $r->street, 'plaats' => $r->city, 'leverdatum' => null, 'huur_van' => null, 'huur_tot' => null,
                    'waarde' => 0.0, 'maker_code' => null, 'offerte_status' => $r->offerte_status, 'regels' => [],
                ];
                $d = $r->delivery_date ? substr((string) $r->delivery_date, 0, 10) : null;
                if ($d && (! $o['leverdatum'] || $d < $o['leverdatum'])) $o['leverdatum'] = $d;
                $hs = $r->hire_start_date ? substr((string) $r->hire_start_date, 0, 10) : null;
                if ($hs && (! $o['huur_van'] || $hs < $o['huur_van'])) $o['huur_van'] = $hs;
                $he = $r->hire_end_date ? substr((string) $r->hire_end_date, 0, 10) : null;
                if ($he && (! $o['huur_tot'] || $he > $o['huur_tot'])) $o['huur_tot'] = $he;
                $o['waarde'] = max($o['waarde'], (float) $r->goods_value);
                $o['maker_code'] = $o['maker_code'] ?: $r->created_by_code;
                $o['besteld_door'] = $o['besteld_door'] ?: $r->ordered_by;
                $o['regels'][] = ['artikel' => $r->item_number, 'omschrijving' => $r->item_description, 'aantal' => (float) $r->qty, 'type' => $r->type];
                $offertes[$nr] = $o;
            }
        }
        if ($plan) {
            foreach (DB::table('planning_orders')->where('upload_id', $plan->id)->where('order_number', 'like', $depot.'%')->pluck('order_number') as $nr) {
                $contracten[(string) $nr] = true;
            }
        }
        if ($wow) {
            foreach (DB::table('hire_lines')->where('upload_id', $wow->id)->where('contract_number', 'like', $depot.'%')->distinct()->pluck('contract_number') as $nr) {
                $contracten[(string) $nr] = true;
            }
        }
        // Een nummer dat (ook) als contract/order bekend is, is geen open offerte meer
        foreach (array_keys($offertes) as $nr) {
            if (isset($contracten[$nr])) unset($offertes[$nr]);
        }

        // Maker: Smartview-code → medewerker
        $codes = array_values(array_unique(array_filter(array_map(fn ($o) => strtoupper((string) $o['maker_code']), $offertes))));
        $makers = $codes ? DB::table('sap_user_codes as c')->leftJoin('employees as e', 'e.id', '=', 'c.employee_id')
            ->whereIn('c.code', $codes)->get(['c.code', 'e.name', 'e.email', 'e.function'])->keyBy('code') : collect();
        foreach ($offertes as &$o) {
            $m = $makers->get(strtoupper((string) $o['maker_code']));
            $o['maker_naam'] = $m->name ?? null;
            $o['maker_email'] = $m->email ?? null;
            $o['maker_functie'] = $m->function ?? null;
        }
        unset($o);

        $status = [];
        foreach ($nummers as $nr) {
            $nr = preg_replace('/\D/', '', (string) $nr);
            if ($nr === '') continue;
            $status[$nr] = isset($contracten[$nr]) ? 'contract' : (isset($offertes[$nr]) ? 'offerte' : 'weg');
        }

        return [
            'uploads' => ['3.4' => $res?->created_at?->toDateTimeString(), '8.7' => $plan?->created_at?->toDateTimeString(), 'wow' => $wow?->created_at?->toDateTimeString()],
            'offertes' => array_values($offertes),
            'status' => $status,
        ];
    }
}
