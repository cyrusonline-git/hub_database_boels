@extends('bulkretour.layout')
@section('titel', 'Bulk retour melden')

@section('inhoud')
<h1 class="titel">Bulk retour melden</h1>
<p class="ondertitel">Tik bij alles wat retour komt het aantal aan. De rest laat je leeg.</p>

@if(session('ok') === '1')
    <div class="banner ok" role="status">{{ \App\Services\Bulkretour\Icoon::ic('check') }}
        <p><strong>Verzonden.</strong> {{ $testfase ? 'Testfase: de mail is naar jezelf gestuurd' : 'De binnendienst ('.implode(', ', $naar).') heeft je melding ontvangen' }}.</p></div>
@elseif(session('ok'))
    <div class="banner let-op" role="status">{{ \App\Services\Bulkretour\Icoon::ic('let-op') }}
        <p>De melding is opgeslagen, maar de mail kon niet verstuurd worden. Meld het even bij de beheerder.</p></div>
@elseif(session('toegevoegd'))
    <div class="banner ok" role="status">{{ \App\Services\Bulkretour\Icoon::ic('check') }}
        <p><strong>{{ session('toegevoegd') }}</strong> staat nu in de lijst. Vul het aantal in en verzend.</p></div>
@endif

<form method="POST" action="{{ route('bulkretour.verzenden') }}" id="meldForm">
    @csrf

    <section class="sectie">
        <h2 class="sectie-kop">Project</h2>
        <div class="groep">
            <label class="rij">
                <input type="text" name="project" class="veld" maxlength="120" value="{{ old('project') }}" placeholder="Projectnaam of contractnummer (optioneel)" autocomplete="off">
            </label>
        </div>
    </section>

    @foreach(\App\Models\Bulkretour\Artikel::CATEGORIEEN as $cat => $titel)
        @if(! empty($perCategorie[$cat]))
        <section class="sectie">
            <h2 class="sectie-kop">{{ $titel }}</h2>
            <div class="groep">
                @foreach($perCategorie[$cat] as $a)
                    <div class="rij artikel">
                        <span class="naam">
                            {{ $a->naam }}
                            @if($a->subgroep)
                                <span class="sub">Subgroep {{ $a->subgroep }}</span>
                            @endif
                        </span>
                        <span class="teller">
                            <button type="button" class="min" aria-label="Eén minder" disabled>{{ \App\Services\Bulkretour\Icoon::ic('min') }}</button>
                            <input type="number" name="aantal[{{ $a->id }}]" value="{{ old('aantal.'.$a->id) }}" min="0" max="99999" step="1" inputmode="numeric" placeholder="0" aria-label="Aantal {{ $a->naam }}">
                            <button type="button" class="plus" aria-label="Eén meer">{{ \App\Services\Bulkretour\Icoon::ic('plus') }}</button>
                        </span>
                    </div>
                @endforeach
            </div>
        </section>
        @endif
    @endforeach

    <section class="sectie">
        <h2 class="sectie-kop">Overig</h2>
        <div class="groep">
            <div class="rij artikel" id="overigRij">
                <span class="naam"><input type="text" name="overig_naam" class="veld" maxlength="200" value="{{ old('overig_naam') }}" placeholder="Iets wat niet in de lijst staat" autocomplete="off"></span>
                <span class="teller">
                    <button type="button" class="min" aria-label="Eén minder" disabled>{{ \App\Services\Bulkretour\Icoon::ic('min') }}</button>
                    <input type="number" name="overig_aantal" value="{{ old('overig_aantal') }}" min="0" max="99999" step="1" inputmode="numeric" placeholder="0" aria-label="Aantal overig">
                    <button type="button" class="plus" aria-label="Eén meer">{{ \App\Services\Bulkretour\Icoon::ic('plus') }}</button>
                </span>
            </div>
        </div>
    </section>

    <section class="sectie">
        <h2 class="sectie-kop">Opmerking</h2>
        <div class="groep">
            <label class="rij">
                <textarea name="opmerking" class="veld" rows="2" maxlength="2000" placeholder="Bijv. staat klaar op de kade, beschadigd (optioneel)">{{ old('opmerking') }}</textarea>
            </label>
        </div>
        <p class="sectie-voet">
            @if($testfase)
                Testfase: de melding gaat per mail naar jezelf ({{ implode(', ', $naar) ?: 'geen e-mailadres bekend' }}).
            @else
                De melding gaat per mail naar {{ implode(', ', $naar) }}, met jouw naam als afzender.
            @endif
        </p>
    </section>

    <div class="verzendbalk">
        <div class="verzendbalk-in">
            <div class="samenvatting" aria-live="polite">
                <strong id="samenTitel">Nog niets ingevuld</strong>
                <span id="samenSub">Tik op + bij een artikel</span>
            </div>
            <button type="submit" class="knop">{{ \App\Services\Bulkretour\Icoon::ic('stuur') }} Verzenden</button>
        </div>
    </div>
