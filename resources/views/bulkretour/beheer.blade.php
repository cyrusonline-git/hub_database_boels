@extends('bulkretour.layout')
@section('titel', 'Beheer')

@section('inhoud')
<h1 class="titel">Beheer</h1>
<p class="ondertitel">Artikellijst, mail en het overnemen van de oude app. <a href="{{ route('bulkretour.melden') }}">Terug naar melden</a></p>

<section class="sectie">
    <h2 class="sectie-kop">Mail</h2>
    <form method="POST" action="{{ route('bulkretour.beheer.instellingen') }}" class="groep">
        @csrf
        <label class="rij"><span class="rij-label">Binnendienst</span>
            <input type="text" name="mail_naar" class="veld" required maxlength="500" value="{{ old('mail_naar', $mailNaar) }}" placeholder="west.industrial@boels.nl"></label>
        <label class="rij"><span class="rij-label">Testfase</span>
            <span class="naam"><input type="checkbox" name="testfase" value="1" @checked($testfase)> Mail alleen naar de melder zelf (niet naar de binnendienst)</span></label>
        <label class="rij"><span class="rij-label">Mail uit</span>
            <span class="naam"><input type="checkbox" name="mail_uit" value="1" @checked($mailUit)> Niets versturen, alleen opslaan</span></label>
        <div class="knoprij"><button type="submit" class="knop knop-klein">Opslaan</button></div>
    </form>
    <p class="sectie-voet">Meerdere adressen scheiden met ;. Zet de testfase pas uit als de nieuwe app de oude vervangt.</p>
</section>

<section class="sectie">
    <h2 class="sectie-kop">Overnemen uit de oude app</h2>
    <div class="groep">
        @if($oud['gevonden'])
            <div class="rij"><span class="naam">Oude database gevonden
                <span class="sub">{{ $oud['artikelen'] }} artikelen ({{ $oud['actief'] }} actief) · {{ $oud['meldingen'] }} meldingen · {{ $oud['regels'] }} regels · laatste melding {{ ($oud['laatste'] ? \Illuminate\Support\Carbon::parse($oud['laatste'])->format('d-m-Y H:i') : '—') }}</span></span></div>
            <form method="POST" action="{{ route('bulkretour.beheer.import') }}" onsubmit="return confirm('Alle artikelen en meldingen in deze app vervangen door die van de oude app?');">
                @csrf
                <label class="rij"><span class="naam"><input type="checkbox" name="bevestig" value="1"> Ik begrijp dat de artikelen en meldingen in deze app worden vervangen (de oude app blijft ongewijzigd)</span></label>
                <div class="knoprij"><button type="submit" class="knop knop-klein">Overnemen</button></div>
            </form>
        @else
            <div class="leeg">De database van de oude app (bulkretour.sorai.nl/data/bulkretour.sqlite) is niet gevonden.</div>
        @endif
    </div>
    @if($importLaatst)
        <p class="sectie-voet">Laatst overgenomen: {{ ($importLaatst ? \Illuminate\Support\Carbon::parse($importLaatst)->format('d-m-Y H:i') : '—') }}.</p>
    @endif
</section>

<section class="sectie">
    <h2 class="sectie-kop">Artikellijst</h2>
    <div class="groep">
        @foreach($artikelen as $a)
            <div class="rij">
                <span class="naam" style="{{ $a->actief ? '' : 'opacity:.5' }}">{{ $a->naam }}
                    <span class="sub">{{ $a->categorie }}{{ $a->subgroep ? ' · subgroep '.$a->subgroep : '' }}
                        @if($a->toegevoegd_door && $a->toegevoegd_door !== 'startlijst')
                            · toegevoegd door {{ $a->toegevoegd_door }}
                        @endif
                        @if(! $a->actief)
                            · uit de lijst
                        @endif
                    </span>
                </span>
                <form method="POST" action="{{ route('bulkretour.beheer.artikel', $a) }}">
                    @csrf
                    <input type="hidden" name="actief" value="{{ $a->actief ? 0 : 1 }}">
                    @if($a->actief)
                        <button type="submit" class="knop knop-rood knop-klein" title="Uit de lijst halen">{{ \App\Services\Bulkretour\Icoon::ic('x') }} Uit lijst</button>
                    @else
                        <button type="submit" class="knop knop-zacht knop-klein" title="Weer in de lijst zetten">{{ \App\Services\Bulkretour\Icoon::ic('terug') }} Terugzetten</button>
                    @endif
                </form>
            </div>
        @endforeach
    </div>
</section>

<section class="sectie">
    <h2 class="sectie-kop">Mail per melding (laatste 10)</h2>
    <div class="groep">
        @forelse($mails as $mail)
            <div class="rij"><span class="naam">Melding #{{ $mail->id }} · {{ $mail->melder_naam }}{{ $mail->project ? ' · '.$mail->project : '' }}
                <span class="sub">{{ $mail->created_at?->format('d-m-Y H:i') }} · naar {{ $mail->mail_naar ?: '—' }} ·
                    @if($mail->mail_verstuurd)
                        <span class="groen">verstuurd</span>
                    @else
                        <span class="rood">niet verstuurd{{ $mail->mail_fout ? ': '.$mail->mail_fout : '' }}</span>
                    @endif
                </span></span></div>
        @empty
            <div class="leeg">Nog geen meldingen.</div>
        @endforelse
    </div>
</section>
@endsection
