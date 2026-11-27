<?php

return [
    'whatsapp_number' => env('WHATSAPP_NUMBER'),
    'viber_number' => env('VIBER_NUMBER'),
    // Viber Business "Click to Chat" link (e.g. https://vb.me/abc123). When set, Viber buttons open it instead of the number.
    'viber_chat_url' => env('VIBER_CHAT_URL'),
    'viber_account_type' => 'personal',
];
