<section class="container recommendations" id="preporuka" aria-labelledby="recommendations-heading">
    <h2 id="recommendations-heading">Naša preporuka</h2>
    <div class="cards">
        @forelse($recommendations as $offer)
            @if($offer['type'] === 'hotel')
                @include('catalog.hotel-card')
            @else
                @include('catalog.trip-card')
            @endif
        @empty
            <p>Trenutačno nema izdvojenih preporuka.</p>
        @endforelse
    </div>
</section>
