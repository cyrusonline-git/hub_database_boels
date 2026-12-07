<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f5f5f7">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='12' fill='%23FF6600'/%3E%3Ctext x='32' y='46' font-family='Arial Black,Arial' font-size='40' font-weight='900' fill='%23fff' text-anchor='middle'%3EB%3C/text%3E%3C/svg%3E">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/bulkretour.css') }}?v={{ @filemtime(public_path('css/bulkretour.css')) }}">
    <title>@yield('titel', 'Bulkretour') — Boels Industrial</title>
</head>
<body>
<header class="balk" id="balk">
    <div class="balk-in">
        <a href="{{ route('bulkretour.melden') }}"><img src="{{ asset('images/bulkretour/logo.png') }}" alt="Boels Industrial"></a>
        <span class="app">Bulkretour</span>
        <span class="rechts">
            <span class="wie-naam">{{ auth()->user()->name }}</span>
            @if($magBeheer ?? false)
                <a href="{{ route('bulkretour.beheer') }}">Beheer</a>
            @endif
            <a href="{{ route('launcher') }}">CORE</a>
            <a href="{{ route('logout.get') }}">Uitloggen</a>
        </span>
    </div>
</header>

<main class="pagina">
    @if(\App\Services\Bulkretour\Melder::testfase())
        <div class="banner let-op" role="status">{{ \App\Services\Bulkretour\Icoon::ic('let-op') }}
            <p><strong>Testfase nieuwe app.</strong> Meldingen worden opgeslagen, maar de mail gaat alleen naar jezelf, niet naar de binnendienst.</p></div>
    @endif
    @if(session('status'))
        <div class="banner ok" role="status">{{ \App\Services\Bulkretour\Icoon::ic('check') }}<p>{{ session('status') }}</p></div>
    @endif
    @if($errors->any())
        <div class="banner fout" role="alert">{{ \App\Services\Bulkretour\Icoon::ic('let-op') }}<p>{{ $errors->first() }}</p></div>
    @endif
    @yield('inhoud')
</main>

<script>
(function () {
    // Bovenbalk: scheidingslijn pas tonen als er inhoud onder schuift
    var balk = document.getElementById('balk');
    function scroll() { balk.classList.toggle('gescrold', window.scrollY > 4); }
    window.addEventListener('scroll', scroll, { passive: true }); scroll();

    // Uitklappen: altijd vanaf de huidige hoogte animeren, dus halverwege terugklikken loopt vloeiend terug
    function zet(knop, open) {
        var paneel = document.getElementById(knop.getAttribute('aria-controls'));
        var van = paneel.getBoundingClientRect().height;
        knop.setAttribute('aria-expanded', open ? 'true' : 'false');
        paneel.style.height = van + 'px';
        paneel.offsetHeight;
        paneel.style.height = (open ? paneel.scrollHeight : 0) + 'px';
        paneel.dataset.open = open ? '1' : '';
    }
    document.querySelectorAll('.uitklap').forEach(function (knop) {
        var paneel = document.getElementById(knop.getAttribute('aria-controls'));
        paneel.addEventListener('transitionend', function (e) {
            if (e.propertyName === 'height' && paneel.dataset.open) paneel.style.height = 'auto';
        });
        if (knop.getAttribute('aria-expanded') === 'true') { paneel.style.height = 'auto'; paneel.dataset.open = '1'; }
        knop.addEventListener('click', function () { zet(knop, knop.getAttribute('aria-expanded') !== 'true'); });
    });
})();
</script>
@stack('scripts')
</body>
</html>
