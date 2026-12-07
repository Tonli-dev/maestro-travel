<?php

$businessNumber = env('CONTACT_PHONE');

return [
    'business_number' => $businessNumber,
    'business_display' => env('CONTACT_PHONE_DISPLAY'),
    'email' => env('CONTACT_EMAIL'),
    'whatsapp_number' => $businessNumber,
    'viber_number' => $businessNumber,
    // Set only for a verified Viber Business chat link for the current agency number.
    'viber_chat_url' => env('VIBER_BUSINESS_CHAT_URL'),
    'viber_account_type' => 'personal',
];
