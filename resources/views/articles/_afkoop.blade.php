{{-- Afkoopprijs (Wim 11-12-2026): uit de afkooplijst, per subgroep --}}
@php($afkoop = $afkoop ?? [])
<div class="card mb-3 shadow-sm">
    <div class="card-header fw-bold"><i class="bi bi-cash-coin text-boels me-1"></i>Afkoopprijs</div>
    <div class="card-body py-2">
        @if(! empty($afkoop['gevonden']))
            @if($afkoop['op_aanvraag'] && $afkoop['afkoopprijs'] === null)
                <div class="fs-5 fw-bold">Op aanvraag</div>
            @else
                <div class="fs-4 fw-bold">€ {{ number_format((float) $afkoop['afkoopprijs'], 2, ',', '.') }}</div>
                @if($afkoop['op_aanvraag'])<div class="small text-muted">of op aanvraag</div>@endif
            @endif
            <div class="small text-muted">
                Subgroep {{ $afkoop['subgroep'] }}@if($afkoop['omschrijving']) · {{ $afkoop['omschrijving'] }}@endif
                @if($afkoop['lijst_bijgewerkt']) · lijst bijgewerkt {{ \Illuminate\Support\Carbon::parse($afkoop['lijst_bijgewerkt'])->format('d-m-Y') }}@endif
            </div>
        @else
            <div class="text-muted">Geen afkoopprijs bekend{{ ! empty($afkoop['subgroep']) ? ' voor subgroep '.$afkoop['subgroep'] : '' }}.</div>
        @endif
    </div>
</div>
