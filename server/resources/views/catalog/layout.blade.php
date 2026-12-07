<!doctype html>
<html lang="hr">
<head>
    @php
        $defaultTitle = 'Maestro Travel — Putovanja koja ostaju s vama';
        $defaultDescription = 'Maestro Travel — putovanja i hotelske ponude iz Orašja. Pregledajte termine i cijene.';
        $searchIndexable = config('seo.indexable') && ! $preview;
    @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#203c72">
    <meta name="description" content="@yield('description', $defaultDescription)">
    @if(! $searchIndexable)
    <meta name="robots" content="noindex, nofollow">
    @else
    @hasSection('robots')
    <meta name="robots" content="@yield('robots')">
    @endif
    @endif
    <title>@yield('title', $defaultTitle)</title>
    @unless($preview)
    @hasSection('canonical')
    <link rel="canonical" href="@yield('canonical')">
    @endif
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Maestro Travel Orašje">
    <meta property="og:locale" content="hr_BA">
    <meta property="og:title" content="@yield('title', $defaultTitle)">
    <meta property="og:description" content="@yield('description', $defaultDescription)">
    @hasSection('canonical')
    <meta property="og:url" content="@yield('canonical')">
    @endif
    <meta property="og:image" content="{{ asset('images/maestro-logo.png') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="{{ asset('images/maestro-logo.png') }}">
    @stack('structured-data')
    @endunless
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $dockMessage = $message ?? 'Pozdrav! Zanimaju me ponude agencije Maestro Travel. Možete li mi poslati više informacija?';
    $floatingWhatsapp = isset($message) ? $whatsapp : app(\App\Support\ContactLinks::class)->whatsapp($dockMessage);
    $dockWhatsapp = $floatingWhatsapp;
    $dockViber = app(\App\Support\ContactLinks::class)->viberNumber();
    $dockViberUrl = app(\App\Support\ContactLinks::class)->viberChatUrl();
    $privacyPage = request()->routeIs('privacy');
@endphp
<body @class(['has-whatsapp' => ! $privacyPage])>
<a class="skip" href="#main">Preskoči na sadržaj</a>
<header class="header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Turistička agencija Maestro Travel — početna">
            <span class="brand-caption">Turistička agencija</span>
            <img src="{{ asset('images/maestro-logo.png') }}" alt="Maestro Travel" width="808" height="211">
        </a>
        <nav aria-label="Glavna navigacija">
            <a href="{{ route('home', ['type' => 'hotel']) }}#ponude">Hoteli</a>
            <a href="{{ route('home', ['type' => 'trip']) }}#ponude">Putovanja</a>
            <a href="{{ route('home', ['type' => 'hotel', 'category' => $summerCategory]) }}#ponude">Ljetovanja</a>
            <a href="{{ route('home', ['type' => 'recommendations']) }}#ponude">Naša preporuka</a>
        </nav>
        <a class="header-phone" href="tel:{{ config('contact.business_number') }}">@include('catalog.icon', ['name' => 'phone']) {{ config('contact.business_display') }}</a>
    </div>
