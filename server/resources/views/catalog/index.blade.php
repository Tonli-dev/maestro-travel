@extends('catalog.layout')
@php
    $pageSuffix = $seo['page'] > 1 ? ' — stranica '.$seo['page'] : '';
    $shareImage = collect($seo['hotels'] ? [] : $featured)->concat($offers->getCollection())->map(fn (array $offer): ?string => $offer['images'][0] ?? null)->filter()->first();
    $structuredData = app(\App\Support\StructuredData::class);
@endphp
@if($filters['type'] === 'recommendations')
@section('title', 'Naše preporuke'.$pageSuffix.' — Maestro Travel')
@elseif($seo['hotels'])
@section('title', 'Hoteli i smještaj'.$pageSuffix.' — Maestro Travel')
@section('description', 'Hotelske ponude agencije Maestro Travel iz Orašja: smještaj, fotografije i detalji ponuda.')
@elseif($seo['page'] > 1)
@section('title', 'Putovanja'.$pageSuffix.' — Maestro Travel')
@endif
@section('canonical', $seo['canonical'])
@unless($seo['indexable'])
@section('robots', 'noindex, follow')
@endunless
@push('structured-data')
<script type="application/ld+json">{!! $structuredData->toScript($structuredData->travelAgency($shareImage)) !!}</script>
@endpush
@section('content')
@if($featured->isNotEmpty())
<section class="container destination-hero" aria-label="Izdvojene ponude" aria-roledescription="karusel" data-catalog-hero>
    <div class="destination-backgrounds" aria-hidden="true">
        @foreach($featured->values() as $index => $hero)
            @if(!empty($hero['images']))<img data-catalog-image class="destination-background {{ $index === 0 ? 'is-active' : '' }}" data-hero-background="{{ $index }}" src="{{ $hero['images'][0] }}" alt="" width="1800" height="1100" @if($index === 0) fetchpriority="high" @endif>@else<div class="destination-background card-image-placeholder {{ $index === 0 ? 'is-active' : '' }}" data-hero-background="{{ $index }}"><span class="placeholder-mark"><span>MAESTRO</span><span>travel</span></span></div>@endif
        @endforeach
    </div>
    <div class="destination-shade" aria-hidden="true"></div>
    <div class="destination-inner">
        <h1 class="sr-only">Maestro Travel — putovanja i hoteli iz Orašja</h1>
        <div class="destination-heading"><span class="destination-kicker">Izdvojene ponude</span></div>
        <div class="destination-body">
            <div class="destination-panels">
            @foreach($featured->values() as $index => $hero)
                <div class="destination-copy {{ $hero['type'] === 'hotel' ? 'destination-copy-hotel' : '' }}" data-hero-panel="{{ $index }}" @if($index !== 0) hidden @endif>
                    <p class="destination-country">{{ $hero['type'] === 'hotel' ? 'Hotel' : 'Putovanje' }} / {{ $hero['record']->destination }} @if($hero['type'] === 'trip' && $hero['transport']) / {{ $hero['transport'] }} @endif @if($hero['type'] === 'hotel' && $hero['record']->stars) · {{ str_repeat('★', $hero['record']->stars) }} @endif</p>
                    <h2 class="destination-title">{{ $hero['title'] }}</h2>
                    @if($hero['record']->description)<p class="destination-description">{{ \Illuminate\Support\Str::limit($hero['record']->description, 160) }}</p>@endif
                    @if($hero['type'] === 'hotel')
                        @php
                            $amenities = $hero['record']->amenities;
                        @endphp
                        @if($amenities->isNotEmpty())<p class="destination-amenities">{{ $amenities->take(3)->pluck('name')->join(' · ') }} @if($amenities->count() > 3) · +{{ $amenities->count() - 3 }} @endif</p>@endif
                    @else
                    <div class="destination-facts"><span>{{ $hero['date_label'] }}</span><span>{{ $hero['duration_label'] }}</span>@if($hero['departure_place'])<span>Polazak: {{ $hero['departure_place'] }}</span>@endif</div>
                    @endif
                    <div class="destination-actions"><a class="btn yellow" href="{{ $hero['url'] }}">{{ $hero['type'] === 'hotel' ? 'Ponuda i detalji' : 'Termini i detalji' }} @include('catalog.icon', ['name' => 'right'])</a>@if($hero['type'] === 'trip')<div class="destination-price">@if($hero['minima']->isNotEmpty())<small>Već od</small>@include('catalog.amount', ['amount' => $hero['minima']->first()['price']])@else<strong class="amount-on-request">Cijena na upit</strong>@endif</div>@endif</div>
                </div>
            @endforeach
            </div>
            <div class="destination-others" data-hero-controls hidden>
                <p>JOŠ IZ PONUDE</p>
                <div class="destination-cards">
                    @foreach($featured->values() as $index => $hero)
                    <button class="destination-card" type="button" data-hero-select="{{ $index }}" aria-label="Izdvoji {{ $hero['type'] === 'hotel' ? 'hotel' : 'putovanje' }}: {{ $hero['title'] }}" hidden>
                        @if(!empty($hero['images']))<img data-catalog-image src="{{ $hero['images'][0] }}" alt="" width="400" height="600" loading="lazy">@else @include('catalog.image-placeholder', ['label' => $hero['title']]) @endif
                        <span class="destination-card-copy"><small>{{ $hero['type'] === 'hotel' ? 'Hotel' : 'Putovanje' }} · {{ $hero['record']->destination }}</small><strong>{{ $hero['title'] }}</strong>@if($hero['type'] === 'trip')<span class="destination-card-price">@if($hero['minima']->isNotEmpty())od @include('catalog.amount', ['amount' => $hero['minima']->first()['price']])@else Cijena na upit @endif</span>@endif<span class="destination-card-action">Prikaži ovdje @include('catalog.icon', ['name' => 'right'])</span></span>
                    </button>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="destination-bottom">
            <div class="destination-navigation" data-hero-controls hidden>
                <button type="button" class="destination-arrow" data-hero-step="-1" aria-label="Prethodna izdvojena ponuda">@include('catalog.icon', ['name' => 'left'])</button>
                <button type="button" class="destination-arrow" data-hero-step="1" aria-label="Sljedeća izdvojena ponuda">@include('catalog.icon', ['name' => 'right'])</button>
                <span id="destination-counter" aria-hidden="true"><strong data-hero-counter>01</strong><span>/ {{ str_pad((string) $featured->count(), 2, '0', STR_PAD_LEFT) }}</span></span>
            </div>
            <a class="destination-all" href="#ponude">Sve ponude @include('catalog.icon', ['name' => 'right'])</a>
        </div>
    </div>
    <p class="sr-only" data-hero-status role="status" aria-live="polite" aria-atomic="true"></p>
