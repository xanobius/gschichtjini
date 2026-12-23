<?php

return [
    // Passkeys belong to this domain for good: after a domain change, everyone has to create new ones.
    'relying_party_id' => env('PLATFORM_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),

    // Only the main domain, so calendar subdomains can never use them.
    'allowed_origins' => [rtrim((string) env('APP_URL', 'http://localhost'), '/')],

    // Set this before changing APP_KEY (to the old key), so existing passkeys keep their owner.
    'user_handle_secret' => env('PASSKEYS_USER_HANDLE_SECRET', env('APP_KEY')),

    'timeout' => 60000,
    'guard' => 'web',
    'middleware' => ['web'],

    // Creating or deleting a passkey needs a recent login or confirmation.
    'management_middleware' => ['password.confirm'],

    // Own counter ("passkeys"), roomy enough for a household behind one IP address.
    'throttle' => 'throttle:60,1,passkeys',

    'redirect' => '/',
];
