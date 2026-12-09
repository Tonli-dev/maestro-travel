@extends('catalog.layout')
@section('title', $offer['title'].' — Maestro Travel')
@section('description', \Illuminate\Support\Str::limit($offer['record']->description ?: $offer['title'], 160))
@section('canonical', $offer['url'])
@section('content')
@php
    $record = $offer['record'];
    $amenities = $record->amenities->sortBy('name');
    $offerPdfUrl = $record->pdfFile() === null
        ? null
        : ($preview ? route('admin.preview.hotels.offer-pdf', $record) : route('hotels.offer-pdf', $record->slug));
@endphp
@if($preview)
<aside class="preview-banner" aria-label="Privatni pregled">
    <div class="container"><strong>Privatni pregled</strong> · {{ \App\Filament\Resources\CatalogFields::STATUSES[$record->status] ?? $record->status }}
        <p>Prikazuje posljednje spremljene podatke. Otvaranje pregleda ne sprema promjene iz obrasca.</p>
        @if($record->status !== 'published')<p>Ponuda nije u javnom katalogu jer nema status Objavljeno.</p>@endif
        <a href="{{ \App\Support\CatalogAdminActions::editUrl($record) }}">Natrag na uređivanje</a>
        @if($record->status === 'published') · <a href="{{ $offer['url'] }}" target="_blank" rel="noopener">Otvori javnu ponudu</a>@endif
    </div>
</aside>
@endif
<div class="container detail catalog-detail hotel-detail hotel-layout">
    @include('catalog.back-to-results', ['fallbackLabel' => 'Sve hotelske ponude'])
    <header class="hotel-heading">
        <h1>{{ $offer['title'] }}</h1>
        <div class="hotel-meta">
            @if($record->stars)<span class="hotel-stars" aria-label="{{ $record->stars }} {{ $record->stars === 1 ? 'zvjezdica' : ($record->stars < 5 ? 'zvjezdice' : 'zvjezdica') }}">{{ str_repeat('★', $record->stars) }}</span>@endif
            <span>{{ $record->destination }}</span>
        </div>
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
        </div>
        @if(filled($record->description) || filled($record->offer_description) || $offerPdfUrl)
            <div class="hotel-offer-content">
                @if(filled($record->description))
                    <section class="hotel-about" aria-labelledby="hotel-about-heading">
                        <h2 id="hotel-about-heading">O hotelu</h2>
                        <div class="hotel-text">{{ $record->description }}</div>
                    </section>
                @endif
                @if(filled($record->offer_description) || $offerPdfUrl)
                    <section id="ponuda" aria-labelledby="hotel-offer-heading">
                        <h2 id="hotel-offer-heading">Ponuda</h2>
                        @if($offerPdfUrl)
                            @include('catalog.pdf-link', ['url' => $offerPdfUrl, 'label' => 'Pogledaj cijelu ponudu (PDF)'])
                        @endif
                        @if(filled($record->offer_description))
                            <div class="hotel-text">{{ $record->offer_description }}</div>
                        @endif
                    </section>
                @endif
            </div>
        @endif
        <aside class="hotel-inquiry" id="upit" aria-labelledby="hotel-inquiry-heading">
            <h2 id="hotel-inquiry-heading">Vaš upit</h2>
            @if(blank($record->offer_description) && $offerPdfUrl === null)
                <p>Za aktualne hotelske ponude javite se agenciji.</p>
            @endif
            <div class="catalog-contact">
                @include('catalog.contact-actions')
                @unless($preview) @include('catalog.share-offer') @endunless
            </div>
        </aside>
    </div>
</div>
@endsection
