<?php

namespace App\Http\Controllers;

use App\Models\CoreInstelling;
use App\Services\Stem\ElevenLabs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Stemassistent Nova (Wim 06-12-2026), fase 1: voorlopig alleen voor beheerders.
 * - POST /stem/spreek   tekst → mp3 (ElevenLabs, gecachet)
 * - GET  /stem/feiten   korte cijfers voor gesproken antwoorden (orders vandaag, ophalen, werkplaats)
 * - admin: sleutel + Voice-ID instellen en testen
 */
class StemController extends Controller
{
    public static function magNova($user): bool
    {
        return $user && ($user->is_super_admin || $user->hasRole(['super-admin', 'administrator']));
    }

    public function spreek(Request $request, ElevenLabs $el)
    {
        abort_unless(self::magNova($request->user()), 403);
        $tekst = (string) $request->validate(['tekst' => 'required|string|max:400'])['tekst'];
        try {
            $pad = $el->spreek($tekst);
        } catch (\RuntimeException $e) {
            return response()->json(['fout' => $e->getMessage()], 422);
        }

        return response()->file(Storage::disk('local')->path($pad), ['Content-Type' => 'audio/mpeg', 'Cache-Control' => 'private, max-age=86400']);
    }

    public function feiten(Request $request)
    {
        $user = $request->user();
        abort_unless(self::magNova($user), 403);

        return Cache::remember('nova_feiten:v2:'.$user->id, 300, function () use ($user) {
            $uit = [];
            try {
                $o = app(\App\Services\Sap\Overzicht::class)->voor($user, ['admin'], true);
                $uit['vandaag'] = (int) ($o['vandaag']['aantal'] ?? 0);
                $uit['vandaag_volledig'] = (int) ($o['vandaag']['volledig'] ?? 0);
                $uit['morgen'] = (int) ($o['vandaag']['morgen'] ?? 0);
                $uit['geleverd'] = (int) ($o['vandaag']['geleverd'] ?? 0);
                $uit['ophalen'] = (int) ($o['ophalen']['aantal'] ?? 0);
                $uit['ophalen_te_laat'] = (int) ($o['ophalen']['te_laat'] ?? 0);
                $uit['factuurrun'] = (int) ($o['factuurrun']['contracten'] ?? 0);
                $uit['factuurrun_zonder_reden'] = (int) ($o['factuurrun']['zonder_reden'] ?? 0);
            } catch (\Throwable $e) {
                report($e);
            }
            try {
                if ($wow = \App\Models\SapUpload::laatste('wow')) {
                    $q = \App\Models\HireLine::where('upload_id', $wow->id);
                    $uit['in_huur_contracten'] = (int) (clone $q)->distinct()->count('contract_number');
                    $uit['in_huur_klanten'] = (int) (clone $q)->distinct()->count('customer_name');
                }
            } catch (\Throwable $e) {
                report($e);
            }
            try {
                $w = app(\App\Services\Sap\VoorraadCheck::class)->werkplaats(config('sap.depot') ?: '759', 7, true, false);
                $uit['werkplaats_7d'] = (int) collect($w['subgroepen'] ?? [])->sum('na_te_kijken');
                $uit['werkplaats_contracten'] = collect($w['contracten'] ?? [])->filter(fn ($c) => collect($c['regels'])->sum(fn ($r) => $r['uit_onderhoud'] + $r['uit_reparatie']) > 0)->count();
            } catch (\Throwable $e) {
                report($e);
            }

            return $uit;
        });
    }

    public function beheer(ElevenLabs $el)
    {
        abort_unless(self::magNova(request()->user()), 403);

        return view('admin.stem.index', [
            'heeftSleutel' => (bool) CoreInstelling::geheim('elevenlabs_sleutel'),
            'stem' => CoreInstelling::waarde('elevenlabs_stem'),
            'naam' => CoreInstelling::waarde('nova_naam', 'Nova'),
            'tegoed' => $el->tegoed(),
        ]);
    }

    public function opslaan(Request $request)
    {
        abort_unless(self::magNova($request->user()), 403);
        $d = $request->validate(['sleutel' => 'nullable|string|max:200', 'stem' => 'nullable|string|max:60', 'naam' => 'nullable|string|max:30', 'sleutel_wissen' => 'nullable|boolean']);
        if (! empty($d['sleutel_wissen'])) {
            CoreInstelling::zetGeheim('elevenlabs_sleutel', null);
        } elseif (! empty($d['sleutel'])) {
            CoreInstelling::zetGeheim('elevenlabs_sleutel', trim($d['sleutel']));
        }
        CoreInstelling::zet('elevenlabs_stem', trim((string) ($d['stem'] ?? '')) ?: null);
        CoreInstelling::zet('nova_naam', trim((string) ($d['naam'] ?? '')) ?: 'Nova');

        return redirect()->route('admin.stem')->with('status', 'Stemassistent opgeslagen.');
    }
}
