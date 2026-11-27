<div class="card-image" aria-hidden="true">
    @if($offer['images'])
        <img data-catalog-image src="{{ $offer['images'][0] }}" alt="" width="600" height="450" loading="lazy">
    @else
        @include('catalog.image-placeholder', ['label' => $offer['title']])
    @endif
    @if($offer['transport'])<span class="tag">{{ $offer['transport'] }}</span>@endif
    <span class="card-image-arrow">@include('catalog.icon', ['name' => 'diagonal'])</span>
</div>
