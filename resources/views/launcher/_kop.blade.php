{{-- Welkomstkop + snelzoeken; in de dashboardindeling staat dit in de middenkolom ($compact) --}}
@if(!empty($nova))
    {{-- Stemassistent Nova vast op de plek van de welkomstkop (Wim 06-12-2026) --}}
    @include('stem._nova', ['novaNaam' => \App\Models\CoreInstelling::waarde('nova_naam', 'Nova'), 'dashUrl' => \App\Models\Application::where('slug', 'dashboard')->value('url'), 'ingebed' => true])
@else
<div class="lp-welkom">
    @if(strtolower((string) $u->email) === 'lisanne.rodrigues@boels.nl')
        {{-- Persoonlijke verrassing, rechts naast de welkomsttekst (Wim 08-12-2026) --}}
        <img src="{{ asset('images/welkom-lisanne.jpg') }}" alt="" class="lp-welkom-foto">
    @endif
    <h3 class="mb-1">Welkom, {{ explode(' ', $u->name)[0] }}</h3>
    <p class="text-muted mb-0">{{ \Illuminate\Support\Str::ucfirst(now()->locale('nl')->translatedFormat('l j F Y')) }}
        @if($u->last_login_at) · vorige login {{ $u->last_login_at->locale('nl')->diffForHumans() }} @endif
    </p>
</div>
@endif

{{-- Snelzoeken: klanten, collega's, artikelen --}}
<div class="dash-search mb-3">
    <i class="bi bi-search"></i>
    <input type="search" id="dashSearch" placeholder="Zoek een klant, collega of artikel…" autocomplete="off">
    <div id="dashResults"></div>
</div>
<div class="text-center {{ !empty($compact) ? 'mb-4' : 'mb-5' }}">
    <a href="{{ route('articles.index') }}" class="lp-artikel">
        <i class="bi bi-box-seam"></i> Artikelen zoeken op naam of nummer
    </a>
</div>
