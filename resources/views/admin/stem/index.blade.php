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
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="effect">Computereffect over de stem</label>
                    <select class="form-select" id="effect" name="effect">
                        @foreach(['geen' => 'Geen (pure stem)', 'licht' => 'Licht', 'strak' => 'Strak (aanbevolen)', 'computer' => 'Computer (boordcomputer)'] as $k => $l)
                            <option value="{{ $k }}" @selected($effect === $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="model">Stemmodel</label>
                    <select class="form-select" id="model" name="model">
                        <option value="eleven_multilingual_v2" @selected($model === 'eleven_multilingual_v2')>Beste klank (1 credit per teken)</option>
                        <option value="eleven_flash_v2_5" @selected($model === 'eleven_flash_v2_5')>Snel en zuinig (½ credit per teken)</option>
                    </select>
                </div>
            </div>
            <button class="btn btn-primary">Opslaan</button>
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

@if($heeftSleutel && $stem)
    @include('stem._nova', ['novaNaam' => $naam, 'dashUrl' => \App\Models\Application::where('slug', 'dashboard')->value('url')])
@endif
@endsection
