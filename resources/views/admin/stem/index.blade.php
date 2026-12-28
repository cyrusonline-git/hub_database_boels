@extends('layouts.app')
@section('title', 'Stemassistent')

@section('content')
<div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
    <div>
        <h3 class="mb-1">Stemassistent {{ $naam }}</h3>
        <p class="text-muted mb-0" style="max-width:60rem">Praat met CORE: {{ $naam }} opent schermen en geeft korte antwoorden met een stem van ElevenLabs.
            Voorlopig alleen zichtbaar voor beheerders (oranje bol rechtsonder op de startpagina).</p>
    </div>
</div>

@if (session('status'))<div class="alert alert-success py-2">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="alert alert-danger py-2">{{ $errors->first() }}</div>@endif

<div class="row g-3">
    <div class="col-lg-7">
        <form method="POST" action="{{ route('admin.stem.opslaan') }}" class="card p-4">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold" for="sleutel">ElevenLabs API-sleutel</label>
                <input type="password" class="form-control" id="sleutel" name="sleutel" autocomplete="off" placeholder="{{ $heeftSleutel ? '•••••••• (opgeslagen — laat leeg om te houden)' : 'sk_…' }}">
                <div class="form-text">Wordt versleuteld op de server bewaard en nooit naar de browser gestuurd. Aanmaken: ElevenLabs → je profiel linksonder → API Keys → Create API key.</div>
                @if($heeftSleutel)
                    <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="sleutel_wissen" value="1" id="wis"><label class="form-check-label" for="wis">Sleutel verwijderen</label></div>
                @endif
            </div>
            <div class="mb-3 p-3 rounded" style="background:#f6f7f9">
                <label class="form-label fw-semibold" for="claude_sleutel">Brein: Claude (Anthropic API-sleutel)</label>
                <input type="password" class="form-control" id="claude_sleutel" name="claude_sleutel" autocomplete="off" placeholder="{{ $heeftClaude ? '•••••••• (opgeslagen — laat leeg om te houden)' : 'sk-ant-…' }}">
                <div class="form-text">Vragen die {{ $naam }} zelf niet herkent gaan naar Claude Haiku 5.5, die met tools (alleen lezen) in je CORE-data kijkt. Versleuteld bewaard, nooit naar de browser. Aanmaken: console.anthropic.com → API Keys. Maximaal {{ \App\Services\Stem\NovaClaude::MAX_PER_DAG }} vragen per dag.</div>
                <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="claude_aan" value="1" id="claude_aan" @checked($claudeAan)><label class="form-check-label" for="claude_aan">Claude gebruiken voor vragen die {{ $naam }} niet herkent</label></div>
                <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="dagstart_aan" value="1" id="dagstart_aan" @checked($dagstartAan)><label class="form-check-label" for="dagstart_aan">Dagstart automatisch afspelen bij het eerste bezoek van de dag aan de startpagina</label></div>
                @if($heeftClaude)
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="claude_wissen" value="1" id="claude_wissen"><label class="form-check-label" for="claude_wissen">Claude-sleutel verwijderen</label></div>
                @endif
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="stem">Voice-ID</label>
                <input type="text" class="form-control" id="stem" name="stem" value="{{ $stem }}" placeholder="bijv. 21m00Tcm4TlvDq8ikWAM">
                <div class="form-text">ElevenLabs → Stemmen → Mijn stemmen → ⋯ bij Nova → Stem-ID kopiëren.</div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="naam">Naam van de assistent</label>
                <input type="text" class="form-control" id="naam" name="naam" value="{{ $naam }}" maxlength="30">
                <div class="form-text">Ook het woord waarmee je haar aanspreekt in de gespreksmodus ("{{ $naam }}, open de planning").</div>
            </div>
            <hr>
            <h6 class="mb-1">Stem afstemmen</h6>
            <p class="small text-muted">Kies, luister met <strong>Beluister</strong> en sla op als het goed klinkt. Elke nieuwe combinatie kost één keer credits; daarna komt hij uit de bewaarde opnames.</p>
            <div class="row g-3 mb-2">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="model">Stemmodel</label>
                    <select class="form-select" id="model" name="model">
                        @foreach($modellen as $k => $l)<option value="{{ $k }}" @selected($af['model'] === $k)>{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="effect">Computereffect</label>
                    <select class="form-select" id="effect" name="effect">
                        @foreach(['geen' => 'Geen (pure stem)', 'licht' => 'Licht', 'strak' => 'Strak', 'computer' => 'Computer (boordcomputer)'] as $k => $l)<option value="{{ $k }}" @selected($effect === $k)>{{ $l }}</option>@endforeach
                    </select>
                </div>
                @foreach([['stability', 'Stabiliteit', 'expressief', 'strak en gelijk', 0, 1, .01], ['similarity', 'Gelijkenis met de ontworpen stem', 'vrijer', 'zo gelijk mogelijk', 0, 1, .01], ['style', 'Stijl / nadruk', 'neutraal', 'veel karakter', 0, 1, .01], ['speed', 'Tempo', 'rustig', 'vlot', .7, 1.2, .01]] as [$k, $l, $links, $rechts, $min, $max, $stap])
                    <div class="col-md-6">
                        <label class="form-label fw-semibold d-flex justify-content-between" for="{{ $k }}">{{ $l }} <span class="text-muted fw-normal" id="{{ $k }}W">{{ number_format($af[$k], 2, ',', '') }}</span></label>
                        <input type="range" class="form-range" id="{{ $k }}" name="{{ $k }}" min="{{ $min }}" max="{{ $max }}" step="{{ $stap }}" value="{{ $af[$k] }}" oninput="document.getElementById('{{ $k }}W').textContent = (+this.value).toFixed(2).replace('.', ',')">
                        <div class="d-flex justify-content-between small text-muted"><span>{{ $links }}</span><span>{{ $rechts }}</span></div>
                    </div>
                @endforeach
            </div>
            <div class="input-group mb-3">
                <input type="text" class="form-control" id="testzin" value="Goedemiddag, Wim. De voorraadcheck voor Alco staat open. Twee haakse slijpers staan nog in onderhoud.">
                <button type="button" class="btn btn-outline-secondary" id="beluister" @disabled(!($heeftSleutel && $stem))><i class="bi bi-play-fill"></i> Beluister</button>
            </div>
            <div class="small text-muted mb-3" id="testMelding"></div>
            <button class="btn btn-primary">Opslaan als standaard</button>

        </form>
    </div>
    <div class="col-lg-5">
        <div class="card p-4 mb-3">
            <h6 class="mb-2">Tegoed deze maand</h6>
            @if($tegoed)
                @php($pct = $tegoed['limiet'] ? min(100, round(100 * $tegoed['gebruikt'] / $tegoed['limiet'])) : 0)
                <div class="progress mb-2" style="height:8px"><div class="progress-bar" style="width: {{ $pct }}%; background:#ff6a13"></div></div>
                <div class="small text-muted">{{ number_format($tegoed['gebruikt'], 0, ',', '.') }} van {{ number_format($tegoed['limiet'], 0, ',', '.') }} credits gebruikt · abonnement {{ $tegoed['abonnement'] }}.
                    Vaste zinnen worden bewaard en kosten maar één keer credits.</div>
            @else
                <div class="small text-muted">{{ $heeftSleutel ? 'Kon het tegoed niet ophalen.' : 'Vul eerst de API-sleutel in.' }}</div>
            @endif
        </div>
        <div class="card p-4 mb-3">
            <h6 class="mb-2">Vaste zinnen</h6>
            <p class="small text-muted mb-2">De zinnen die {{ $naam }} het vaakst zegt, de vaste stukken van de dagstart en de getallen 0–120 worden één keer gemaakt en bewaard. Daarna kosten ze geen credits meer.</p>
            <div class="small mb-2"><strong id="vastKlaar">{{ $vastKlaar }}</strong> van {{ $vastTotaal }} klaar.
                @if($tegoedOp)<span class="text-danger">Tegoed bij ElevenLabs is op; {{ $naam }} spreekt nu met de stem van Chrome.</span>@endif</div>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="vastMaken" @disabled(! $heeftSleutel || ! $stem || $vastKlaar >= $vastTotaal)>Vaste zinnen aanmaken</button>
            <div class="small text-muted mt-2" id="vastMelding"></div>
        </div>
        <div class="card p-4">
            <h6 class="mb-2">Testen</h6>
            <p class="small text-muted mb-0">Klik rechtsonder op de oranje bol en typ of zeg bijvoorbeeld:</p>
            <ul class="small text-muted mb-0">
                <li>"open voorraadcheck 7590021413"</li><li>"hoeveel orders vandaag?"</li><li>"wat moet de werkplaats nakijken?"</li><li>"open het werkplaatsbord"</li><li>"zoek klant Shell"</li>
            </ul>
            <p class="small text-muted mt-2 mb-0"><strong>Gesprek aan</strong>: {{ $naam }} blijft luisteren; begin je zin met "{{ $naam }}". Schermen openen in een tweede venster.</p>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.getElementById('beluister')?.addEventListener('click', () => {
    if (!window.novaTest) { document.getElementById('testMelding').textContent = 'Nova is nog niet geladen; vul eerst sleutel en Voice-ID in en sla op.'; return; }
    const v = (id) => document.getElementById(id).value;
    document.getElementById('testMelding').textContent = 'Bezig…';
    window.novaTest(v('testzin'), { model: v('model'), stability: v('stability'), similarity: v('similarity'), style: v('style'), speed: v('speed') }, v('effect'))
        .then(() => { const voet = document.getElementById('novaVoet'); document.getElementById('testMelding').textContent = voet && /fout|weigert|kent|tegoed|Stem:/i.test(voet.textContent) ? voet.textContent : 'Afgespeeld.'; });
});
document.getElementById('vastMaken')?.addEventListener('click', async (e) => {
    const knop = e.currentTarget, melding = document.getElementById('vastMelding');
    knop.disabled = true; melding.textContent = 'Bezig…';
    let vanaf = 0, nieuw = 0;
    try {
        while (vanaf !== null) {
            const r = await fetch(@json(route('admin.stem.vaste-zinnen')), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ vanaf }) });
            const d = await r.json();
            nieuw += d.nieuw || 0;
            document.getElementById('vastKlaar').textContent = d.klaar;
            if (d.fout) { melding.textContent = d.fout + ' (' + nieuw + ' nieuw gemaakt; de rest volgt als er weer tegoed is.)'; knop.disabled = false; return; }
            vanaf = d.volgende;
            melding.textContent = 'Bezig… ' + d.klaar + ' van ' + d.totaal;
        }
        melding.textContent = 'Klaar: ' + nieuw + ' nieuw gemaakt.';
    } catch (x) { melding.textContent = 'Er ging iets mis: ' + x.message; knop.disabled = false; }
});
</script>
@endpush
@if($heeftSleutel && $stem)
    @include('stem._nova', ['novaNaam' => $naam, 'dashUrl' => \App\Models\Application::where('slug', 'dashboard')->value('url')])
@endif
@endsection
