<?php

return [
    // Read by Laravel's TrustProxies middleware. Behind a proxy, without this, all visitors would seem to
    // have the same IP address and share one login limit. "*" trusts whoever connects directly to the app.
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];
