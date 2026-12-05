@extends('layouts.app')
@section('title','Dashboard')

@push('styles')
<style>
    /* Startpagina in Apple-stijl (Wim 02-12-2026). Alles valt onder .lp; de rest van CORE blijft zoals hij is. */
    body:has(.lp) { background: #f5f5f7; }
    .lp {
        --lp-tekst: #1d1d1f; --lp-tekst-2: #6e6e73; --lp-tekst-3: #8e8e93;
        --lp-vlak: #fff; --lp-vulling: rgba(120,120,128,.12); --lp-lijn: rgba(60,60,67,.14);
        --lp-ease: cubic-bezier(.32,.72,0,1);
        font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "Segoe UI", system-ui, sans-serif;
        color: var(--lp-tekst); letter-spacing: -.005em; padding-top: .5rem;
    }
    .lp a { color: #e65c00; text-decoration: none; }
    .lp a:hover { color: #ff6600; }

    /* Welkom: grote titel, datum eronder */
    .lp-welkom { text-align: center; margin: .75rem 0 1.25rem; }
    .lp-welkom h3 { font-size: clamp(2rem, 3.6vw, 2.75rem); font-weight: 700; letter-spacing: -.03em; line-height: 1.05; margin: 0 0 .35rem; }
    .lp-welkom p { color: var(--lp-tekst-2); font-size: 1.0625rem; margin: 0; }

    /* Zoeken: zoals Spotlight */
    .dash-search { position: relative; max-width: 640px; margin: 0 auto; }
    .dash-search input {
        width: 100%; padding: .85rem 1.25rem .85rem 3rem; font-size: 1.0625rem; letter-spacing: -.01em;
        border: 0; border-radius: 14px; outline: none; background: var(--lp-vlak);
        box-shadow: 0 1px 2px rgba(0,0,0,.05), 0 8px 24px -12px rgba(0,0,0,.18);
        transition: box-shadow .2s ease;
    }
    .dash-search input:focus { box-shadow: 0 0 0 4px rgba(255,102,0,.22), 0 8px 24px -12px rgba(0,0,0,.18); }
    .dash-search .bi-search { position: absolute; left: 1.1rem; top: 50%; transform: translateY(-50%); color: var(--lp-tekst-3); font-size: 1.1rem; }
    #dashResults {
        position: absolute; top: calc(100% + 8px); left: 0; right: 0; z-index: 1050;
        background: rgba(255,255,255,.86); -webkit-backdrop-filter: saturate(180%) blur(24px); backdrop-filter: saturate(180%) blur(24px);
        border-radius: 16px; box-shadow: 0 0 0 .5px rgba(0,0,0,.08), 0 20px 50px -12px rgba(0,0,0,.3);
        overflow: hidden; display: none; max-height: 60vh; overflow-y: auto; text-align: left;
        transform-origin: top center; animation: lp-verschijn .28s var(--lp-ease);
    }
    @keyframes lp-verschijn { from { opacity: 0; transform: translateY(-4px) scale(.985); } to { opacity: 1; transform: none; } }
    #dashResults .grp { padding: .7rem 1rem .25rem; font-size: .72rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--lp-tekst-3); }
    #dashResults .hit { display: block; margin: 0 .4rem; padding: .5rem .65rem; border-radius: 9px; text-decoration: none; color: var(--lp-tekst); }
    #dashResults a.hit:hover, #dashResults a.hit:focus { background: #ff6600; color: #fff; outline: 0; }
    #dashResults a.hit:hover .sub, #dashResults a.hit:focus .sub { color: rgba(255,255,255,.85); }
    #dashResults .hit .lbl { font-weight: 600; font-size: .9375rem; }
    #dashResults .hit .sub { font-size: .8125rem; color: var(--lp-tekst-2); }
    #dashResults .empty { padding: 1rem; color: var(--lp-tekst-2); font-size: .9375rem; }
    #dashResults > :last-child { margin-bottom: .4rem; }
    .lp-artikel { display: inline-flex; align-items: center; gap: .4rem; border-radius: 999px; padding: .45rem 1rem; font-size: .875rem; font-weight: 600; background: rgba(255,102,0,.1); color: #c44f00 !important; text-decoration: none; transition: transform .1s ease-out, background-color .15s ease; }
    .lp-artikel:hover { background: rgba(255,102,0,.16); }
    .lp-artikel:active { transform: scale(.97); }

    /* Sectiekoppen */
    .section-title { font-size: .8125rem; font-weight: 500; letter-spacing: .04em; text-transform: uppercase; color: var(--lp-tekst-2); margin: 0 .25rem .6rem; }
    .section-title.text-center { margin-top: .5rem; }

    /* Gegroepeerde lijst (Handige links) */
    .lp .stat-card { border: 0; border-radius: 14px; background: var(--lp-vlak); box-shadow: 0 1px 2px rgba(0,0,0,.04) !important; }
    .link-cat { font-size: .72rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--lp-tekst-3); margin: 1rem .6rem .25rem; }
    .link-cat:first-child { margin-top: .2rem; }
    /* Volle breedte; op heel brede schermen krijgt het midden meer ruimte */
    @media (min-width: 1700px) { .lp-zij { flex: 0 0 20%; max-width: 20%; } .lp-mid { flex: 0 0 60%; max-width: 60%; } .lp-widget { flex: 0 0 25%; max-width: 25%; } }
    .side-link { display: flex; align-items: center; gap: .75rem; padding: .55rem .6rem; border-radius: 10px; text-decoration: none; color: var(--lp-tekst) !important; font-size: .9375rem; font-weight: 500; line-height: 1.25; transition: background-color .15s ease; }
    .side-link > .flex-grow-1 { min-width: 0; }
    .side-link .small.text-muted { display: block; margin-top: .15rem; font-size: .8125rem; line-height: 1.3; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .side-link > i:last-child:not(:first-child) { color: #c7c7cc !important; font-size: .75rem; flex: 0 0 auto; }
    .lp .stat-card > a.small { display: inline-flex; align-items: center; gap: .3rem; margin: .4rem .6rem .2rem; font-size: .8125rem; font-weight: 500; }
    .side-link:hover { background: rgba(120,120,128,.08); }
    .side-link:active { background: rgba(120,120,128,.16); }
    .side-link > i:first-child { width: 1.75rem; height: 1.75rem; border-radius: 7px; background: #ff6600; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: .95rem; flex: 0 0 auto; }
    .side-link .small.text-muted { color: var(--lp-tekst-3) !important; font-weight: 400; }
    .lp hr { border-color: var(--lp-lijn); opacity: 1; }

    /* Dashboardtegels: rustige kaarten, de brede als "hoofdtegel" */
    .dash-tegel { border: 0; border-radius: 18px; background: var(--lp-vlak); box-shadow: 0 1px 2px rgba(0,0,0,.04); transition: transform .2s var(--lp-ease), box-shadow .2s ease; }
    .dash-tegel:hover { box-shadow: 0 1px 2px rgba(0,0,0,.04), 0 12px 28px -14px rgba(0,0,0,.22); }
    .dash-tegel:active { transform: scale(.985); transition-duration: .1s; }
    .dash-tegel .dash-icoon { width: 2.9rem; height: 2.9rem; border-radius: 12px; background: #ff6600; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.35rem; flex-shrink: 0; box-shadow: inset 0 0 0 .5px rgba(0,0,0,.06); }
    .dash-tegel .lbl { font-weight: 600; color: var(--lp-tekst); font-size: 1.0625rem; letter-spacing: -.015em; line-height: 1.2; }
    .dash-tegel .sub { font-size: .8125rem; color: var(--lp-tekst-2); margin-top: 2px; }
    .dash-tegel .bi-chevron-right { color: #c7c7cc !important; }
    .dash-tegel-breed { background: linear-gradient(140deg, #ff7a1f 0%, #ff6600 55%, #f25500 100%); }
    .dash-tegel-breed .dash-icoon { background: rgba(255,255,255,.22); box-shadow: none; }
    .dash-tegel-breed .lbl, .dash-tegel-breed .sub, .dash-tegel-breed .bi-chevron-right { color: #fff !important; }
    .dash-tegel-breed .sub { opacity: .9; }

    /* Apps: zoals een beginscherm (icoon met label), rechts als nette lijst */
    .lp .app-tile { border: 0; border-radius: 18px; background: var(--lp-vlak); box-shadow: 0 1px 2px rgba(0,0,0,.04); transition: transform .2s var(--lp-ease), box-shadow .2s ease; }
    .lp .app-tile:hover { transform: none; box-shadow: 0 1px 2px rgba(0,0,0,.04), 0 12px 28px -14px rgba(0,0,0,.22); }
    .lp .app-tile:active { transform: scale(.97); transition-duration: .1s; }
    .lp .app-tile .icon-circle { width: 3.6rem; height: 3.6rem; border-radius: 22.5%; font-size: 1.6rem; margin: 0 auto .75rem; box-shadow: inset 0 0 0 .5px rgba(0,0,0,.08), 0 4px 10px -4px rgba(0,0,0,.25); }
    .lp .app-tile h6 { font-weight: 600; letter-spacing: -.01em; }
    .lp .app-tile-klein { border-radius: 12px; }
    .lp .app-tile-klein .icon-circle-klein { width: 2rem; height: 2rem; font-size: 1rem; border-radius: 22.5%; margin: 0; box-shadow: inset 0 0 0 .5px rgba(0,0,0,.08); }
    .lp .app-tile-klein .fw-semibold { font-weight: 500 !important; font-size: .875rem !important; }
    .app-badge { position: absolute; top: .5rem; right: .5rem; z-index: 2; min-width: 1.35rem; height: 1.35rem; border-radius: 999px; padding: 0 .4rem; background: #ff3b30; color: #fff; font-size: .75rem; font-weight: 600; display: none; align-items: center; justify-content: center; box-shadow: 0 0 0 2px #fff; font-variant-numeric: tabular-nums; }
    .app-tile-klein .app-badge { top: -.35rem; right: -.35rem; }

    /* "Vandaag": widgets */
    .vd-kaart { border: 0; border-radius: 20px; background: var(--lp-vlak); box-shadow: 0 1px 2px rgba(0,0,0,.04); overflow: hidden; }
    .vd-kaart .card-header { background: transparent; border: 0; font-weight: 600; font-size: .9375rem; letter-spacing: -.01em; padding: .95rem 1.1rem .4rem; border-radius: 0 !important; }
    .vd-kaart .card-header .bi { color: #ff6600 !important; }
    .vd-kaart .card-header { flex-wrap: wrap; gap: .35rem .5rem; }
    .vd-kaart .card-header > span:first-child { white-space: nowrap; }
    .vd-kaart .card-header > span:last-child { display: flex; flex-wrap: wrap; gap: .25rem; justify-content: flex-end; }
    .vd-kaart .card-header > span:last-child .me-1 { margin-right: 0 !important; }
    .vd-kaart .list-group-item { border: 0; padding-left: 1.1rem; padding-right: 1.1rem; position: relative; background: transparent; }
    .vd-kaart .list-group-item + .list-group-item::before { content: ""; position: absolute; top: 0; left: 1.1rem; right: 0; height: 1px; background: var(--lp-lijn); transform: scaleY(.5); transform-origin: top; }
    .vd-kaart .card-body { padding: .4rem 1.1rem .8rem; }
    .vd-kaart .card-footer { background: transparent !important; border: 0; padding: .55rem 1.1rem .9rem; }
    .vd-kaart .card-footer a { color: #ff6600; font-weight: 500; text-decoration: none; }
    .lp .badge { font-weight: 600; border-radius: 999px; padding: .28em .62em; font-variant-numeric: tabular-nums; }
    .lp .badge.bg-light { background: var(--lp-vulling) !important; color: var(--lp-tekst-2) !important; border: 0 !important; }
    .lp .badge.bg-success { background: rgba(52,199,89,.16) !important; color: #1f7a35 !important; }
    .lp .badge.bg-warning { background: rgba(255,159,10,.2) !important; color: #995c00 !important; }
    .lp .badge.bg-danger { background: rgba(255,59,48,.14) !important; color: #c4161c !important; }
    .lp .badge.bg-secondary { background: var(--lp-vulling) !important; color: var(--lp-tekst) !important; }
    .lp .badge.bg-boels { background: #ff6600 !important; color: #fff !important; }

    /* Beheer */
    .stat-card .num { font-size: 1.6rem; font-weight: 700; letter-spacing: -.02em; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .stat-card .lbl { font-size: .8125rem; color: var(--lp-tekst-2); }
    .stat-icon { width: 2.6rem; height: 2.6rem; border-radius: 11px; flex: 0 0 auto; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; background: rgba(255,102,0,.12); color: #ff6600; }
    .lp a .stat-card { transition: transform .2s var(--lp-ease), box-shadow .2s ease; }
    .lp a .stat-card:hover { box-shadow: 0 1px 2px rgba(0,0,0,.04), 0 12px 28px -14px rgba(0,0,0,.22) !important; }
    .lp a .stat-card:active { transform: scale(.97); transition-duration: .1s; }
    .activity-row { display: flex; gap: .75rem; padding: .55rem 0; border-bottom: 1px solid var(--lp-lijn); font-size: .875rem; }
    .activity-row:last-child { border-bottom: 0; }
    .activity-row .when { color: var(--lp-tekst-3); flex: 0 0 auto; white-space: nowrap; font-variant-numeric: tabular-nums; }

    .lp a:focus-visible, .lp button:focus-visible { outline: 3px solid rgba(255,102,0,.4); outline-offset: 2px; border-radius: 12px; }
    @media (prefers-reduced-motion: reduce) {
        .lp *, .lp *::before, .lp *::after { transition-duration: .01ms !important; animation: none !important; }
        .lp .dash-tegel:active, .lp .app-tile:active, .lp a .stat-card:active, .lp-artikel:active { transform: none; }
    }
    @media (prefers-reduced-transparency: reduce) { #dashResults { background: #fff; -webkit-backdrop-filter: none; backdrop-filter: none; } }
    @media (prefers-contrast: more) {
        .lp { --lp-lijn: rgba(0,0,0,.45); --lp-tekst-2: #3a3a3c; --lp-tekst-3: #48484a; }
        .vd-kaart, .dash-tegel, .lp .app-tile, .lp .stat-card { box-shadow: 0 0 0 1px rgba(0,0,0,.5) !important; }
    }
</style>
@endpush

@section('content')
<div class="lp">
@php($u = auth()->user())

@if (strtolower($u->email) === 'lisanne.rodrigues@boels.nl')
    {{-- Persoonlijke verrassing 😉 — vast in de rechterbovenhoek, ±1 cm onder
         haar naam in de header. pointer-events:none zodat het menu onder haar
         naam er gewoon overheen werkt. --}}
    <img src="{{ asset('images/welkom-lisanne.jpg') }}" alt=""
         style="position:fixed; top:102px; right:31px; height:150px; width:auto;
                border-radius:16px; box-shadow:0 4px 14px rgba(0,0,0,.18);
                z-index:1; pointer-events:none;">
@endif

{{-- Beheerder: bekijk de startpagina als een dashboardrol (Wim 04-12-2026) --}}
@if($isAdmin && isset($alsRollen) && $alsRollen->isNotEmpty())
    <form method="get" action="{{ url()->current() }}" class="d-flex align-items-center flex-wrap gap-2 mb-3 px-3 py-2"
          style="border-radius:14px;{{ $alsRol ? 'background:#fff4e5;box-shadow:0 0 0 1.5px #ff9500 inset;' : 'background:rgba(120,120,128,.08);' }}">
        <i class="bi bi-eye" style="color:{{ $alsRol ? '#c93400' : '#6e6e73' }}"></i>
        @if($alsRol)
            <span><strong>Je bekijkt de startpagina als {{ $alsRol->name }}.</strong> <span class="text-muted small">Alleen weergave: links openen met jouw eigen rechten.</span></span>
        @else
            <span class="small text-muted">Bekijk de startpagina als rol:</span>
        @endif
        <select name="als" class="form-select form-select-sm" style="width:auto;border-radius:999px" onchange="this.form.submit()" aria-label="Bekijk als rol">
            <option value="">— mijn eigen weergave —</option>
            @foreach($alsRollen as $r)
                <option value="{{ $r->slug }}" @selected($alsRol && $alsRol->id === $r->id)>{{ $r->name }}</option>
            @endforeach
        </select>
        @if($alsRol)
            <a href="{{ url()->current() }}" class="btn btn-sm btn-outline-secondary ms-auto" style="border-radius:999px"><i class="bi bi-arrow-counterclockwise"></i> Terug naar mijn weergave</a>
        @endif
    </form>
@endif

@php($metDash = ! empty($dashboardTegels))
{{-- Zonder dashboardtoegang: welkomstkop en zoekbalk over de volle breedte (oude indeling). Met dashboard staan ze
     in de middenkolom, zodat Handige links en Jouw applicaties vanaf de bovenkant meelopen (Wim 13-11-2026). --}}
@unless($metDash)
    @include('launcher._kop', ['u' => $u, 'compact' => false])
@endunless

{{-- Drie kolommen: links de tools (handige links), in het midden de
     applicatie-tegels (3 per rij), rechts de snelkoppelingen.
     Op mobiel komen de tegels bovenaan (order-classes). --}}
<div class="row g-4 mb-4">
    <div class="col-lg-3 lp-zij order-2 order-lg-1">
        <div class="section-title">Handige links</div>
        <div class="card stat-card shadow-sm p-3 mb-3">
            @forelse($quickLinks as $category => $links)
                <div class="link-cat">{{ $category }}</div>
                @foreach($links as $link)
                    <a href="{{ $link->url }}" target="_blank" class="side-link" @if($link->description) title="{{ $link->description }}" @endif>
                        <i class="{{ $link->icon ?: 'bi-link-45deg' }}"></i>
                        <span class="flex-grow-1">
                            {{ $link->title }}
                            @if($link->description)<span class="d-block small text-muted">{{ $link->description }}</span>@endif
                        </span>
                        <i class="bi bi-box-arrow-up-right small text-muted"></i>
                    </a>
                @endforeach
            @empty
                <div class="text-muted small">
                    Nog geen links toegevoegd.
                    @if($isAdmin)
                        <a href="{{ url('/admin/handige-links') }}">Voeg rekentools, documenten of sites toe</a> —
                        bijvoorbeeld de generator-rekentool.
                    @endif
                </div>
            @endforelse
            @if($isAdmin && $quickLinks->isNotEmpty())
                <a href="{{ url('/admin/handige-links') }}" class="small mt-2 d-inline-block"><i class="bi bi-pencil"></i> links beheren</a>
            @endif
            {{-- Handleidingen per app en rol (Wim 29-11-2026) --}}
            <div class="link-cat mt-2">Handleidingen</div>
            <a href="{{ route('handleidingen.index') }}" class="side-link">
                <i class="bi bi-journal-text"></i>
                <span class="flex-grow-1">
                    Handleidingen
                    <span class="d-block small text-muted">Per app en per rol: hoe werkt het?</span>
                </span>
                <i class="bi bi-chevron-right small text-muted"></i>
            </a>
            <hr class="my-2">
            <a href="{{ route('password.change') }}" class="side-link"><i class="bi bi-key"></i><span class="flex-grow-1">Wachtwoord wijzigen</span></a>
        </div>
    </div>

    <div class="col-lg-6 lp-mid order-1 order-lg-2">
        @if($metDash)
        @include('launcher._kop', ['u' => $u, 'compact' => true])
        {{-- Dashboard centraal: de werkschermen van dashboard.sorai.nl --}}
        <div class="section-title text-center">Dashboard</div>
        <div class="row g-3">
            @foreach($dashboardTegels as $t)
            <div class="{{ $t['breed'] ? 'col-12' : 'col-12 col-md-6' }}">
                <a href="{{ $t['url'] }}" class="text-decoration-none">
                    <div class="card dash-tegel h-100 {{ $t['breed'] ? 'dash-tegel-breed' : '' }}">
                        <div class="d-flex align-items-center gap-3 p-3">
                            <div class="dash-icoon"><i class="{{ $t['icoon'] }}"></i></div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="lbl">{{ $t['label'] }}</div>
                                <div class="sub">{{ $t['sub'] }}</div>
                            </div>
                            <i class="bi bi-chevron-right text-muted"></i>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
        {{-- "Vandaag" (KPI-kaarten + planninggrafiek) direct onder de dashboardtegels, zodat het aansluit op de
             dashboardweergave en niet onder de hoogte van de zijkolommen hangt (Wim 13-11-2026) --}}
        @if(!empty($vandaag))
            @include('launcher._vandaag', ['vandaag' => $vandaag, 'compact' => true])
        @endif
        @else
        <div class="section-title text-center">Jouw applicaties</div>
        @if($apps->isEmpty())
            <div class="alert alert-warning">
                Je hebt nog geen toegang tot een applicatie. Neem contact op met een beheerder.
            </div>
        @else
        <div class="row g-4">
            @foreach($apps as $app)
                <div class="col-6 col-md-4">
                    <a href="{{ $app->url ?: '#' }}" @if(! str_starts_with((string) $app->url, '/')) target="_blank" @endif class="text-decoration-none">
                        <div class="card text-center p-4 app-tile h-100 position-relative">
                            @php($b = $badges[$app->id] ?? 0)
                            <span class="app-badge" data-badge-app="{{ $app->id }}"
                                  @if($b > 0) style="display:flex;" @endif>{{ $b > 99 ? '99+' : $b }}</span>
                            <div class="icon-circle" style="background: {{ $app->color }}; color: #fff;">
                                <i class="{{ $app->icon ?: 'bi-app' }}"></i>
                            </div>
                            <h6 class="mb-1 text-dark">{{ $app->name }}</h6>
                            <small class="text-muted">{{ $app->description }}</small>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
        @endif
        @endif
    </div>
    <div class="col-lg-3 lp-zij order-3">
        @if($metDash)
        <div class="section-title">Jouw applicaties</div>
        @if($apps->isEmpty())
            <div class="text-muted small">Nog geen applicaties.</div>
        @else
        <div class="row g-2">
            @foreach($apps as $app)
                <div class="col-6 col-lg-12">
                    <a href="{{ $app->url ?: '#' }}" @if(! str_starts_with((string) $app->url, '/')) target="_blank" @endif class="text-decoration-none">
                        <div class="card app-tile app-tile-klein h-100 position-relative">
                            @php($b = $badges[$app->id] ?? 0)
                            <span class="app-badge" data-badge-app="{{ $app->id }}" @if($b > 0) style="display:flex;" @endif>{{ $b > 99 ? '99+' : $b }}</span>
                            <div class="d-flex align-items-center gap-2 p-2">
                                <div class="icon-circle icon-circle-klein" style="background: {{ $app->color }}; color: #fff;"><i class="{{ $app->icon ?: 'bi-app' }}"></i></div>
                                <div class="min-w-0"><div class="text-dark fw-semibold small text-truncate">{{ $app->name }}</div></div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
        @endif
        @endif
    </div>
</div>


{{-- Stemassistent Nova (Wim 06-12-2026): voorlopig alleen beheerders, zodra sleutel + stem zijn ingesteld --}}
@if($isAdmin && app(\App\Services\Stem\ElevenLabs::class)->ingesteld())
    @include('stem._nova', ['novaNaam' => \App\Models\CoreInstelling::waarde('nova_naam', 'Nova'), 'dashUrl' => \App\Models\Application::where('slug', 'dashboard')->value('url')])
@endif

@if($isAdmin && $admin)
{{-- Beheer-overzicht --}}
<div class="section-title text-center">Platform-overzicht</div>
<div class="row g-3 justify-content-center mb-4">
    @foreach([
        ['bi-people', number_format($admin['stats']['employees'], 0, ',', '.'), 'Actieve medewerkers', url('/admin/employees')],
        ['bi-building', number_format($admin['stats']['customers'], 0, ',', '.'), 'Klanten', url('/admin/klanten')],
        ['bi-tools', number_format($admin['stats']['machines'], 0, ',', '.'), 'Machines', url('/admin/materieel')],
        ['bi-person-check', number_format($admin['stats']['users_active'], 0, ',', '.'), 'Actieve accounts', url('/admin/users')],
        ['bi-hourglass-split', number_format($admin['stats']['users_pending'], 0, ',', '.'), 'Wacht op activatie', url('/admin/users?status=pending_activation')],
    ] as [$icon, $num, $lbl, $href])
        <div class="col-6 col-md-4 col-lg-2">
            <a href="{{ $href }}" class="text-decoration-none">
                <div class="card stat-card shadow-sm p-3 h-100">
                    <div class="d-flex align-items-center gap-3">
                        <div class="stat-icon"><i class="{{ $icon }}"></i></div>
                        <div>
                            <div class="num text-dark">{{ $num }}</div>
                            <div class="lbl">{{ $lbl }}</div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-3 justify-content-center mb-4">
    <div class="col-lg-6">
        <div class="card stat-card shadow-sm p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong><i class="bi bi-clock-history text-boels"></i> Laatste activiteit</strong>
                <a href="{{ url('/admin/audit-log') }}" class="small">alles →</a>
            </div>
            @forelse($admin['auditLogs'] as $log)
                <div class="activity-row">
                    <span class="when">{{ $log->created_at->locale('nl')->diffForHumans(short: true) }}</span>
                    <span class="flex-grow-1">
                        <strong>{{ $log->user->name ?? 'Systeem' }}</strong>
                        {{ ['created' => 'maakte', 'updated' => 'wijzigde', 'deleted' => 'verwijderde'][$log->event] ?? $log->event }}
                        {{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}
                    </span>
                </div>
            @empty
                <div class="text-muted small">Nog geen activiteit gelogd.</div>
            @endforelse
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card stat-card shadow-sm p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong><i class="bi bi-hourglass-split text-boels"></i> Accounts in afwachting</strong>
                <a href="{{ url('/admin/users') }}" class="small">beheer →</a>
            </div>
            @forelse($admin['pendingUsers'] as $p)
                <div class="activity-row">
                    <span class="when">{{ $p->created_at?->locale('nl')->diffForHumans(short: true) }}</span>
                    <span class="flex-grow-1"><strong>{{ $p->name }}</strong> <span class="text-muted">{{ $p->email }}</span></span>
                </div>
            @empty
                <div class="text-muted small">Geen accounts wachten op activatie. 👍</div>
            @endforelse

            @if($admin['lastImport'])
                <hr class="my-2">
                <div class="small text-muted">
                    <i class="bi bi-upload"></i> Laatste import:
                    <a href="{{ url('/admin/imports/'.$admin['lastImport']->id) }}">{{ $admin['lastImport']->original_filename }}</a>
                    ({{ $admin['lastImport']->status }}, {{ $admin['lastImport']->created_at->locale('nl')->diffForHumans() }})
                </div>
            @endif
        </div>
    </div>
</div>
@endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const input = document.getElementById('dashSearch');
    const box = document.getElementById('dashResults');
    let timer = null, seq = 0;

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function render(data) {
        const groups = [
            ['Klanten', data.customers], ["Collega's", data.employees],
            ['Producttypes', data.subgroups], ['Contracten en orders (Smartview)', data.contracten],
        ];
        let html = '';
        for (const [title, hits] of groups) {
            if (!hits || !hits.length) continue;
            html += `<div class="grp">${title}</div>`;
            for (const h of hits) {
                const inner = `<span class="lbl">${esc(h.label)}</span>` +
                    (h.sub ? ` <span class="sub">${esc(h.sub)}</span>` : '') +
                    (h.email ? `<div class="sub"><i class="bi bi-envelope"></i> ${esc(h.email)}${h.phone ? ' · <i class="bi bi-telephone"></i> ' + esc(h.phone) : ''}</div>` : '');
                html += h.url
                    ? `<a class="hit" href="${esc(h.url)}">${inner}</a>`
                    : `<div class="hit">${inner}</div>`;
            }
        }
        box.innerHTML = html || '<div class="empty">Niets gevonden.</div>';
        box.style.display = 'block';
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) { box.style.display = 'none'; return; }
        timer = setTimeout(async () => {
            const mySeq = ++seq;
            try {
                const r = await fetch('{{ route('launcher.search') }}?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json' },
                });
                if (!r.ok) return;
                const data = await r.json();
                if (mySeq === seq) render(data);
            } catch (e) { /* stil falen — dashboard blijft bruikbaar */ }
        }, 250);
    });

    // Tegel-bolletjes elke minuut verversen (child-apps melden tellers bij CORE)
    async function refreshBadges() {
        try {
            const r = await fetch('{{ route('launcher.badges') }}', { headers: { 'Accept': 'application/json' } });
            if (!r.ok) return;
            const counts = await r.json();
            document.querySelectorAll('[data-badge-app]').forEach(el => {
                const c = counts[el.dataset.badgeApp] || 0;
                el.textContent = c > 99 ? '99+' : c;
                el.style.display = c > 0 ? 'flex' : 'none';
            });
        } catch (e) { /* stil falen */ }
    }
    setInterval(refreshBadges, 60000);

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.dash-search')) box.style.display = 'none';
    });
    input.addEventListener('focus', () => {
        if (box.innerHTML && input.value.trim().length >= 2) box.style.display = 'block';
    });
})();
</script>
@endpush
