@extends('catalog.layout')
@section('title', $offer['title'].' — Maestro Travel')
@section('description', \Illuminate\Support\Str::limit($offer['record']->description ?: $offer['title'], 160))
@section('canonical', route('hotels.show', $offer['record']->slug))
@if(! empty($offer['images']))
@section('share_image', $offer['images'][0])
@endif
@section('content')
@php
    $record = $offer['record'];
    $amenities = $record->labels->where('kind', 'amenity')->sortBy('name');
    $choosePackage = $packages->count() > 1;
@endphp
@if($preview)
<aside class="preview-banner" aria-label="Privatni pregled">
    <div class="container"><strong>Privatni pregled</strong> · {{ \App\Filament\Resources\CatalogFields::STATUSES[$record->status] ?? $record->status }}
        <p>Prikazuje posljednje spremljene podatke. Otvaranje pregleda ne sprema promjene iz obrasca.</p>
        @if($record->status !== 'published')<p>Ponuda nije u javnom katalogu jer nema status Objavljeno.</p>@endif
        @if($offer['selectable']->isEmpty())<p>Ponuda nije u javnom katalogu jer nema budućih nepopunjenih termina.</p>@endif
        <a href="{{ \App\Support\CatalogAdminActions::editUrl($record) }}">Natrag na uređivanje</a>
        @if($record->status === 'published') · <a href="{{ $offer['url'] }}" target="_blank" rel="noopener">Otvori javnu ponudu</a>@endif
    </div>