</section>
@else
<section class="container featured-empty"><h1>Pronađite svoje sljedeće putovanje.</h1><a class="btn" href="#ponude">Pogledaj ponude @include('catalog.icon', ['name' => 'right'])</a></section>
@endif
<p class="sr-only" data-catalog-results-status role="status" aria-atomic="true"></p>
<section class="container offers" id="ponude" tabindex="-1">
    <div class="section-top"><h2>
        <span class="catalog-heading-wide">Kamo vas vodi<br><em>sljedeće putovanje?</em></span>
        <span class="catalog-heading-compact">{{ match ($filters['type']) { 'hotel' => 'Hotelske ponude', 'recommendations' => 'Naše preporuke', default => 'Ponude putovanja' } }}</span>
    </h2></div>
    @include('catalog.filters')
    @if($invalidFilters)<p class="notice" role="alert">Provjerite filtre i pokušajte ponovno.</p>@endif
    @if($filterErrors->isNotEmpty())
        <div class="notice" role="alert">
            @foreach($filterErrors->all() as $error)<p>{{ $error }}</p>@endforeach
            <a class="btn secondary" href="{{ route('home', $filters) }}#ponude">Ukloni neispravne filtre</a>
        </div>
    @endif
    <div id="catalog-results" role="region" aria-label="Rezultati pretrage" tabindex="-1">
        @if($filterErrors->isEmpty())
        @php
            $total = $offers->total();
            $number = number_format($total, 0, ',', '.');
            $countLabel = match (true) {
                $total === 0 => 'Nema pronađenih ponuda.',
                $total % 10 === 1 && $total % 100 !== 11 => "Pronađena je {$number} ponuda.",
                $total % 10 >= 2 && $total % 10 <= 4 && ! in_array($total % 100, [12, 13, 14]) => "Pronađene su {$number} ponude.",
                default => "Pronađeno je {$number} ponuda.",
            };
        @endphp
        <p class="catalog-result-count" data-catalog-result-count>{{ $countLabel }}</p>
        <div class="cards">
            @forelse($offers as $offer)
                @if($offer['type'] === 'hotel')
                    @include('catalog.hotel-card')
                @else
                    @include('catalog.trip-card')
                @endif
            @empty
            <div class="empty">
                @if($total > 0)
                    <h3>Na ovoj stranici nema ponuda.</h3>
                    <a class="btn secondary" data-catalog-filter href="{{ $offers->url(1) }}">Prikaži prvu stranicu</a>
                @else
                    <h3>Trenutačno nema ponuda za ovaj odabir.</h3>
                    <p>@if(isset($filters['month'], $filters['max_price']))Promijenite mjesec ili uklonite ograničenje cijene.@elseif(isset($filters['month']))Pokušajte odabrati drugi mjesec.@elseif(isset($filters['max_price']))Uklonite ograničenje cijene ili unesite veći iznos.@else Pokušajte drugu destinaciju ili prikažite sve ponude.@endif</p>
                    <p>Nema ponude za vas? Javite nam se i sigurno ćemo nešto pronaći!</p>
                    <div class="catalog-empty-contacts" role="group" aria-label="Kontaktirajte nas">
                        @include('catalog.contact-actions', [
                            'whatsapp' => app(\App\Support\ContactLinks::class)->whatsapp('Pozdrav! Zanimaju me ponude agencije Maestro Travel. Možete li mi poslati više informacija?'),
                            'viber' => app(\App\Support\ContactLinks::class)->viberNumber(),
                        ])
                    </div>
                    <div class="catalog-recovery">
                        @foreach(['max_price' => 'Ukloni ograničenje cijene', 'month' => 'Prikaži sve mjesece'] as $field => $label)
                            @if(isset($filters[$field]))
                                <a class="btn secondary" data-catalog-filter data-clear-filter="{{ $field }}" href="{{ route('home', \Illuminate\Support\Arr::except($filters, [$field])) }}#ponude">{{ $label }}</a>
                            @endif
                        @endforeach
                        @unless(isset($filters['month']) || isset($filters['max_price']))
                            <a class="btn secondary" data-catalog-filter href="{{ route('home', ['type' => $filters['type']]) }}#ponude">{{ match ($filters['type']) { 'hotel' => 'Prikaži sve hotelske ponude', 'recommendations' => 'Prikaži sve preporuke', default => 'Prikaži sva putovanja' } }}</a>
                        @endunless
                    </div>
                @endif
            </div>
            @endforelse
        </div>
        @if($offers->isNotEmpty() && $offers->hasPages())
            <nav class="catalog-pages" aria-label="Stranice ponuda">
                @if($offers->previousPageUrl())<a data-catalog-filter href="{{ $offers->previousPageUrl() }}">Prethodna</a>@endif
                <span>Stranica {{ $offers->currentPage() }} od {{ $offers->lastPage() }}</span>
                @if($offers->nextPageUrl())<a data-catalog-filter href="{{ $offers->nextPageUrl() }}">Sljedeća</a>@endif
            </nav>
        @endif
        @endif
    </div>
