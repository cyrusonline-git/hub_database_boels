@if($p)
    <span class="badge text-bg-light border small" title="Afkoopprijs subgroep {{ $p->subgroup }}"><i class="bi bi-cash-coin text-boels"></i> afkoop {{ $p->price !== null ? '€ '.number_format((float) $p->price, 2, ',', '.') : 'op aanvraag' }}</span>
@endif
