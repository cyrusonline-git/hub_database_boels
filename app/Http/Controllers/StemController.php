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
    /**
     * Nova is persoonlijk (Wim 06-12-2026: "NOVA is alleen voor mij"): alleen gebruikers in de instelling
     * nova_gebruikers (komma-gescheiden user-id's, standaard 1 = Wim). Andere beheerders zien haar niet.
     */
    public static function magNova($user): bool
    {
        if (! $user) {
            return false;
        }
        $ids = array_filter(array_map('intval', explode(',', (string) CoreInstelling::waarde('nova_gebruikers', '1'))));

        return in_array((int) $user->id, $ids, true);
    }

    public function spreek(Request $request, ElevenLabs $el)
    {
        abort_unless(self::magNova($request->user()), 403);
        $d = $request->validate(['tekst' => 'required|string|max:400', 'model' => 'nullable|string|max:40', 'stability' => 'nullable|numeric', 'similarity' => 'nullable|numeric', 'style' => 'nullable|numeric', 'speed' => 'nullable|numeric']);
        try {
            $pad = $el->spreek((string) $d['tekst'], array_filter(\Illuminate\Support\Arr::except($d, ['tekst']), fn ($v) => $v !== null));
        } catch (\RuntimeException $e) {
            return response()->json(['fout' => $e->getMessage()], 422);
        }

        return response()->file(Storage::disk('local')->path($pad), ['Content-Type' => 'audio/mpeg', 'Cache-Control' => 'private, max-age=86400']);
    }

    public function feiten(Request $request)
    {
        $user = $request->user();
        abort_unless(self::magNova($user), 403);

        return Cache::remember('nova_feiten:v3:'.$user->id, 300, function () use ($user) {
            $uit = [];
            try {
                $o = app(\App\Services\Sap\Overzicht::class)->voor($user, ['admin'], true);
                $uit['vandaag'] = (int) ($o['vandaag']['aantal'] ?? 0);
                $uit['vandaag_volledig'] = (int) ($o['vandaag']['volledig'] ?? 0);
                $uit['morgen'] = (int) ($o['vandaag']['morgen'] ?? 0);
                $uit['geleverd'] = (int) ($o['vandaag']['geleverd'] ?? 0);
                $uit['ophalen'] = (int) ($o['ophalen']['aantal'] ?? 0);
                $uit['ophalen_te_laat'] = (int) ($o['ophalen']['te_laat'] ?? 0);
                $uit['niet_op_scanner'] = (int) ($o['vandaag']['niet_op_scanner'] ?? 0);
                $uit['referentie_ontbreekt'] = (int) ($o['vandaag']['referentie_ontbreekt'] ?? 0);
                $uit['week_orders'] = (int) collect($o['planning_week'] ?? [])->sum(fn ($d) => ($d['volledig'] ?? 0) + ($d['deels'] ?? 0) + ($d['niets'] ?? 0));
                $uit['uploads'] = collect($o['uploads'] ?? [])->map(fn ($u) => ['label' => $u['label'] ?? '', 'moment' => $u['moment'] ?? null, 'verouderd' => (bool) ($u['verouderd'] ?? false)])->all();
                $uit['factuurrun'] = (int) ($o['factuurrun']['contracten'] ?? 0);
                $uit['factuurrun_zonder_reden'] = (int) ($o['factuurrun']['zonder_reden'] ?? 0);
            } catch (\Throwable $e) {
                report($e);
            }
            try {
                $vl = \App\Models\SapUpload::laatste('vloot');
                $st = $vl ? ($vl->samenvatting['per_depot'][config('sap.depot') ?: '759'] ?? []) : [];
                if ($st) {
                    $tot = array_sum($st);
                    $uit['vloot'] = ['totaal' => $tot, 'verhuurd' => (int) ($st['verhuurd'] ?? 0), 'beschikbaar' => (int) ($st['beschikbaar'] ?? 0), 'onderhoud' => (int) ($st['onderhoud'] ?? 0),
                        'reparatie' => (int) ($st['reparatie'] ?? 0), 'onderweg' => (int) ($st['onderweg'] ?? 0), 'bezetting' => $tot ? round(100 * ($st['verhuurd'] ?? 0) / $tot) : 0];
                }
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

    /** Zoeken voor gesproken antwoorden: medewerker (telefoon), materieel (beschikbaarheid in het depot) of klant. */
    public function zoek(Request $request)
    {
        abort_unless(self::magNova($request->user()), 403);
        $d = $request->validate(['soort' => 'required|in:medewerker,vloot,klant', 'q' => 'required|string|min:2|max:60']);
        $q = trim($d['q']);
        if ($d['soort'] === 'medewerker') {
            $woorden = array_filter(preg_split('/\s+/', $q), fn ($w) => mb_strlen($w) > 1);
            $m = \App\Models\Employee::where('active', true)->where(function ($w) use ($woorden) {
                foreach ($woorden as $woord) {
                    $w->where('name', 'like', '%'.$woord.'%');
                }
            })->orderBy('name')->limit(3)->get(['name', 'function', 'depot', 'phone', 'email']);

            return ['resultaten' => $m];
        }
        if ($d['soort'] === 'vloot') {
            $r = app(\App\Services\Sap\VlootData::class)->zoekSubgroepen(config('sap.depot') ?: '759', $q, 3);

            return ['resultaten' => collect($r)->map(fn ($x) => \Illuminate\Support\Arr::only($x, ['subgroep', 'omschrijving', 'totaal', 'beschikbaar', 'verhuurd', 'onderhoud', 'reparatie']))->values()];
        }
        $k = \App\Models\Customer::where('customer_name', 'like', '%'.$q.'%')->orderBy('customer_name')->limit(3)->get(['id', 'customer_number', 'customer_name', 'address_city']);

        return ['resultaten' => $k->map(fn ($c) => ['naam' => $c->customer_name, 'nummer' => $c->customer_number, 'plaats' => $c->address_city, 'url' => url('/admin/klanten/'.$c->id)])];
    }

    /** Ochtendbriefing op de startpagina: groet + orders, pickstand, accounts in afwachting, belangrijke signalen. */
    public function briefing(Request $request)
    {
        $user = $request->user();
        abort_unless(self::magNova($user), 403);
        $f = $this->feiten($request);
        $f = is_array($f) ? $f : (array) json_decode($f->getContent(), true);
        $u = (int) now()->format('G');
        $groet = $u < 12 ? 'Goedemorgen' : ($u < 18 ? 'Goedemiddag' : 'Goedenavond');
        $mv = fn (int $n, string $een, string $veel) => $n === 1 ? $een : $veel;
        $zinnen = [$groet.', '.explode(' ', (string) $user->name)[0].'.'];
        $v = (int) ($f['vandaag'] ?? 0);
        $zinnen[] = $v
            ? "Er staan vandaag {$v} ".$mv($v, 'order', 'orders').' om uit te leveren, waarvan '.(int) ($f['vandaag_volledig'] ?? 0).' volledig gepickt door de expeditie.'
            : 'Er staan vandaag geen orders om uit te leveren.';
        if ($m = (int) ($f['morgen'] ?? 0)) {
            $zinnen[] = "Morgen staan er {$m} ".$mv($m, 'order', 'orders').' gepland.';
        }
        $wacht = \App\Models\User::where('status', \App\Models\User::STATUS_PENDING)->count();
        if ($wacht) {
            $zinnen[] = 'Er '.$mv($wacht, 'wacht', 'wachten')." {$wacht} ".$mv($wacht, 'account', 'accounts').' op activatie.';
        }
        $belangrijk = [];
        if ($n = (int) ($f['ophalen_te_laat'] ?? 0)) {
            $belangrijk[] = "{$n} ".$mv($n, 'ophaling is', 'ophalingen zijn').' te laat';
        }
        if ($n = (int) ($f['referentie_ontbreekt'] ?? 0)) {
            $belangrijk[] = "{$n} ".$mv($n, 'order heeft', 'orders hebben').' geen klantreferentie';
        }
        if ($n = (int) ($f['niet_op_scanner'] ?? 0)) {
            $belangrijk[] = "{$n} ".$mv($n, 'order staat', 'orders staan').' niet op de scanner';
        }
        if ($n = (int) ($f['factuurrun_zonder_reden'] ?? 0)) {
            $belangrijk[] = "{$n} ".$mv($n, 'contract', 'contracten').' uit de factuurrun zonder reden';
        }
        try {
            foreach (app(\App\Services\Acties\ActiesService::class)->voorPersoon((string) $user->email, $user->employee_id ?? null) as $s) {
                $belangrijk[] = mb_strtolower((string) $s['label']).' ('.(int) $s['aantal'].')';
            }
        } catch (\Throwable $e) {
            report($e);
        }
        $oud = collect($f['uploads'] ?? [])->where('verouderd', true)->pluck('label')->filter()->values();
        if ($oud->isNotEmpty()) {
            $belangrijk[] = 'de upload '.$oud->implode(' en ').' is verouderd';
        }
        $zinnen[] = $belangrijk ? 'Let op: '.implode(', ', array_slice($belangrijk, 0, 5)).'.' : 'Verder staat er niets bijzonders open. Een goede dag gewenst.';

        return ['tekst' => implode(' ', $zinnen)];
    }

    /** Vraag die Nova zelf niet herkent → Claude Haiku met tools die alleen lezen in CORE. */
    public function denk(Request $request, \App\Services\Stem\NovaClaude $claude)
    {
        abort_unless(self::magNova($request->user()), 403);
        $d = $request->validate(['vraag' => 'required|string|min:2|max:500', 'taal' => 'nullable|in:nl,en', 'geschiedenis' => 'nullable|array|max:10',
            'geschiedenis.*.rol' => 'nullable|in:user,assistant', 'geschiedenis.*.tekst' => 'nullable|string|max:1000']);
        if (! $claude->beschikbaar()) {
            return ['antwoord' => null, 'reden' => 'niet_ingesteld'];
        }
        $start = microtime(true);
        $antwoord = $claude->vraag($request->user(), $d['vraag'], $d['geschiedenis'] ?? [], $d['taal'] ?? 'nl');

        return ['antwoord' => $antwoord, 'ms' => (int) ((microtime(true) - $start) * 1000)];
    }

    public function beheer(ElevenLabs $el)
    {
        abort_unless(self::magNova(request()->user()), 403);

        return view('admin.stem.index', [
            'heeftSleutel' => (bool) CoreInstelling::geheim('elevenlabs_sleutel'),
            'heeftClaude' => (bool) CoreInstelling::geheim('anthropic_sleutel'),
            'claudeAan' => CoreInstelling::waarde('nova_claude', '1') === '1',
            'stem' => CoreInstelling::waarde('elevenlabs_stem'),
            'naam' => CoreInstelling::waarde('nova_naam', 'Nova'),
            'effect' => CoreInstelling::waarde('nova_effect', 'strak'),
            'model' => CoreInstelling::waarde('elevenlabs_model', 'eleven_multilingual_v2'),
            'af' => ElevenLabs::afstelling(),
            'modellen' => ElevenLabs::MODELLEN,
            'tegoed' => $el->tegoed(),
        ]);
    }

    public function opslaan(Request $request)
    {
        abort_unless(self::magNova($request->user()), 403);
        $d = $request->validate(['sleutel' => 'nullable|string|max:200', 'stem' => 'nullable|string|max:60', 'naam' => 'nullable|string|max:30', 'sleutel_wissen' => 'nullable|boolean', 'effect' => 'nullable|in:geen,licht,strak,computer', 'model' => 'nullable|in:'.implode(',', array_keys(ElevenLabs::MODELLEN)), 'stability' => 'nullable|numeric|between:0,1', 'similarity' => 'nullable|numeric|between:0,1', 'style' => 'nullable|numeric|between:0,1', 'speed' => 'nullable|numeric|between:0.7,1.2', 'claude_sleutel' => 'nullable|string|max:300', 'claude_wissen' => 'nullable|boolean', 'claude_aan' => 'nullable|boolean']);
        if (! empty($d['claude_wissen'])) {
            CoreInstelling::zetGeheim('anthropic_sleutel', null);
        } elseif (! empty($d['claude_sleutel'])) {
            CoreInstelling::zetGeheim('anthropic_sleutel', trim($d['claude_sleutel']));
        }
        CoreInstelling::zet('nova_claude', $request->boolean('claude_aan') ? '1' : '0');
        if (! empty($d['sleutel_wissen'])) {
            CoreInstelling::zetGeheim('elevenlabs_sleutel', null);
        } elseif (! empty($d['sleutel'])) {
            CoreInstelling::zetGeheim('elevenlabs_sleutel', trim($d['sleutel']));
        }
        CoreInstelling::zet('elevenlabs_stem', trim((string) ($d['stem'] ?? '')) ?: null);
        CoreInstelling::zet('nova_naam', trim((string) ($d['naam'] ?? '')) ?: 'Nova');
        CoreInstelling::zet('nova_effect', $d['effect'] ?? 'strak');
        CoreInstelling::zet('elevenlabs_model', $d['model'] ?? 'eleven_multilingual_v2');
        foreach (['stability', 'similarity', 'style', 'speed'] as $k) {
            if (isset($d[$k])) {
                CoreInstelling::zet('nova_'.$k, (string) $d[$k]);
            }
        }

        return redirect()->route('admin.stem')->with('status', 'Stemassistent opgeslagen.');
    }
}