</section>
<section class="container about" id="o-nama">
    <figure class="about-photo"><img src="{{ asset('images/editorial/cinque-terre.jpg') }}" alt="Kuće na obali u Manaroli, Cinque Terre" width="700" height="850" loading="lazy"><figcaption>Manarola, Cinque Terre <span>Italija</span></figcaption></figure>
    <div class="about-copy"><h2>Putovanje je osobno.<br><em>Takav je i naš pristup.</em></h2><p>Volite istraživati svaki kutak grada ili radije polako uživate uz kavu? Recite nam kakvo putovanje zamišljate, a mi ćemo vam pomoći pronaći ono pravo.</p><div class="about-location"><span>Maestro Travel · Orašje</span><p>Posjetite nas u Trećoj ulici 44.<br>Zajedno ćemo proći kroz mogućnosti.</p></div><a class="text-link" href="#kontakt">Upoznajmo se @include('catalog.icon', ['name' => 'right'])</a></div>
</section>
@if($instagramPosts->isNotEmpty())
@php
    $instagramCards = $instagramPosts->map(function ($post) {
        $imageUrl = $post->imageUrl();

        return ['post' => $post, 'imageUrl' => $imageUrl, 'embedUrl' => $imageUrl ? null : $post->publicEmbedUrl()];
    });