</header>
@include('catalog.category-navigation')
<main id="main" tabindex="-1">@yield('content')</main>
<section class="contact" id="kontakt">
    <div class="container contact-inner">
        <div>
            <h2>Najljepši planovi<br><em>počinju razgovorom.</em></h2>
            <p>Javite nam se ili svratite u agenciju u Orašju.</p>
            <div class="contact-channels">
                @include('catalog.whatsapp-button', ['whatsappUrl' => $floatingWhatsapp, 'footer' => true])
                @include('catalog.viber-button', ['viberUrl' => $dockViberUrl, 'viberNumber' => $dockViber])
                <a class="btn secondary catalog-call-button" href="tel:{{ config('contact.business_number') }}">@include('catalog.icon', ['name' => 'phone']) <span>Nazovite {{ config('contact.business_display') }}</span></a>
            </div>
            {{-- Font Awesome Free brand icons, CC BY 4.0: https://fontawesome.com/license/free --}}
            <div class="contact-social" aria-label="Društvene mreže">
                <a class="contact-social-facebook" href="https://www.facebook.com/profile.php?id=61587651556455" target="_blank" rel="noopener noreferrer" aria-label="Facebook Maestro Travel"><svg class="icon" viewBox="0 0 320 512" fill="currentColor" aria-hidden="true"><path d="M80 299.3V512H196V299.3h86.5l18-97.8H196V166.9c0-51.7 20.3-71.5 72.7-71.5c16.3 0 29.4 .4 37 1.2V7.9C291.4 4 256.4 0 236.2 0C129.3 0 80 50.5 80 159.4v42.1H14v97.8H80z"/></svg></a>
                <a class="contact-social-instagram" href="https://www.instagram.com/maestro.travel.orasje/" target="_blank" rel="noopener noreferrer" aria-label="Instagram Maestro Travel"><svg class="icon" viewBox="0 0 448 512" fill="currentColor" aria-hidden="true"><path d="M224.1 141c-63.6 0-114.9 51.3-114.9 114.9s51.3 114.9 114.9 114.9S339 319.5 339 255.9 287.7 141 224.1 141zm0 189.6c-41.1 0-74.7-33.5-74.7-74.7s33.5-74.7 74.7-74.7 74.7 33.5 74.7 74.7-33.6 74.7-74.7 74.7zm146.4-194.3c0 14.9-12 26.8-26.8 26.8-14.9 0-26.8-12-26.8-26.8s12-26.8 26.8-26.8 26.8 12 26.8 26.8zm76.1 27.2c-1.7-35.9-9.9-67.7-36.2-93.9-26.2-26.2-58-34.4-93.9-36.2-37-2.1-147.9-2.1-184.9 0-35.8 1.7-67.6 9.9-93.9 36.1s-34.4 58-36.2 93.9c-2.1 37-2.1 147.9 0 184.9 1.7 35.9 9.9 67.7 36.2 93.9s58 34.4 93.9 36.2c37 2.1 147.9 2.1 184.9 0 35.9-1.7 67.7-9.9 93.9-36.2 26.2-26.2 34.4-58 36.2-93.9 2.1-37 2.1-147.8 0-184.8zM398.8 388c-7.8 19.6-22.9 34.7-42.6 42.6-29.5 11.7-99.5 9-132.1 9s-102.7 2.6-132.1-9c-19.6-7.8-34.7-22.9-42.6-42.6-11.7-29.5-9-99.5-9-132.1s-2.6-102.7 9-132.1c7.8-19.6 22.9-34.7 42.6-42.6 29.5-11.7 99.5-9 132.1-9s102.7-2.6 132.1 9c19.6 7.8 34.7 22.9 42.6 42.6 11.7 29.5 9 99.5 9 132.1s2.7 102.7-9 132.1z"/></svg></a>
            </div>
        </div>
        <div class="contact-data">
            @if(config('contact.email'))<div><small>PIŠITE NAM</small><a href="mailto:{{ config('contact.email') }}">{{ config('contact.email') }}</a></div>@endif
            <div>
                <small>POSJETITE NAS</small>
                <p>Treća ulica br. 44<br>76270 Orašje</p>
                @include('catalog.map-link', ['mapAddress' => 'Maestro Travel Orašje, 3, Ulica br 44, Orašje 76270', 'mapLabel' => 'Maestro Travel'])
            </div>
            <div><small>RADNO VRIJEME</small><p>Ponedjeljak - petak<br>08:00 - 16:00</p></div>
        </div>
    </div>
</section>
<footer class="footer">
    <div class="container footer-inner">
        <a class="footer-brand" href="{{ route('home') }}">MAESTRO <span>travel</span></a>
        <p>Iz Orašja. Prema novim uspomenama.</p>
        <p>© {{ now('Europe/Sarajevo')->year }} Maestro Travel</p>
        <div class="footer-privacy-links">
            <a href="{{ route('privacy') }}" @if($privacyPage) aria-current="page" @endif>Privatnost</a>
            <a href="{{ route('privacy') }}#postavke-kolacica">Postavke kolačića</a>
        </div>
    </div>
</footer>
@unless($privacyPage)
    @include('catalog.contact-dock')
@endunless
</body>
</html>
