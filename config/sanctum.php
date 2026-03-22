<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Stateful Domains
    |--------------------------------------------------------------------------
    | Angular tourne sur un domaine différent → on utilise token-based auth
    | (pas de cookie stateful). Laisser vide.
    */
    'stateful' => [],

    /*
    |--------------------------------------------------------------------------
    | Sanctum Guards
    |--------------------------------------------------------------------------
    */
    'guard' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Expiration des tokens (en minutes)
    |--------------------------------------------------------------------------
    | 480 = 8 heures. Mettre null pour pas d'expiration.
    | La valeur est aussi lue dans AuthController pour créer les tokens.
    */
    'token_expiration' => env('SANCTUM_TOKEN_EXPIRATION', 480),

    /*
    |--------------------------------------------------------------------------
    | Expiration des refresh tokens (en minutes)
    |--------------------------------------------------------------------------
    */
    'refresh_token_expiration' => env('SANCTUM_REFRESH_EXPIRATION', 10080), // 7 jours

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    */
    'middleware' => [
        'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
        'encrypt_cookies'      => Illuminate\Cookie\Middleware\EncryptCookies::class,
        'validate_csrf_token'  => Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ],
];
