<?php

declare(strict_types=1);

return [
    'app_name' => 'Solange',
    'timezone' => 'Africa/Blantyre',
    'currency' => 'MWK',
    'currency_symbol' => 'MK',
    'platform' => [
        'name' => 'Solange',
        // Apex hosts show the Solange system site (not a shop).
        'hosts' => ['localhost', '127.0.0.1'],
        // New shops get {slug}.{tenant_base_domain}, e.g. acme.localhost
        'tenant_base_domain' => 'localhost',
        'default_theme' => 'solange',
        'reserved_slugs' => [
            'www', 'app', 'api', 'admin', 'signup', 'login', 'mail', 'ftp',
            'localhost', 'solangebox', 'solange', 'kaleki', 'static', 'assets',
        ],
    ],
    'payment' => [
        'provider' => 'sandbox',
    ],
    'upload' => [
        'max_bytes' => 4 * 1024 * 1024,
        'mimes' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ],
    ],
];
