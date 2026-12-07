@extends('layouts.app')
@section('title','Tweestapsverificatie')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7 col-xl-6">
        <h3 class="mb-1">Tweestapsverificatie</h3>
        <p class="text-muted">Naast je wachtwoord vraagt CORE bij het inloggen een code uit de app <strong>Wachtwoorden</strong> op je iPhone of Mac. Zo kan niemand inloggen met alleen je wachtwoord.</p>

        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

        @if($herstel)
            <div class="card border-warning mb-3"><div class="card-body">
                <h6 class="mb-2"><i class="bi bi-life-preserver"></i> Je herstelcodes — bewaar ze nu</h6>
                <p class="small text-muted mb-2">Kwijt of nieuwe telefoon? Dan log je in met een van deze codes (elke code werkt één keer). Je ziet ze maar één keer: zet ze bijvoorbeeld in een notitie in de Wachtwoorden-app of druk ze af.</p>
                <div class="row g-1 font-monospace">
                    @foreach($herstel as $c)
                        <div class="col-6"><code class="fs-6">{{ $c }}</code></div>
                    @endforeach
                </div>
            </div></div>
        @endif

        @if($aan)
            <div class="card mb-3"><div class="card-body">
                <p class="mb-1"><i class="bi bi-shield-check text-success"></i> <strong>Staat aan.</strong> Nog {{ $resterend }} herstelcodes over.</p>
            </div></div>
            <div class="card mb-3"><div class="card-body">
                <h6>Nieuwe herstelcodes</h6>
                <form method="POST" action="{{ route('tweestaps.herstelcodes') }}" class="d-flex gap-2 flex-wrap">
                    @csrf
                    <input name="code" class="form-control @error('code') is-invalid @enderror" style="max-width:12rem" inputmode="numeric" autocomplete="one-time-code" placeholder="Huidige code" required>
                    <button class="btn btn-outline-secondary">Maak nieuwe codes</button>
                    @error('code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </form>
            </div></div>
            <div class="card"><div class="card-body">
                <h6 class="text-danger">Uitzetten</h6>
                <form method="POST" action="{{ route('tweestaps.uit') }}" class="row g-2">
                    @csrf
                    <div class="col-sm-5"><input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Wachtwoord" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-sm-4"><input name="code" class="form-control" inputmode="numeric" autocomplete="one-time-code" placeholder="Huidige code" required></div>
                    <div class="col-sm-3"><button class="btn btn-outline-danger w-100">Uitzetten</button></div>
                </form>
            </div></div>
        @elseif($otpauth)
            <div class="card"><div class="card-body">
                <h6 class="mb-3">Stap 1 — Voeg CORE toe aan de Wachtwoorden-app</h6>
                <div class="d-flex gap-4 flex-wrap align-items-start">
                    <div class="border rounded p-2 bg-white" style="width:236px">{!! $qr !!}</div>
                    <ol class="small mb-0" style="max-width:22rem">
                        <li class="mb-2"><strong>Op een andere computer:</strong> open op je iPhone de camera en scan de code, kies <em>Open in Wachtwoorden</em> en sla op bij je CORE-wachtwoord.</li>
                        <li class="mb-2"><strong>Op je iPhone of Mac zelf:</strong> tik op <a href="{{ $otpauth }}">Voeg toe aan Wachtwoorden</a>.</li>
                        <li><strong>Handmatig:</strong> Wachtwoorden → CORE-wachtwoord → Wijzig → <em>Stel verificatiecode in</em> → <em>Voer instelsleutel in</em>:<br>
                            <code class="user-select-all fs-6">{{ $geheim }}</code></li>
                    </ol>
                </div>
                <hr>
                <h6>Stap 2 — Vul de code in die de app nu toont</h6>
                <form method="POST" action="{{ route('tweestaps.bevestig') }}" class="d-flex gap-2 flex-wrap">
                    @csrf
                    <input name="code" class="form-control form-control-lg text-center @error('code') is-invalid @enderror" style="max-width:12rem;letter-spacing:.3em" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="123456" required autofocus>
                    <button class="btn btn-primary">Bevestigen en aanzetten</button>
                    @error('code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </form>
            </div></div>
        @else
            <div class="card"><div class="card-body">
                <p class="mb-3"><i class="bi bi-shield-exclamation text-warning"></i> Staat nog <strong>uit</strong>.</p>
                <form method="POST" action="{{ route('tweestaps.start') }}">
                    @csrf
                    <button class="btn btn-primary"><i class="bi bi-shield-lock"></i> Tweestapsverificatie instellen</button>
                </form>
            </div></div>
        @endif
    </div>
</div>
@endsection
