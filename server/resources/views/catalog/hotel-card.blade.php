@php($hotel = $offer['record'])
<article class="trip-card hotel-card">
    @include('catalog.card-image')
    <div class="card-copy">
        <h3><a class="card-link" href="{{ $offer['url'] }}">{{ $offer['title'] }}</a></h3>
        <div class="hotel-card-facts">
            <span>{{ $hotel->destination }}</span>
            @if($hotel->stars)<span role="img" aria-label="Ocjena hotela: {{ $hotel->stars }} od 5 zvjezdica">{{ str_repeat('★', $hotel->stars) }}</span>@endif
            @foreach($hotel->amenities->sortBy('name')->take(2) as $amenity)<span>{{ $amenity->name }}</span>@endforeach
        </div>
        <div class="card-bottom">
            <span class="card-action" aria-hidden="true">Ponuda i detalji @include('catalog.icon', ['name' => 'right'])</span>
        </div>
    </div>
</article>