</form>

<section class="sectie">
    <div class="groep">
        <button type="button" class="rij uitklap" aria-expanded="{{ session('toegevoegd') || session('open') === 'nieuwBulk' || $errors->has('nieuw_naam') ? 'true' : 'false' }}" aria-controls="nieuwBulk">
            <span class="naam">Nieuwe bulk opvoeren<span class="sub">Staat een artikel niet in de lijst? Voeg het toe voor iedereen.</span></span>
            <span class="pijl">{{ \App\Services\Bulkretour\Icoon::ic('chevron') }}</span>
        </button>
        <div class="inhoud" id="nieuwBulk">
            <form method="POST" action="{{ route('bulkretour.artikel.nieuw') }}" class="inhoud-in">
                @csrf
                <label class="rij"><span class="rij-label">Omschrijving</span>
                    <input type="text" name="nieuw_naam" class="veld" required maxlength="150" value="{{ old('nieuw_naam') }}" placeholder="Bijv. Rijplaat kunststof"></label>
                <label class="rij"><span class="rij-label">Subgroep</span>
                    <input type="text" name="nieuw_subgroep" class="veld" maxlength="30" value="{{ old('nieuw_subgroep') }}" placeholder="Optioneel, bijv. 81942"></label>
                <label class="rij"><span class="rij-label">Lijst</span>
                    <select name="nieuw_categorie" class="veld">
                        @foreach(\App\Models\Bulkretour\Artikel::CATEGORIEEN as $cat => $titel)
                            <option value="{{ $cat }}" @selected(old('nieuw_categorie') === $cat)>{{ $cat }}</option>
                        @endforeach
                    </select></label>
                <div class="knoprij"><button type="submit" class="knop knop-zacht knop-klein">{{ \App\Services\Bulkretour\Icoon::ic('plus') }} Toevoegen</button></div>
            </form>
        </div>
    </div>
</section>

