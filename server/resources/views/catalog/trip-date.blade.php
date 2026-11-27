@php
    $isSelected = $selected['id'] === $option['id'];
    $lowest = $comparePrices && $option['selectable'] && $option['price'] === $minimum['price'];
    $label = $option['starts_at']->format('d.m.Y.').' do '.$option['ends_at']->format('d.m.Y.').', '.$option['duration_label'];
    if ($option['departure_place']) {
        $label .= ', polazak: '.$option['departure_place'];
    }
    $label .= '. '.$option['availability_label'].'.';
    if ($option['selectable']) {
        $label .= ' '.$option['price_label'].' '.$option['basis_label'].'.';
    }
    if ($lowest) {
        $label .= ' Najniža cijena.';
    }
@endphp
<form class="trip-option-form" data-term-form method="get" action="{{ url()->current() }}#termini">
    @include('catalog.detail-query', ['query' => ['departure' => $option['id']]])
    <button class="trip-date-choice" type="submit" role="radio" aria-checked="{{ $isSelected ? 'true' : 'false' }}" data-term-id="{{ $option['id'] }}" @disabled(!$option['selectable']) aria-label="{{ $label }}">
        <span class="trip-option-mark">@include('catalog.icon', ['name' => 'check'])</span>
        <span class="trip-date-copy">
            <span>{{ $option['range_label'] }}@if($option['starts_at']->year === $option['ends_at']->year) <small>{{ $option['starts_at']->year }}.</small>@endif</span>
            <small>{{ $option['duration_label'] }}@if($option['departure_place']) · {{ $option['departure_place'] }}@endif</small>
            @if($option['selectable'])<small>{{ $option['availability_label'] }}</small>@endif
        </span>
        <span class="trip-date-price">
            @if($option['selectable'])
                @include('catalog.amount', ['amount' => $option['price']])
                <small>{{ $option['basis_label'] }}</small>
                @if($lowest)<span class="trip-lowest-price">Najniža cijena</span>@endif
            @else
                <span>{{ $option['availability_label'] }}</span>
            @endif
        </span>
    </button>
</form>
