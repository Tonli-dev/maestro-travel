<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Search engine indexing
    |--------------------------------------------------------------------------
    |
    | Keep this false everywhere except the live site. When false, every
    | response is marked noindex and robots.txt blocks all crawling.
    |
    */

    'indexable' => (bool) env('SEO_INDEXABLE', false),

    /*
    |--------------------------------------------------------------------------
    | Agency details for structured data (schema.org TravelAgency)
    |--------------------------------------------------------------------------
    */

    'agency' => [
        'name' => 'Maestro Travel',
        'alternate_name' => 'Maestro Travel Orašje',
        'telephone' => '+38762102006',
        'email' => 'rezervacija@maestro.ba',
        'street_address' => 'Treća ulica 44',
        'locality' => 'Orašje',
        'postal_code' => '76270',
        'country' => 'BA',
        'opening_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
        'opens' => '08:00',
        'closes' => '16:00',
        'social_profiles' => [
            'https://www.instagram.com/maestro.travel.orasje/',
            'https://www.facebook.com/p/Maestro-Travel-Ora%C5%A1je-61587651556455/',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Old WordPress addresses (301 redirects)
    |--------------------------------------------------------------------------
    |
    | Paths without leading/trailing slashes, compared case-insensitively.
    | A key ending in "/*" also matches everything below that path.
    | Targets are paths on this site (or absolute URLs).
    |
    */

    'legacy_redirects' => [
        'o-nama' => '/',
        'avion' => '/',
        'bus' => '/',
        'vikend-putovanja' => '/',
        'ljetovanje-zimovanje' => '/',
        'daleke-destinacije-honeymoon' => '/',
        'toskana-29-04-2026' => '/',
        'andaluzija-29-5-2026' => '/',
        'istanbul-19-06-2026' => '/',
        'pariz-30-04-05-05-2026' => '/',
        'pariz-30-04-05-05-2026-6' => '/',
        'category/*' => '/',
        'author/*' => '/',
        'feed/*' => '/',
        'sitemap_index.xml' => '/sitemap.xml',
        'post-sitemap.xml' => '/sitemap.xml',
        'page-sitemap.xml' => '/sitemap.xml',
        'category-sitemap.xml' => '/sitemap.xml',
        'author-sitemap.xml' => '/sitemap.xml',
    ],

];