<section class="sectie">
    <div class="kop-met-keuze">
        <h2 class="sectie-kop">Laatste meldingen</h2>
        <nav class="segment" aria-label="Welke meldingen">
            <a href="{{ route('bulkretour.melden') }}" class="{{ $alleenMijn ? '' : 'actief' }}">Alle</a>
            <a href="{{ route('bulkretour.melden', ['mijn' => 1]) }}" class="{{ $alleenMijn ? 'actief' : '' }}">Mijn meldingen</a>
        </nav>
    </div>
    <div class="groep">
        @forelse($meldingen as $m)
            <div class="melding">
                <button type="button" class="rij uitklap" aria-expanded="false" aria-controls="melding-{{ $m->id }}">
                    <span class="naam">
                        <span class="wie">{{ $m->melder_naam }}</span>
                        @if($m->project)
                            <span class="wat"> · {{ $m->project }}</span>
                        @endif
                        <span class="sub"><span class="pil">{{ $m->regels_count }} {{ $m->regels_count === 1 ? 'regel' : 'regels' }} · {{ (int) $m->stuks }} stuks</span></span>
                    </span>
                    <span class="wanneer">{{ ($m->created_at ? \Illuminate\Support\Carbon::parse($m->created_at)->format('d-m-Y H:i') : '—') }}</span>
                    <span class="pijl">{{ \App\Services\Bulkretour\Icoon::ic('chevron') }}</span>
                </button>
                <div class="inhoud" id="melding-{{ $m->id }}">
                    <div class="detail">
                        <div class="meta">
                            Melding #{{ $m->id }} · {{ $m->melder_naam }}
                            @if($m->melder_email)
                                ({{ $m->melder_email }})
                            @endif
                            ·
                            @if($m->mail_verstuurd)
                                <span class="groen">mail verstuurd</span>
                            @else
                                <span class="rood">mail niet verstuurd</span>
                            @endif
                        </div>
                        @if($m->regels->isNotEmpty())
                            <table>
                                <thead><tr><th>Artikel</th><th>Subgroep</th><th class="aantal">Aantal</th></tr></thead>
                                <tbody>
                                @foreach($m->regels as $r)
                                    <tr>
                                        <td>{{ $r->artikel_naam }}
                                            @if($r->is_overig)
                                                <span class="pil grijs">overig</span>
                                            @endif
                                        </td>
                                        <td>{{ $r->subgroep }}</td>
                                        <td class="aantal">{{ $r->aantal }}×</td>
                                    </tr>
                                @endforeach
                                </tbody>
                                <tfoot><tr><td colspan="2">Totaal</td><td class="aantal">{{ (int) $m->stuks }}×</td></tr></tfoot>
                            </table>
                        @else
                            <p class="meta">Geen regels gevonden bij deze melding.</p>
                        @endif
                        @if($m->opmerking)
                            <div class="meta" style="margin:.6rem 0 0;color:var(--tekst)"><strong>Opmerking:</strong> {!! nl2br(e($m->opmerking)) !!}</div>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="leeg">{{ $alleenMijn ? 'Je hebt nog geen bulkretour gemeld.' : 'Er zijn nog geen meldingen.' }}</div>
        @endforelse
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    // Tellers: − / + reageren al bij het indrukken; vasthouden = doortellen
    var titel = document.getElementById('samenTitel'), sub = document.getElementById('samenSub');
    function waarde(inp) { var n = parseInt(inp.value, 10); return isNaN(n) || n < 0 ? 0 : n; }
    function bijwerken() {
        var regels = 0, stuks = 0;
        document.querySelectorAll('.rij.artikel').forEach(function (rij) {
            var inp = rij.querySelector('.teller input'), n = waarde(inp);
            rij.classList.toggle('heeft-aantal', n > 0);
            rij.querySelector('.min').disabled = n === 0;
            if (n > 0) { regels++; stuks += n; }
        });
        if (regels === 0) {
            titel.textContent = 'Nog niets ingevuld';
            sub.textContent = 'Tik op + bij een artikel';
        } else {
            titel.textContent = '';
            var tel = document.createElement('span'); tel.className = 'tel'; tel.textContent = regels;
            titel.append(tel, ' artikel' + (regels === 1 ? '' : 'en'));
            sub.textContent = stuks + ' stuks retour';
            tel.classList.add('tik');
            requestAnimationFrame(function () { requestAnimationFrame(function () { tel.classList.remove('tik'); }); });
        }
    }
    function stap(knop) {
        var inp = knop.parentNode.querySelector('input');
        inp.value = Math.max(0, waarde(inp) + (knop.classList.contains('plus') ? 1 : -1)) || '';
        bijwerken();
    }
    document.querySelectorAll('.teller button').forEach(function (knop) {
        var wacht = null, herhaal = null;
        function stop() { clearTimeout(wacht); clearInterval(herhaal); knop.classList.remove('ingedrukt'); }
        knop.addEventListener('pointerdown', function (e) {
            if (e.button !== 0 || knop.disabled) return;
            e.preventDefault();
            knop.classList.add('ingedrukt');
            stap(knop);
            wacht = setTimeout(function () {
                herhaal = setInterval(function () { if (knop.disabled) return stop(); stap(knop); }, 90);
            }, 420);
        });
        ['pointerup', 'pointerleave', 'pointercancel'].forEach(function (ev) { knop.addEventListener(ev, stop); });
        knop.addEventListener('click', function (e) { if (e.detail === 0) stap(knop); });
    });
    document.querySelectorAll('.teller input').forEach(function (inp) { inp.addEventListener('input', bijwerken); });
    bijwerken();

    // Niet twee keer verzenden bij een dubbele tik
    document.getElementById('meldForm').addEventListener('submit', function (e) {
        var k = this.querySelector('button[type=submit]');
        if (k.dataset.bezig) { e.preventDefault(); return; }
        k.dataset.bezig = '1'; k.style.opacity = '.6';
    });
})();
</script>
@endpush
