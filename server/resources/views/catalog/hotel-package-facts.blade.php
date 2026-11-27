@php
    $packageRecord = $package['record'];
    $facts = array_filter([
        $packageRecord->room_type,
        $packageRecord->board,
        $packageRecord->nights ? $packageRecord->nights.' '.($packageRecord->nights === 1 ? 'noćenje' : 'noćenja') : null,
    ], fn ($fact) => filled($fact));
@endphp
<span class="hotel-package-facts">
    <span class="hotel-package-name">{{ $packageRecord->name }}</span>
    @if($facts)<span class="hotel-package-description">{{ implode(' · ', $facts) }}</span>@endif
    <span class="hotel-package-price">
        @if($package['minimum'] !== null)
            @if($package['variable_price'])Od @elseif($package['has_unknown_price'])Poznata cijena: @endif
            @include('catalog.amount', ['amount' => $package['minimum']]) <span>{{ $package['basis_label'] }}</span>
        @elseif($package['selectable']->isNotEmpty())
            @include('catalog.amount', ['amount' => null])
        @else
            Trenutačno nema raspoloživih termina
        @endif
    </span>
    @if($package['minimum'] !== null && $package['has_unknown_price'])
        <span class="hotel-package-description">Ostale cijene na upit</span>
    @endif
</span>
