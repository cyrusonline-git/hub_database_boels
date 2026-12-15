<?php

namespace App\Services\Sap;

use App\Models\SapUpload;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aankomende leveringen uit de Smartview-uploads, voor de transportplanner (Wim 15-12-2026, eerst als proef).
 * Eén levering = contract + leverdatum. Bronnen (laatste upload):
 *  - 3.4 (reservation_lines): contractregels met leverdatum, artikelen, afleveradres (deels);
 *  - 8.A (planning_lines): levertijd, plaats van levering, projectnummer;
 *  - WOW (hire_lines): afleveradres van hetzelfde contract (lopende contracten / bijhuur).
 * Offertes tellen niet mee. "Afhaal" / "wordt afgehaald" wordt gemarkeerd (klant haalt zelf).
 */
class Leveringen
{
    public function lijst(?string $vanaf = null, int $dagen = 14): array
    {
        $van = Carbon::parse($vanaf ?: now()->toDateString())->toDateString();
        $tot = Carbon::parse($van)->addDays(max(1, min($dagen, 90)))->toDateString();
        $res = SapUpload::laatste('reserveringen');
        $plan = SapUpload::laatste('planning_regels');
        $wow = SapUpload::laatste('wow');

        $lev = [];
        $sleutel = fn ($c, $d) => $c.'|'.$d;
        if ($res) {
            $rows = DB::table('reservation_lines')->where('upload_id', $res->id)->whereBetween('delivery_date', [$van, $tot])
                ->where(fn ($q) => $q->whereNull('contract_status')->orWhereNotIn('contract_status', ['Offerte']))
                ->where(fn ($q) => $q->whereNull('offerte_status')->orWhere('offerte_status', '<>', 'Offerte')->orWhere('contract_status', 'Ingegeven'))
                ->get();
            foreach ($rows as $r) {
                $k = $sleutel($r->contract_number, substr((string) $r->delivery_date, 0, 10));
                $l = $lev[$k] ??= $this->nieuw($r->contract_number, substr((string) $r->delivery_date, 0, 10), $r->customer_number, $r->customer_name);
                $l['bron'][] = '3.4';
                $l['naam'] = $l['naam'] ?: $r->delivery_name;
                $l['straat'] = $l['straat'] ?: $r->street;
                $l['plaats'] = $l['plaats'] ?: $r->city;
                $l['besteld_door'] = $l['besteld_door'] ?: $r->ordered_by;
                $l['referentie'] = $l['referentie'] ?: $r->customer_reference;
                $l['artikelen'][] = ['nummer' => $r->item_number, 'omschrijving' => $r->item_description, 'aantal' => (float) $r->qty];
                $lev[$k] = $l;
            }
        }
        if ($plan) {
            $rows = DB::table('planning_lines')->where('upload_id', $plan->id)->whereBetween('delivery_date', [$van, $tot])->get();
            foreach ($rows as $r) {
                $k = $sleutel($r->contract_number, substr((string) $r->delivery_date, 0, 10));
                $nieuw = ! isset($lev[$k]);
                $l = $lev[$k] ??= $this->nieuw($r->contract_number, substr((string) $r->delivery_date, 0, 10), $r->customer_number, $r->customer_name);
                $l['bron'][] = '8.A';
                $l['tijd'] = $l['tijd'] ?: ($r->delivery_time ? substr((string) $r->delivery_time, 0, 5) : null);
                $l['plaats_levering'] = $l['plaats_levering'] ?: $r->place_of_delivery;
                $l['project'] = $l['project'] ?: $r->project_number;
                $l['referentie'] = $l['referentie'] ?: $r->their_ref;
                if ($r->memo) $l['memo'][] = $r->memo;
                if ($nieuw || ! in_array('3.4', $l['bron'], true)) {
                    $l['artikelen'][] = ['nummer' => $r->item_number, 'omschrijving' => $r->item_description, 'aantal' => (float) $r->qty];
                }
                $lev[$k] = $l;
            }
        }
        // Afleveradres uit de WOW voor hetzelfde contract
        if ($wow && $lev) {
            $contracten = array_values(array_unique(array_column($lev, 'contract')));
            $adr = DB::table('hire_lines')->where('upload_id', $wow->id)->whereIn('contract_number', $contracten)
                ->whereNotNull('delivery_address')->select('contract_number', 'delivery_name', 'delivery_address', 'delivery_postal_code', 'project_number')
                ->get()->groupBy('contract_number');
            foreach ($lev as $k => $l) {
                $w = $adr->get($l['contract'])?->first();
                if (! $w) continue;
                $delen = array_values(array_filter(array_map('trim', explode(',', (string) $w->delivery_address)), fn ($d) => $d !== '' && ! preg_match('/^(nederland|netherlands|nl)$/i', $d)));
                $lev[$k]['wow_naam'] = $w->delivery_name;
                $lev[$k]['wow_straat'] = $delen[0] ?? null;
                $lev[$k]['wow_plaats'] = count($delen) > 1 ? end($delen) : null;
                $lev[$k]['wow_postcode'] = $w->delivery_postal_code;
                $lev[$k]['project'] = $l['project'] ?: $w->project_number;
            }
        }
        // Projectomschrijving uit de WOW (via het projectnummer; ook voor contracten die nog niet in huur staan)
        if ($wow && $lev) {
            $projecten = array_values(array_unique(array_filter(array_column($lev, 'project'))));
            $oms = $projecten ? DB::table('hire_lines')->where('upload_id', $wow->id)->whereIn('project_number', $projecten)
                ->whereNotNull('project_description')->where('project_description', '<>', '')
                ->select('project_number', 'project_description')->get()->groupBy('project_number')->map(fn ($g) => $g->first()->project_description) : collect();
            foreach ($lev as $k => $l) {
                $lev[$k]['project_omschrijving'] = $l['project'] ? ($oms[$l['project']] ?? null) : null;
            }
        }
        foreach ($lev as &$l) {
            $tekst = mb_strtolower(implode(' ', array_filter([$l['naam'], $l['straat'], $l['wow_naam'] ?? null, $l['wow_straat'] ?? null, $l['plaats_levering']])));
            $l['afhaal'] = str_contains($tekst, 'afhaal') || str_contains($tekst, 'afgehaald');
            $l['depot'] = substr(preg_replace('/\D/', '', (string) $l['contract']), 0, 3);
            $l['bron'] = array_values(array_unique($l['bron']));
            $l['memo'] = array_values(array_unique($l['memo']));
        }
        unset($l);
        usort($lev, fn ($a, $b) => [$a['datum'], $a['tijd'] ?? '99', $a['contract']] <=> [$b['datum'], $b['tijd'] ?? '99', $b['contract']]);

        return ['van' => $van, 'tot' => $tot, 'uploads' => ['3.4' => $res?->created_at?->toDateTimeString(), '8.A' => $plan?->created_at?->toDateTimeString(), 'wow' => $wow?->created_at?->toDateTimeString()],
            'leveringen' => array_values($lev)];
    }

    private function nieuw($contract, $datum, $klantnr, $klantnaam): array
    {
        return ['contract' => (string) $contract, 'datum' => $datum, 'tijd' => null, 'klantnummer' => (string) $klantnr, 'klantnaam' => (string) $klantnaam,
            'naam' => null, 'straat' => null, 'plaats' => null, 'plaats_levering' => null, 'project' => null, 'referentie' => null, 'besteld_door' => null,
            'memo' => [], 'artikelen' => [], 'bron' => []];
    }
}