@endphp
<section class="container instagram-section" id="instagram" aria-labelledby="instagram-title">
    <div class="instagram-heading"><div><h2 id="instagram-title" tabindex="-1">S našeg <em>Instagrama.</em></h2><p>Odabrane objave, nove ideje za putovanja.</p></div><a class="instagram-profile" href="https://www.instagram.com/maestro.travel.orasje/" target="_blank" rel="noopener noreferrer">@include('catalog.icon', ['name' => 'instagram'])<span>@maestro.travel.orasje</span>@include('catalog.icon', ['name' => 'diagonal'])</a></div>
    @if($instagramCards->contains(fn ($card) => $card['embedUrl'] !== null))
        <div class="instagram-consent-notice" data-instagram-consent-notice hidden>
            <p id="instagram-consent-description">Za prikaz objava preglednik se povezuje s Instagramom (Meta). Meta može primiti vašu IP adresu i podatke o pregledniku te koristiti kolačiće. <a href="{{ route('privacy') }}#postavke-kolacica">Više o kolačićima i promjeni izbora</a>.</p>
            @include('catalog.instagram-consent')
        </div>
    @endif
    <div class="instagram-posts" id="instagram-posts" aria-label="Odabrane Instagram objave">
    @foreach($instagramCards as ['post' => $post, 'imageUrl' => $imageUrl, 'embedUrl' => $embedUrl])
    @php
        $label = $post->title ?: 'Objava s Instagrama';
    @endphp
    <article class="instagram-post">
        <div @class(['instagram-media', 'is-unavailable' => ! $imageUrl])>
            @if($imageUrl)
                <img src="{{ $imageUrl }}" alt="{{ $label }}" loading="lazy" width="1254" height="1254">
            @endif
            <span class="instagram-media-fallback" aria-hidden="true" @if($imageUrl) hidden @endif>
                @include('catalog.icon', ['name' => 'instagram'])
            </span>
        </div>
        @if($embedUrl)
            <template data-instagram-embed>
                <iframe class="instagram-embed" data-src="{{ $embedUrl }}" title="{{ $label }} — pregled na Instagramu"
                    height="640" loading="lazy" referrerpolicy="no-referrer" allow="fullscreen"
                    sandbox="allow-scripts allow-same-origin allow-popups allow-popups-to-escape-sandbox"></iframe>
            </template>
        @endif
        <div class="instagram-post-copy">
            @if($post->posted_on)
                <time datetime="{{ $post->posted_on->toDateString() }}">{{ $post->posted_on->format('d.m.Y.') }}</time>
            @endif
            @if($post->title)<h3>{{ $post->title }}</h3>@endif
            @if($post->description)
                <p>{{ $post->description }}</p>
            @endif
            <a class="instagram-post-link" href="{{ $post->url }}" target="_blank" rel="noopener noreferrer" aria-label="Pogledaj objavu na Instagramu: {{ $label }}">
                Pogledaj objavu na Instagramu @include('catalog.icon', ['name' => 'diagonal'])
            </a>
        </div>
    </article>
    @endforeach
    </div>
    <div class="instagram-navigation" hidden><span id="instagram-counter" role="status" aria-live="polite">Objava 1 od {{ $instagramPosts->count() }}</span><div><button type="button" id="instagram-prev" aria-label="Prethodna Instagram objava" disabled><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M20 12H4m6-6-6 6 6 6"/></svg></button><button type="button" id="instagram-next" aria-label="Sljedeća Instagram objava" @disabled($instagramPosts->count() < 2)><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 12h16m-6-6 6 6-6 6"/></svg></button></div></div>
</section>
@endif
@endsection
