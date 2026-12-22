<?php

use Laravel\Sanctum\Sanctum;

return [
    /*
    | Stateful domains: hosts die session-based auth gebruiken (cookies)
    | i.p.v. tokens. Voor cross-subdomein SSO zetten we alle *.sorai.nl
    | child-apps hier in.
    */
    'stateful' => array_values(array_unique(array_merge(explode(',', (string) env('SANCTUM_STATEFUL_DOMAINS', sprintf(
        '%s%s',
        'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1,databasehub.sorai.nl,hub.sorai.nl',
        Sanctum::currentApplicationUrlWithPort(),
    ))), [
        // Testomgevingen van de child-apps (Wim 22-12-2026): staging.<app>.sorai.nl mag via CORE inloggen
        'staging.planning.sorai.nl',
    ]))),

    'guard' => ['web'],

    'expiration' => null,

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

    'middleware' => [
        'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
        'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class,
        'validate_csrf_token' => Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ],
];
