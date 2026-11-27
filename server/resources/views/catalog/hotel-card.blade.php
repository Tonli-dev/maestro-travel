@php
    $hotel = $offer['record'];
    $stay = $offer['match'];
    $startingPriceLabels = [
        'person_night' => 'noćenje po osobi',
        'person_package' => 'paket po osobi',
        'room_package' => 'paket po sobi',
        'room_night' => 'noć',
    ];
    $priced = $stay;
    if (! $priced) {
        $minima = $offer['minima']->keyBy('basis');
        foreach ($startingPriceLabels as $basis => $label) {
            if ($priced = $minima->get($basis)) {
                break;
            }
        }
    }
@endphp
<article class="trip-card hotel-card">
    @include('catalog.card-image')
    <div class="card-copy">
        <h3><a class="card-link" href="{{ $offer['url'] }}">{{ $offer['title'] }}</a></h3>
        <div class="hotel-card-facts">
            <span>{{ $hotel->destination }}</span>
            @if($hotel->stars)<span role="img" aria-label="Ocjena hotela: {{ $hotel->stars }} od 5 zvjezdica">{{ str_repeat('★', $hotel->stars) }}</span>@endif
            @foreach($hotel->amenities->sortBy('name')->take(2) as $amenity)<span>{{ $amenity->name }}</span>@endforeach
        </div>
        <div class="hotel-card-stay">
            <span>{{ $offer['date_label'] }}</span>
            @if($stay)
                <span>{{ $stay['package']->name }}@if($stay['package']->board) · {{ $stay['package']->board }}@endif</span>
            @endif
        </div>
        <div class="card-bottom">
            <div class="catalog-prices">
                <div class="price">
                    @if(($priced['price'] ?? null) !== null)
                        @unless($stay)<small>Već od:</small>@endunless
                        @include('catalog.amount', ['amount' => $priced['price']])
                        <span class="price-person">{{ $stay ? $stay['basis_label'] : $startingPriceLabels[$priced['basis']] }}</span>
                    @else
                        <strong class="amount-on-request">Na upit</strong>
                    @endif
                    @if($stay || ($priced['availability'] ?? null) === 'on_request')
                        <span class="availability-note">{{ $priced['availability_label'] }}</span>
                    @endif
                </div>
            </div>
            @include('catalog.card-action')
        </div>
    </div>
</article>
