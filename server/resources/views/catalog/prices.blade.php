<div class="catalog-prices">
    @if($offer['match'])
        <div class="price">@include('catalog.amount', ['amount' => $offer['match']['price']])
            <span class="price-person">{{ $offer['match']['basis_label'] }}</span>
            <span class="availability-note">{{ $offer['match']['availability_label'] }}</span>
        </div>
    @else
    @forelse($offer['minima'] as $minimum)
        <div class="price"><small>Već od</small>@include('catalog.amount', ['amount' => $minimum['price']])<span class="price-person">{{ $minimum['basis_label'] }}</span>
            @if($minimum['availability'] === 'on_request')<span class="availability-note">Raspoloživost na upit</span>@endif
        </div>
    @empty
        <p>{{ $offer['selectable']->isEmpty() ? 'Trenutačno nema aktualnih termina' : 'Cijena na upit' }}</p>
    @endforelse
    @endif
</div>
