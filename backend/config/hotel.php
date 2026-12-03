<?php

return [
    'property' => [
        'name' => env('HOTEL_NAME', 'Maison Aurelia'),
        'tagline' => env('HOTEL_TAGLINE', 'Quiet Luxury on Bourdillon Crescent'),
        'address' => env('HOTEL_ADDRESS', '14 Bourdillon Crescent, Ikoyi, Lagos'),
        'phone' => env('HOTEL_PHONE', '+234 800 287 3542'),
        'email' => env('HOTEL_EMAIL', 'concierge@maisonaurelia.com'),
    ],
    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'), // log | termii
        'live_http' => (bool) env('SMS_LIVE_HTTP', false),
        'termii' => [
            'api_key' => env('TERMII_API_KEY', ''),
            'sender_id' => env('TERMII_SENDER_ID', 'Aurelia'),
            'base_url' => env('TERMII_BASE_URL', 'https://api.ng.termii.com'),
            'channel' => env('TERMII_CHANNEL', 'dnd'),
        ],
    ],
    'default_gateway' => env('PAYMENT_DEFAULT_GATEWAY', 'monnify'),
    'live_http' => (bool) env('PAYMENT_LIVE_HTTP', false),
    'currency' => env('HOTEL_DEFAULT_CURRENCY', 'NGN'),
    'tax_rate' => (float) env('HOTEL_TAX_RATE', 0.075), // 7.5% VAT
    'service_charge_rate' => (float) env('HOTEL_SERVICE_CHARGE_RATE', 0.10), // 10% service charge
    'city_ledger_enabled' => true,
    'allowed_methods' => [
        'card_online',
        'card_pos',
        'bank_transfer',
        'gateway_link',
    ],
    'gateways' => [
        'monnify' => [
            'api_key' => env('MONNIFY_API_KEY', 'MK_TEST_AURELIA_DEMO'),
            'secret_key' => env('MONNIFY_SECRET_KEY', 'MSK_TEST_AURELIA_DEMO'),
            'contract_code' => env('MONNIFY_CONTRACT_CODE', '4934121693'),
            'base_url' => env('MONNIFY_BASE_URL', 'https://sandbox.monnify.com'),
            'webhook_secret' => env('MONNIFY_WEBHOOK_SECRET', 'monnify_webhook_secret_demo'),
        ],
        'paystack' => [
            'public_key' => env('PAYSTACK_PUBLIC_KEY', 'pk_test_aurelia_demo'),
            'secret_key' => env('PAYSTACK_SECRET_KEY', 'sk_test_aurelia_demo'),
            'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
            'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET', 'paystack_webhook_secret_demo'),
        ],
        'flutterwave' => [
            'public_key' => env('FLW_PUBLIC_KEY', 'FLWPUBK_TEST-aurelia-demo'),
            'secret_key' => env('FLW_SECRET_KEY', 'FLWSECK_TEST-aurelia-demo'),
            'base_url' => env('FLW_BASE_URL', 'https://api.flutterwave.com/v3'),
            'webhook_hash' => env('FLW_WEBHOOK_HASH', 'flw_webhook_hash_demo'),
        ],
    ],
];
