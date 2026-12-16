<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    |
    | Comma-separated IP addresses or CIDR ranges of reverse proxies or load
    | balancers in front of the application whose X-Forwarded-For, -Port and
    | -Proto headers may be trusted. Leave empty when the application is not
    | behind a proxy: forwarded headers are then ignored. Use "*" only when
    | the application is reachable exclusively through the proxy.
    |
    | Laravel's TrustProxies middleware reads this "trustedproxy.proxies" key.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
