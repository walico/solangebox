<?php

declare(strict_types=1);

$config = [
    'app_name' => 'ShopPane',
    'env' => 'local',
    'timezone' => 'Africa/Blantyre',
    'currency' => 'MWK',
    'currency_symbol' => 'MK',
    'platform' => [
        'name' => 'ShopPane',
        // Apex hosts show the ShopPane system site (not a shop).
        'hosts' => ['localhost', '127.0.0.1'],
        // New shops get {slug}.{tenant_base_domain}, e.g. acme.localhost
        'tenant_base_domain' => 'localhost',
        'default_theme' => 'shoppane',
        'reserved_slugs' => [
            'www', 'app', 'api', 'admin', 'signup', 'login', 'mail', 'ftp',
            'localhost', 'shoppane', 'kaleki', 'static', 'assets',
        ],
    ],
    'payment' => [
        'provider' => 'sandbox',
    ],
    'paychangu' => [
        'public_key' => '',
        'secret_key' => '',
        'webhook_secret' => '',
        'callback_url' => '',
        'mode' => 'test',
    ],
    'billing' => [
        'trial_days' => 14,
        'grace_days' => 7,
        'provider' => 'sandbox',
    ],
    'mail' => [
        'driver' => 'log',
        'from' => 'noreply@shoppane.local',
        'from_name' => 'ShopPane',
        'smtp' => [
            'host' => '',
            'port' => 587,
            'username' => '',
            'password' => '',
            'encryption' => 'tls',
        ],
    ],
    'security' => [
        'login_max_attempts' => 8,
        'login_window_minutes' => 15,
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

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}

return $config;
