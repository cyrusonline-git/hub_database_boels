@extends('layouts.app')
@section('title','Verificatiecode')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
        <div class="text-center mb-4 mt-5">
            @include('partials.core-logo', ['size' => 44])
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h5 class="card-title mb-2">Verificatiecode</h5>
                <p class="text-muted small mb-3">Open de app <strong>Wachtwoorden</strong> op je iPhone of Mac, zoek <strong>Boels CORE</strong> en vul de 6-cijferige code in.</p>
                <form method="POST" action="{{ url('/login/code') }}">
                    @csrf
                    <input type="text" name="code" class="form-control form-control-lg text-center @error('code') is-invalid @enderror"
                           inputmode="numeric" autocomplete="one-time-code" maxlength="20" placeholder="123456" required autofocus
                           style="letter-spacing:.3em;font-variant-numeric:tabular-nums">
                    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <button class="btn btn-primary w-100 mt-3">Inloggen</button>
                </form>
                <details class="mt-3 small text-muted">
                    <summary>Telefoon niet bij de hand?</summary>
                    Vul een van je herstelcodes in (bijvoorbeeld <code>ab12c-de34f</code>). Elke herstelcode werkt maar één keer.
                    Geen herstelcodes meer? Vraag een andere super-admin om je tweestapsverificatie uit te zetten.
                </details>
                <div class="mt-3 small"><a href="{{ url('/login') }}">Terug naar inloggen</a></div>
            </div>
        </div>
    </div>
</div>
@endsection
