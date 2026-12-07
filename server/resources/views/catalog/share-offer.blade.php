@php
    $shareParameters = [$offer['record']->slug];
    if ($selected ?? null) {
        $shareParameters['departure'] = $selected['id'];
    }
    $shareUrl = route($offer['type'] === 'hotel' ? 'hotels.show' : 'trips.show', $shareParameters);
    $shareText = $offer['title'];
    if ($selected ?? null) $shareText .= ' · '.$selected['starts_at']->format('d.m.Y.').' – '.$selected['ends_at']->format('d.m.Y.');
@endphp
<div class="share-offer" data-share-offer data-share-title="{{ $offer['title'] }}" data-share-text="{{ $shareText }}" data-share-url="{{ $shareUrl }}">
    <button type="button" class="btn secondary share-offer-button" data-share-button hidden>
        @include('catalog.icon', ['name' => 'share']) Podijeli
    </button>
    <details data-share-fallback>
        <summary class="btn secondary share-offer-button">@include('catalog.icon', ['name' => 'share']) Podijeli</summary>
        <div class="share-offer-content">
            <label for="share-offer-url">Poveznica za kopiranje</label>
            <input id="share-offer-url" type="text" value="{{ $shareUrl }}" readonly>
        </div>
    </details>
    <p class="share-offer-status" data-share-status role="status"></p>
</div>
