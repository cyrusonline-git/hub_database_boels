@extends('layouts.app')
@section('title', 'Handleidingen')

@push('styles')
<style>
    .hl-boom .hl-app { border-radius: 8px; }
    .hl-boom .hl-app > button { width: 100%; text-align: left; background: none; border: 0; padding: .45rem .5rem; font-weight: 600; color: #333; border-radius: 6px; }
    .hl-boom .hl-app > button:hover { background: #fff3ea; }
    .hl-boom .hl-app > button .bi-folder2-open, .hl-boom .hl-app > button .bi-folder2 { color: #FF6600; }
    .hl-boom .hl-docs a { display: flex; gap: .4rem; align-items: flex-start; padding: .3rem .5rem .3rem 1.9rem; color: #444; text-decoration: none; border-radius: 6px; font-size: .92rem; }
    .hl-boom .hl-docs a:hover { background: #f5f5f5; }
    .hl-boom .hl-docs a.actief { background: #FF6600; color: #fff; }
    .hl-boom .hl-docs a.actief .text-muted { color: #ffe3cf !important; }
    .hl-mijn { font-size: .68rem; background: #fff3ea; color: #c44f00; border: 1px solid #ffc9a3; border-radius: 10px; padding: 0 .4rem; white-space: nowrap; }
    .hl-tekst { line-height: 1.6; }
    .hl-tekst h2 { font-size: 1.15rem; margin-top: 1.6rem; padding-bottom: .3rem; border-bottom: 2px solid #ffe0cc; }
    .hl-tekst h3 { font-size: 1rem; margin-top: 1.2rem; }
    .hl-tekst table { width: 100%; margin: .8rem 0; border-collapse: collapse; }
    .hl-tekst th, .hl-tekst td { border: 1px solid #e5e5e5; padding: .4rem .6rem; vertical-align: top; }
    .hl-tekst th { background: #f7f7f7; }
    .hl-tekst ol li, .hl-tekst ul li { margin-bottom: .25rem; }
    .hl-tekst code { background: #f3f3f3; padding: 0 .25rem; border-radius: 3px; }
    @media print { nav, .hl-boom-kolom, .hl-acties, footer { display: none !important; } .hl-lees-kolom { width: 100% !important; flex: 0 0 100% !important; max-width: 100% !important; } }
</style>
@endpush

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h3 class="mb-0"><i class="bi bi-journal-text text-boels"></i> Handleidingen</h3>
        <p class="text-muted small mb-0">Per applicatie een map met handleidingen per rol. Je ziet de apps waar je toegang toe hebt.</p>
    </div>
    <div class="btn-group hl-acties" role="group" aria-label="Rollen">
        <a href="{{ $gekozen ? route('handleidingen.show', [$gekozen['app'], $gekozen['doc']['slug']]) : route('handleidingen.index') }}"
           class="btn btn-sm {{ $alleRollen ? 'btn-outline-secondary' : 'btn-boels' }}"><i class="bi bi-person-check"></i> Mijn rollen</a>
        <a href="{{ ($gekozen ? route('handleidingen.show', [$gekozen['app'], $gekozen['doc']['slug']]) : route('handleidingen.index')) . '?alle=1' }}"
           class="btn btn-sm {{ $alleRollen ? 'btn-boels' : 'btn-outline-secondary' }}"><i class="bi bi-people"></i> Alle rollen</a>
    </div>
</div>

<div class="row g-4">
    {{-- Mappen --}}
    <div class="col-lg-4 col-xl-3 hl-boom-kolom">
        <div class="card shadow-sm p-2">
            <input type="search" id="hlZoek" class="form-control form-control-sm mb-2" placeholder="Zoek in de handleidingen…" autocomplete="off">
            <div class="hl-boom" id="hlBoom">
                @forelse($boom as $app)
                    @php
                        $open = ($gekozen && $gekozen['app'] === $app['slug']) || ! $gekozen;
                    @endphp
                    <div class="hl-app mb-1" data-app="{{ $app['slug'] }}">
                        <button type="button" data-bs-toggle="collapse" data-bs-target="#hlApp-{{ $app['slug'] }}" aria-expanded="{{ $open ? 'true' : 'false' }}">
                            <i class="bi {{ $open ? 'bi-folder2-open' : 'bi-folder2' }}"></i> {{ $app['titel'] }}
                            <span class="text-muted fw-normal small">({{ count($app['docs']) }})</span>
                        </button>
                        <div class="collapse hl-docs {{ $open ? 'show' : '' }}" id="hlApp-{{ $app['slug'] }}">
                            @foreach($app['docs'] as $d)
                                @php
                                    $actief = $gekozen && $gekozen['app'] === $app['slug'] && $gekozen['doc']['slug'] === $d['slug'];
                                    $url = route('handleidingen.show', [$app['slug'], $d['slug']]) . ($alleRollen ? '?alle=1' : '');
                                @endphp
                                <a href="{{ $url }}" class="{{ $actief ? 'actief' : '' }}"
                                   data-zoek="{{ mb_strtolower($app['titel'] . ' ' . $d['titel'] . ' ' . $d['samenvatting'] . ' ' . implode(' ', $d['rollen'])) }}">
                                    <i class="bi {{ $d['slug'] === '_app' ? 'bi-info-circle' : 'bi-file-earmark-text' }} mt-1"></i>
                                    <span class="flex-grow-1">
                                        {{ $d['slug'] === '_app' ? 'Over ' . $app['titel'] : $d['titel'] }}
                                        @if($d['vanMij'])
                                            <span class="hl-mijn ms-1">jouw rol</span>
                                        @endif
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="text-muted small p-2">Er zijn nog geen handleidingen voor jouw rollen. Probeer <strong>Alle rollen</strong>.</div>
                @endforelse
                <div class="text-muted small p-2 d-none" id="hlGeenTreffer">Niets gevonden.</div>
            </div>
        </div>
    </div>

    {{-- Lezen --}}
    <div class="col-lg-8 col-xl-9 hl-lees-kolom">
        @if($gekozen)
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                        <div>
                            <div class="text-muted small"><i class="bi bi-folder2-open"></i> {{ $gekozen['appTitel'] }}</div>
                            <h4 class="mb-1">{{ $gekozen['doc']['slug'] === '_app' ? 'Over ' . $gekozen['appTitel'] : $gekozen['doc']['titel'] }}</h4>
                            <div>
                                @foreach($gekozen['doc']['rollen'] as $r)
                                    <span class="badge text-bg-light border">{{ \App\Support\Handleidingen::rolLabel($r) }}</span>
                                @endforeach
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary hl-acties" onclick="window.print()"><i class="bi bi-printer"></i> Afdrukken</button>
                    </div>
                    @if($gekozen['doc']['samenvatting'] !== '')
                        <p class="lead fs-6 mt-3 mb-0">{{ $gekozen['doc']['samenvatting'] }}</p>
                    @endif
                    <div class="hl-tekst mt-3">{!! $gekozen['html'] !!}</div>
                </div>
            </div>
        @else
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h5><i class="bi bi-person-check text-boels"></i> {{ $alleRollen ? 'Alle handleidingen' : 'Handleidingen voor jouw rollen' }}</h5>
                    <p class="text-muted">Kies links een map en een handleiding. Handleidingen met <span class="hl-mijn">jouw rol</span> horen bij een rol die je in die app hebt.
                        Wil je weten wat een collega met een andere rol doet? Kies <strong>Alle rollen</strong>.</p>
                    <div class="row g-3">
                        @foreach($boom as $app)
                            <div class="col-md-6 col-xl-4">
                                <a href="{{ route('handleidingen.show', [$app['slug'], $app['docs'][0]['slug']]) . ($alleRollen ? '?alle=1' : '') }}" class="text-decoration-none">
                                    <div class="border rounded p-3 h-100">
                                        <div class="fw-semibold text-dark"><i class="bi bi-folder2 text-boels"></i> {{ $app['titel'] }}</div>
                                        @if($app['samenvatting'] !== '')
                                            <div class="small text-muted mt-1">{{ $app['samenvatting'] }}</div>
                                        @endif
                                        <div class="small mt-2 text-muted">{{ count($app['docs']) }} handleiding(en)</div>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var zoek = document.getElementById('hlZoek');
    if (!zoek) return;
    zoek.addEventListener('input', function () {
        var q = zoek.value.trim().toLowerCase(), treffers = 0;
        document.querySelectorAll('#hlBoom .hl-app').forEach(function (app) {
            var zichtbaar = 0;
            app.querySelectorAll('.hl-docs a').forEach(function (a) {
                var ok = q === '' || (a.getAttribute('data-zoek') || '').indexOf(q) !== -1;
                a.style.display = ok ? '' : 'none';
                if (ok) zichtbaar++;
            });
            app.style.display = zichtbaar ? '' : 'none';
            if (q !== '' && zichtbaar) app.querySelector('.hl-docs').classList.add('show');
            treffers += zichtbaar;
        });
        document.getElementById('hlGeenTreffer').classList.toggle('d-none', treffers > 0);
    });
})();
</script>
@endpush
