@php($priced = $offer['match'] ?? $offer['minima']->first())
<article class="trip-card">
    @include('catalog.card-image')
    @if($offer['transport'])<span class="sr-only">{{ $offer['transport'] }}</span>@endif
    <div class="card-copy">
        <div class="card-meta"><span>{{ $offer['record']->destination }}</span>@if($offer['duration_label'])<span>{{ $offer['duration_label'] }}</span>@endif</div>
        <h3><a class="card-link" href="{{ $offer['url'] }}">{{ $offer['title'] }}</a></h3>
        <p>{{ \Illuminate\Support\Str::limit($offer['record']->description, 170) }}</p>
        <div class="trip-facts">
            @if($offer['upcoming_label'])
                <div class="trip-card-date">
                    <span>{{ $offer['date_label'] }}</span>
                    <span class="trip-card-upcoming">{{ $offer['upcoming_label'] }}</span>
                </div>
            @else
                <span>{{ ! $offer['match'] && $offer['selectable']->count() > 1 ? $offer['selectable']->count().' termina' : $offer['date_label'] }}</span>
            @endif
            @if($offer['departure_place'])<span>Polazište: {{ $offer['departure_place'] }}</span>@endif
        </div>
        <div class="card-bottom">
            <div class="catalog-prices"><div class="price">
                @if($priced && $priced['price'] !== null)
                    @unless($offer['upcoming_label'])<small>Već od:</small>@endunless
                    @include('catalog.amount', ['amount' => $priced['price']])<span class="price-person">po osobi</span>
                @else
                    <strong class="amount-on-request">Cijena na upit</strong>
                @endif
                @if(($offer['match']['availability'] ?? null) === 'on_request')
                    <span class="availability-note">{{ $offer['match']['availability_label'] }}</span>
                @endif
            </div></div>
            @include('catalog.card-action')
        </div>
    </div>
</article>
