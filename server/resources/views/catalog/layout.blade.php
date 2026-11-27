<!doctype html>
<html lang="hr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#203c72">
    <meta name="description" content="@yield('description', 'Maestro Travel — putovanja i hotelske ponude iz Orašja. Pregledajte termine i cijene.')">
    @if($preview)<meta name="robots" content="noindex, nofollow">@endif
    <title>@yield('title', 'Maestro Travel — Putovanja koja ostaju s vama')</title>
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $dockMessage = $message ?? 'Pozdrav! Zanimaju me ponude agencije Maestro Travel. Možete li mi poslati više informacija?';
    $floatingWhatsapp = isset($message) ? $whatsapp : app(\App\Support\ContactLinks::class)->whatsapp($dockMessage);
    $dockWhatsapp = $floatingWhatsapp;
    $dockViber = app(\App\Support\ContactLinks::class)->viberNumber();
    $dockViberUrl = app(\App\Support\ContactLinks::class)->viberChatUrl();
@endphp
<body class="has-whatsapp">
<a class="skip" href="#main">Preskoči na sadržaj</a>
<header class="header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="Maestro Travel — početna"><img src="{{ asset('images/maestro-logo.png') }}" alt="Maestro Travel" width="808" height="211"></a>
        <nav aria-label="Glavna navigacija">
            <a href="{{ route('home', ['type' => 'trip']) }}#ponude">Putovanja</a>
            <a href="{{ route('home', ['type' => 'hotel']) }}#ponude">Hoteli</a>
            <a href="{{ route('home') }}#o-nama">O nama</a>
            {{-- The contact section is on every page, so this scrolls on the current page instead of reloading the home page. --}}
            <a href="#kontakt">Kontakt</a>
        </nav>
        <a class="header-phone" href="tel:+38762102006">@include('catalog.icon', ['name' => 'phone']) 062 102 006</a>
    </div>
</header>
<main id="main" tabindex="-1">@yield('content')</main>
<section class="contact" id="kontakt">
    <div class="container contact-inner">
        <div>
            <h2>Najljepši planovi<br><em>počinju razgovorom.</em></h2>
            <p>Javite nam se ili svratite u agenciju u Orašju.</p>
            <div class="contact-channels">
                @include('catalog.whatsapp-button', ['whatsappUrl' => $floatingWhatsapp, 'footer' => true])
                @include('catalog.viber-button', ['viberUrl' => $dockViberUrl, 'viberNumber' => $dockViber])
                <a class="btn secondary catalog-call-button" href="tel:+38762102006">@include('catalog.icon', ['name' => 'phone']) <span>Nazovite 062 102 006</span></a>
            </div>
        </div>
        <div class="contact-data">
            <div><small>PIŠITE NAM</small><a href="mailto:info@maestro.ba">info@maestro.ba</a></div>
            <div>
                <small>POSJETITE NAS</small>
                <p>Treća ulica br. 44<br>76270 Orašje</p>
                @include('catalog.map-link', ['mapAddress' => 'Maestro Travel Orašje, 3, Ulica br 44, Orašje 76270', 'mapLabel' => 'Maestro Travel'])
            </div>
            <div><small>RADNO VRIJEME</small><p>Ponedjeljak - petak<br>08:00 - 16:00</p></div>
        </div>
    </div>
</section>
<footer class="footer"><div class="container footer-inner"><a class="footer-brand" href="{{ route('home') }}">MAESTRO <span>travel</span></a><p>Iz Orašja. Prema novim uspomenama.</p><p>© {{ now('Europe/Sarajevo')->year }} Maestro Travel</p></div></footer>
@include('catalog.contact-dock')
</body>
</html>
