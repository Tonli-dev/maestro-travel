@extends('catalog.layout')
@section('title', $offer['title'].' — Maestro Travel')
@section('description', \Illuminate\Support\Str::limit($offer['record']->description ?: $offer['title'], 160))
@section('canonical', route('trips.show', $offer['record']->slug))
@section('content')
@php
    $record = $offer['record'];
    $programPdfUrl = $record->pdfFile() === null
        ? null
        : ($preview ? route('admin.preview.trips.program-pdf', $record) : route('trips.program-pdf', $record->slug));
    $showItinerary = $itinerary && ($programPdfUrl === null || in_array($itinerary['kind'], ['structured', 'legacy'], true));
    $chooseDeparture = $offer['selectable']->count() > 1;
    $minimum = $offer['minima']->first();
    $comparePrices = $offer['selectable']->whereNotNull('price')->pluck('price')->unique()->count() > 1;
    $years = $offer['options']->flatMap(fn (array $option): array => [$option['starts_at']->year, $option['ends_at']->year]);
    $yearLabel = $years->isEmpty() ? null : ($years->min() === $years->max() ? $years->min().'.' : $years->min().'–'.$years->max().'.');
    $selectionAnnouncement = $selected
        ? 'Odabran termin '.$selected['starts_at']->format('d.m.Y.').' – '.$selected['ends_at']->format('d.m.Y.').' '.$selected['price_label'].' '.$selected['basis_label'].'. '.$selected['availability_label'].'.'
            .(($itinerary['kind'] ?? null) === 'structured' ? ' Program: '.$itinerary['name'].', '.$itinerary['day_label'].'.' : '')
        : 'Trenutačno nema aktualnih termina. Za nove termine javite se agenciji.';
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
<div class="container detail catalog-detail trip-layout" data-selection-announcement="{{ $selectionAnnouncement }}">
    @include('catalog.back-to-results', ['fallbackLabel' => 'Sva putovanja'])
    <header class="trip-heading">
        <h1>{{ $offer['title'] }}</h1>
        <div class="trip-meta">
            <span>{{ $record->destination }}</span>
            @if($offer['transport'])<span>{{ $offer['transport'] }}</span>@endif
            @if($selected)
                <span>{{ $selected['duration_label'] }}</span>
                @if($selected['departure_place'])<span>Polazak: {{ $selected['departure_place'] }}</span>@endif
            @endif
        </div>
        <section class="trip-offer-summary" aria-label="{{ $selected ? 'Odabrani termin' : 'Termini putovanja' }}">
            @if($selected)
                <div>
                    <p class="trip-summary-label">Odabrani termin</p>
                    <p class="trip-summary-dates">{{ $selected['starts_at']->format('d.m.Y.') }} – {{ $selected['ends_at']->format('d.m.Y.') }}</p>
                </div>
                <div>
                    <p class="trip-summary-price">@include('catalog.amount', ['amount' => $selected['price']]) <span>{{ $selected['basis_label'] }}</span></p>
                    <p class="trip-summary-availability">{{ $selected['availability_label'] }}</p>
                </div>
            @else
                <p>Trenutačno nema aktualnih termina.</p>
            @endif
            <div class="trip-summary-links">
                @if($chooseDeparture)
                    <a href="#termini">Promijenite termin</a>
                @endif
                <a href="#upit">Vaš upit</a>
            </div>
        </section>
    </header>
    <div class="trip-introduction">
        @include('catalog.offer-gallery', ['galleryType' => 'trip'])
        @if($record->description || $itinerary || $programPdfUrl)
            <section class="trip-context" @if($record->description) aria-labelledby="trip-about-heading" @else aria-label="Poveznice za putovanje" @endif>
                @if($record->description)<h2 id="trip-about-heading">O putovanju</h2><p class="trip-description">{{ $record->description }}</p>@endif
                @if($itinerary || $programPdfUrl)<a class="text-link" href="#program">Program putovanja @include('catalog.icon', ['name' => 'right'])</a>@endif
            </section>
        @endif
    </div>
    <div @class(['trip-selection', 'trip-selection--simple' => ! $chooseDeparture]) @unless($chooseDeparture) id="termini" @endunless>
        <section class="trip-dates" @if($chooseDeparture) id="termini" @endif aria-labelledby="term-heading">
            <div class="trip-section-heading">
                <h2 id="term-heading">{{ $chooseDeparture ? 'Odaberite termin' : ($selected ? 'Termin putovanja' : 'Termini putovanja') }}</h2>
                @if($chooseDeparture && $yearLabel)<span>{{ $yearLabel }}</span>@endif
            </div>
            @if($invalidSelection)
                <p class="notice">Odabrani termin nije dostupan ili ne pripada ovoj ponudi.{{ $selected ? ' Prikazan je prvi raspoloživi termin.' : '' }}</p>
            @endif
            @if($chooseDeparture)
                <a class="trip-selector-inquiry" href="#upit">Upit za odabrani termin</a>
                <div class="trip-date-options" data-trip-options data-departure-list role="radiogroup" aria-labelledby="term-heading">
                    @foreach($offer['options'] as $option)
                        @include('catalog.trip-date')
                    @endforeach
                </div>
            @endif
        </section>
        <aside class="trip-inquiry" id="upit" data-trip-inquiry aria-labelledby="trip-inquiry-heading">
            <h2 id="trip-inquiry-heading">Vaš upit</h2>
            @if($selected)
                <div class="trip-inquiry-departure">
                    <p class="trip-inquiry-dates">{{ $selected['starts_at']->format('d.m.Y.') }} – {{ $selected['ends_at']->format('d.m.Y.') }}</p>
                    <div class="price trip-inquiry-price">@include('catalog.amount', ['amount' => $selected['price']])<span>{{ $selected['basis_label'] }}</span></div>
                    <p class="trip-inquiry-availability">{{ $selected['availability_label'] }}</p>
                </div>
                <dl class="trip-inquiry-facts">
                    <div><dt>Trajanje</dt><dd>{{ $selected['duration_label'] }}</dd></div>
                    @if($selected['departure_place'])<div><dt>Polazište</dt><dd>{{ $selected['departure_place'] }}</dd></div>@endif
                    @if(($itinerary['kind'] ?? null) === 'structured')<div><dt>Program</dt><dd>{{ $itinerary['name'] }}</dd></div>@endif
                </dl>
            @endif
            <div class="catalog-contact">
                @include('catalog.contact-actions')
                @unless($preview) @include('catalog.share-offer') @endunless
            </div>
            <p class="trip-confirmation">Raspoloživost i uvjete potvrđuje agencija.</p>
        </aside>
        @unless($chooseDeparture)
            @php($soldOut = $offer['options']->where('availability', 'sold_out'))
            @if($soldOut->isNotEmpty())
                <ul class="trip-sold-out" aria-label="Popunjeni termini">
                    @foreach($soldOut as $option)
                        <li><span>{{ $option['starts_at']->format('d.m.Y.') }} – {{ $option['ends_at']->format('d.m.Y.') }}</span><span>{{ $option['availability_label'] }}</span></li>
                    @endforeach
                </ul>
            @endif
        @endunless
    </div>
    <p class="sr-only" id="term-selection-status" role="status" aria-live="polite" aria-atomic="true"></p>
    @if($itinerary || $programPdfUrl || $record->included || $record->excluded)
    <div class="trip-program" id="program">
        @if($itinerary || $programPdfUrl)
        <section class="trip-itinerary" aria-labelledby="trip-program-heading" data-itinerary="{{ $showItinerary ? $itinerary['kind'] : 'pdf' }}">
            <h2 id="trip-program-heading">{{ $programPdfUrl ? 'Program putovanja' : 'Vaše putovanje, dan po dan.' }}</h2>
            @if($programPdfUrl)
                @include('catalog.pdf-link', ['url' => $programPdfUrl, 'label' => 'Pogledaj cijeli program (PDF)'])
            @endif
            @if($showItinerary)
                @switch($itinerary['kind'])
                    @case('structured')
                        <p class="trip-program-variant">{{ $itinerary['name'] }} · {{ $itinerary['day_label'] }}</p>
                        @foreach($itinerary['days'] as $day)
                            <article class="itinerary"><h3>{{ $loop->iteration }}. dan · {{ $day['title'] }}</h3>@if(trim($day['description']) !== '')<p>{{ $day['description'] }}</p>@endif</article>
                        @endforeach
                        @break
                    @case('legacy')
                        @foreach(preg_split('/\R/u', $itinerary['text'], -1, PREG_SPLIT_NO_EMPTY) as $line)
                            @php($parts = explode('|', $line, 2))
                            <article class="itinerary">@if(count($parts) === 2)<h3>{{ $loop->iteration }}. {{ $parts[0] }}</h3><p>{{ $parts[1] }}</p>@else<p>{{ $line }}</p>@endif</article>
                        @endforeach
                        @break
                    @case('missing')
                        <p class="notice">Program za odabrani termin trenutačno nije dostupan. Za detalje programa javite se agenciji.</p>
                        @break
                    @default
                        <p class="notice">Program ovisi o terminu putovanja. Za aktualne termine i program javite se agenciji.</p>
                @endswitch
            @endif
        </section>
        @endif
        @if($record->included || $record->excluded)
        <div class="trip-costs">
            @foreach(['included' => 'Što je uključeno?', 'excluded' => 'Dodatni troškovi'] as $field => $heading)
                @if($record->$field)<section aria-labelledby="trip-{{ $field }}-heading"><h2 id="trip-{{ $field }}-heading">{{ $heading }}</h2><ul class="included">@foreach(preg_split('/\R/u', $record->$field, -1, PREG_SPLIT_NO_EMPTY) as $line)<li>{{ $line }}</li>@endforeach</ul></section>@endif
            @endforeach
        </div>
        @endif
    </div>
    @endif
</div>
@endsection
