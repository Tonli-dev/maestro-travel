@php
    $images = $offer['images'];
    $title = $offer['title'];
@endphp
<div class="{{ $galleryType }}-media" @if($images) data-offer-gallery @endif>
    <figure @class([$galleryType.'-photo', 'trip-photo--empty' => $galleryType === 'trip' && ! $images])>
        @if($images)
            <a class="offer-cover-link" data-gallery-photo href="{{ $images[0] }}" target="_blank" rel="noopener noreferrer" aria-label="Otvori fotografiju 1: {{ $title }}">
                <img data-catalog-image src="{{ $images[0] }}" alt="{{ $title }}" width="850" height="650" fetchpriority="high">
                <span class="offer-cover-icon" aria-hidden="true">@include('catalog.icon', ['name' => 'diagonal'])</span>
            </a>
        @else
            @include('catalog.image-placeholder', ['label' => $title])
        @endif
    </figure>
    @if($galleryType === 'trip' && in_array('showcase/zagreb-advent.webp', $offer['record']->images ?? [], true))
        <small>Fotografija Zagreba: <a href="https://commons.wikimedia.org/wiki/File:Christmas_Market_in_Zagreb3.JPG">Croq</a> · <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a> (smanjena, WebP).</small>
    @endif
    @if(count($images) > 1)
        <div class="{{ $galleryType }}-gallery" role="group" aria-label="Galerija fotografija">
            @foreach(array_slice($images, 1) as $image)
                <a data-gallery-photo href="{{ $image }}" target="_blank" rel="noopener noreferrer" aria-label="Otvori fotografiju {{ $loop->iteration + 1 }}: {{ $title }}">
                    <img data-catalog-image src="{{ $image }}" alt="{{ $title }} — fotografija {{ $loop->iteration + 1 }}" width="180" height="120" loading="lazy">
                </a>
            @endforeach
        </div>
    @endif
    @if($images)
        <dialog class="offer-gallery-dialog" aria-labelledby="offer-gallery-title" aria-describedby="offer-gallery-count">
            <div class="offer-gallery-toolbar">
                <h2 id="offer-gallery-title">{{ $title }}</h2>
                <button type="button" class="offer-gallery-control" data-gallery-close autofocus>Zatvori @include('catalog.icon', ['name' => 'close'])</button>
            </div>
            <div class="offer-gallery-stage" data-gallery-stage>
                <div class="offer-gallery-slide" data-gallery-slide></div>
                <p class="offer-gallery-error" data-gallery-error role="status" hidden>Fotografija trenutačno nije dostupna.</p>
            </div>
            <div class="offer-gallery-navigation">
                @if(count($images) > 1)
                    <button type="button" class="offer-gallery-control" data-gallery-step="-1" aria-label="Prethodna fotografija">@include('catalog.icon', ['name' => 'left'])</button>
                @endif
                <p id="offer-gallery-count" data-gallery-count role="status" aria-atomic="true"></p>
                @if(count($images) > 1)
                    <button type="button" class="offer-gallery-control" data-gallery-step="1" aria-label="Sljedeća fotografija">@include('catalog.icon', ['name' => 'right'])</button>
                @endif
            </div>
        </dialog>
    @endif
</div>