</aside>
@endif
<div class="container detail catalog-detail hotel-detail hotel-layout" data-hotel-detail data-selection-announcement="{{ $selectionAnnouncement }}">
    @include('catalog.back-to-results', ['fallbackLabel' => 'Sve hotelske ponude'])
    <header class="hotel-heading">
        <h1>{{ $offer['title'] }}</h1>
        <div class="hotel-meta">
            @if($record->stars)<span class="hotel-stars" aria-label="{{ $record->stars }} {{ $record->stars === 1 ? 'zvjezdica' : ($record->stars < 5 ? 'zvjezdice' : 'zvjezdica') }}">{{ str_repeat('★', $record->stars) }}</span>@endif
            <span>{{ $record->destination }}</span>
        </div>
        <section class="hotel-offer-summary" aria-label="Odabrana ponuda">
            @if($activePackage)<p class="hotel-summary-package">{{ $activePackage['record']->name }}</p>@endif
            @if($selected)
                <p class="hotel-summary-dates">{{ $selected['starts_at']->format('d.m.Y.') }} – {{ $selected['ends_at']->format('d.m.Y.') }}</p>
                <p class="hotel-summary-price">@include('catalog.amount', ['amount' => $selected['price']]) <span>{{ $selected['basis_label'] }}</span></p>
                <p class="hotel-summary-availability">{{ $selected['availability_label'] }}</p>
            @else
                <p>{{ $activePackage ? 'Trenutačno nema raspoloživih termina za ovaj odabir.' : 'Trenutačno nema aktualnih paketa.' }}</p>
            @endif
            <div class="hotel-summary-links">
                @if($choosePackage)
                    <a href="#paketi">Paketi i termini</a>
                @elseif($activePackage && ($availableCount > 1 || $showMonthFilter))
                    <a href="#termini">Termini boravka</a>
                @endif
                <a href="#upit">Vaš upit</a>
            </div>
        </section>
        @if(filled($record->address))
            <div class="hotel-address">
                <span>{{ $record->address }}</span>
                @include('catalog.map-link', ['mapAddress' => implode(', ', array_filter([$record->address, $record->destination, $record->country?->name])), 'mapLabel' => $record->name])
            </div>
        @endif
    </header>
    <div class="hotel-overview">
        <div class="hotel-property">
            @include('catalog.offer-gallery', ['galleryType' => 'hotel'])
            @if($amenities->isNotEmpty())
                <div class="hotel-amenities"><strong>Sadržaji</strong>
                    <ul>@foreach($amenities as $amenity)<li>@include('catalog.icon', ['name' => 'check']){{ $amenity->name }}</li>@endforeach</ul>
                </div>
            @endif
            @if(filled($record->description))
                <details class="hotel-about"><summary>O hotelu</summary><p>{{ $record->description }}</p></details>
            @endif
        </div>
        <section class="hotel-package-panel" id="paketi" aria-labelledby="hotel-package-heading">
            <h2 id="hotel-package-heading">{{ $choosePackage ? 'Odaberite paket' : 'Paket' }}</h2>
            @if($packages->isEmpty())
                <p class="notice">Trenutačno nema aktualnih paketa. Za više informacija javite se agenciji.</p>
            @elseif($choosePackage)
                <div class="hotel-package-options" data-hotel-options role="radiogroup" aria-labelledby="hotel-package-heading">
                    @foreach($packages as $package)
                        <form class="hotel-option-form" data-term-form method="get" action="{{ url()->current() }}#paketi">
                            @include('catalog.detail-query', ['query' => $package['query']])
                            <button class="hotel-package-choice" type="submit" role="radio" aria-checked="{{ $activePackage['record']->is($package['record']) ? 'true' : 'false' }}" data-term-id="hotel-package-{{ $package['record']->id }}">
                                <span class="hotel-option-mark">@include('catalog.icon', ['name' => 'check'])</span>
                                @include('catalog.hotel-package-facts')
                            </button>
                        </form>
                    @endforeach
                </div>
            @else
                <div class="hotel-package-static">@include('catalog.hotel-package-facts', ['package' => $activePackage])</div>
            @endif
        </section>
    </div>
    <div class="hotel-selection">
        <section class="hotel-dates" id="termini" data-hotel-dates aria-labelledby="hotel-date-heading">
            <div class="hotel-section-heading"><h2 id="hotel-date-heading" tabindex="-1">{{ $availableCount > 1 ? 'Odaberite termin' : ($availableCount === 1 ? 'Termin boravka' : 'Termini boravka') }}</h2>@if($yearLabel)<span>{{ $yearLabel }}</span>@endif</div>
            @if($availableCount > 1)<p class="hotel-date-help">Datumi označavaju fiksni dolazak i odlazak.</p>@endif
            @if($hotelNotice)<p class="notice hotel-selection-notice">{{ $hotelNotice }}</p>@endif
            @if($showMonthFilter)
            <form class="hotel-month-form" data-term-form method="get" action="{{ url()->current() }}#termini">
                @include('catalog.detail-query', ['query' => \Illuminate\Support\Arr::except($hotelQuery, ['month'])])
                <div class="hotel-month-field"><label for="hotel-month">Mjesec boravka</label><select id="hotel-month" name="month" data-hotel-auto-submit data-term-id="hotel-month"><option value="all" @selected($month === null)>Svi mjeseci</option>@foreach($months as $key => $label)<option value="{{ $key }}" @selected($month === $key)>{{ $label }}</option>@endforeach</select></div>
                <button class="btn secondary hotel-control-submit" type="submit">Prikaži termine</button>
            </form>
            @endif
            @if($availableCount === 0)
                <div class="hotel-empty"><p>{{ ! $activePackage ? 'Trenutačno nema aktualnih termina.' : ($month ? 'Trenutačno nema aktualnih termina u odabranom mjesecu.' : 'Trenutačno nema aktualnih termina za ovaj paket.') }}</p>
                    <p>@if($showMonthFilter)Pokušajte odabrati drugi mjesec. @elseif($choosePackage)Pokušajte odabrati drugi paket. @endif Za alternativne termine javite se agenciji.</p>
                </div>
            @elseif($availableCount === 1)
                <div class="hotel-stay-static" data-hotel-fixed-stay>
                    <p>{{ $selected['starts_at']->format('d.m.Y.') }} – {{ $selected['ends_at']->format('d.m.Y.') }}</p>
                    <p>@include('catalog.amount', ['amount' => $selected['price']]) <span>{{ $selected['basis_label'] }}</span></p>
                    <p>{{ $selected['availability_label'] }}</p>
                </div>
            @else
                <p class="hotel-date-count">{{ $availableCount }} {{ in_array($availableCount % 100, [11, 12, 13, 14]) || !in_array($availableCount % 10, [1, 2, 3, 4]) ? 'raspoloživih termina' : ($availableCount % 10 === 1 ? 'raspoloživ termin' : 'raspoloživa termina') }}</p>
                <div class="hotel-date-options hotel-available-options" data-hotel-options role="radiogroup" aria-labelledby="hotel-date-heading">
                    @foreach($visibleOptions as $option)@include('catalog.hotel-date')@endforeach
                </div>
            @endif
            @if($soldOut->isNotEmpty())
            <form data-term-form class="hotel-sold-out-form" method="get" action="{{ url()->current() }}#termini">
                @include('catalog.detail-query', ['query' => \Illuminate\Support\Arr::except($hotelQuery, ['sold_out'])])
                <label><input type="checkbox" name="sold_out" value="1" data-hotel-auto-submit data-term-id="hotel-sold-out" @checked($showSoldOut) aria-controls="hotel-sold-out-options"> Prikaži popunjene termine ({{ $soldOut->count() }})</label>
                <button class="btn secondary hotel-control-submit" type="submit">Prikaži odabir</button>
            </form>
            <ul class="hotel-sold-out-options" id="hotel-sold-out-options" aria-label="Popunjeni termini" @unless($showSoldOut) hidden @endunless>
                @if($showSoldOut)
                    @foreach($soldOut as $option)
                        <li><span>{{ $option['starts_at']->format('d.m.Y.') }} – {{ $option['ends_at']->format('d.m.Y.') }}</span><span>{{ $option['availability_label'] }}</span></li>
                    @endforeach
                @endif
            </ul>
            @endif
        </section>
        <aside class="hotel-inquiry" id="upit" data-hotel-inquiry aria-labelledby="hotel-inquiry-heading">
            <h2 id="hotel-inquiry-heading">Vaš upit</h2>
            @if($activePackage)<p class="hotel-inquiry-package">{{ $activePackage['record']->name }}</p>@endif
            @if($selected)
                <p class="hotel-inquiry-dates">{{ $selected['starts_at']->format('d.m.Y.') }} – {{ $selected['ends_at']->format('d.m.Y.') }}</p>
                <div class="price hotel-inquiry-price">@include('catalog.amount', ['amount' => $selected['price']])<span>{{ $selected['basis_label'] }}</span></div>
                <p class="hotel-inquiry-availability">{{ $selected['availability_label'] }}</p>
            @else
                <p class="hotel-choose-date">Za nove termine i aktualne ponude javite se agenciji.</p>
            @endif
            @if($activePackage && $activePackage['record']->notes)
                <p class="hotel-note-lead">{{ \Illuminate\Support\Str::limit($activePackage['record']->notes, 180) }}</p>
                @if(\Illuminate\Support\Str::length($activePackage['record']->notes) > 180)<details class="hotel-package-notes"><summary>Svi uvjeti i doplate</summary><p>{{ $activePackage['record']->notes }}</p></details>@endif
            @endif
            <div class="catalog-contact">
                @include('catalog.contact-actions')
                @unless($preview) @include('catalog.share-offer') @endunless
            </div>
            <p class="hotel-confirmation">Raspoloživost i uvjete potvrđuje agencija.</p>
        </aside>
    </div>
    <p class="sr-only" id="term-selection-status" role="status" aria-live="polite" aria-atomic="true"></p>
</div>
@endsection
