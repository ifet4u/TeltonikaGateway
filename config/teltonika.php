<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Teltonika uređaj (RUT240 / drugi RutOS uređaj)
    |--------------------------------------------------------------------------
    */
    'base_url' => rtrim((string) env('TELTONIKA_BASE_URL', 'http://teltonika.local'), '/'),

    /*
    | Opcioni statički / unapred generisan Bearer token iz .env fajla.
    | Ako je prazan ili istekne (401), gateway automatski koristi /api/login
    | sa username/password ispod i kešira token na token_ttl sekundi.
    */
    'bearer_token' => env('TELTONIKA_BEARER_TOKEN'),

    'username' => env('TELTONIKA_USERNAME', 'admin'),
    'password' => env('TELTONIKA_PASSWORD', ''),
    'modem_id' => env('TELTONIKA_MODEM_ID', '1-1'),

    /*
    | Opcioni podrazumevani pozivni broj države za lokalne brojeve (npr. +381, +49, +385).
    | Ako je prazan, prihvataju se samo E.164 brojevi (+...) ili brojevi sa 00 prefixom.
    */
    'default_country_code' => env('TELTONIKA_DEFAULT_COUNTRY_CODE', ''),

    'verify_ssl' => filter_var(env('TELTONIKA_VERIFY_SSL', false), FILTER_VALIDATE_BOOL),
    'connect_timeout' => (int) env('TELTONIKA_CONNECT_TIMEOUT', 5),
    'timeout' => (int) env('TELTONIKA_TIMEOUT', 15),

    // RUT2_R_00.07.06.21 token ističe posle 299s (~5 min) -> osveži ranije
    'token_ttl' => (int) env('TELTONIKA_TOKEN_TTL', 240),

    // Interval automatskog očitavanja poruka sa modema (sekunde)
    'poll_seconds' => (int) env('TELTONIKA_POLL_SECONDS', 20),

    // Broj dana čuvanja starih poruka pri gateway:prune
    'retention_days' => (int) env('TELTONIKA_RETENTION_DAYS', 365),

    // Tajna za HMAC-SHA256 potpis internih webhook poziva
    'webhook_secret' => env('SMS_WEBHOOK_SECRET'),

    // Naziv queue reda za serijsko slanje SMS-a
    'queue' => env('TELTONIKA_QUEUE', 'teltonika-sms'),

    // Podrazumevani admin nalog za seeder (postavi obavezno u .env!)
    'admin_email' => env('GATEWAY_ADMIN_EMAIL', 'admin@teltonika.local'),
    'admin_password' => env('GATEWAY_ADMIN_PASSWORD', ''),
];
