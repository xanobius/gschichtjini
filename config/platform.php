<?php

return [
    // Main domain (library + admin). Calendars live on <subdomain>.<domain>.
    'domain' => env('PLATFORM_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),

    // Doors open at 00:00 in this timezone, regardless of the visitor's clock.
    'calendar_timezone' => env('CALENDAR_TIMEZONE', 'Europe/Zurich'),

    // Subdomains that can never be used for a calendar.
    'reserved_subdomains' => [
        'www', 'admin', 'api', 'app', 'mail', 'webmail', 'smtp', 'imap', 'pop', 'ftp',
        'cpanel', 'plesk', 'autodiscover', 'autoconfig', 'mx', 'ns1', 'ns2',
    ],

    // Set to true only if the web server supports the X-Sendfile header (e.g. Apache mod_xsendfile).
    'x_sendfile' => (bool) env('AUDIO_X_SENDFILE', false),

    'upload' => [
        'chunk_bytes' => 5 * 1024 * 1024,
        'max_bytes' => 500 * 1024 * 1024,
    ],
];
