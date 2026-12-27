<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run this script from the command line.\n");
    exit(1);
}

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$sessionDir = dirname(__DIR__) . '/storage/sessions';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0775, true);
}
session_save_path($sessionDir);

require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/scripts/seed-demo-lib.php';

$shopSlug = '';
$force = false;
$remove = false;
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--force') {
        $force = true;
    } elseif ($arg === '--remove') {
        $remove = true;
    } elseif (str_starts_with($arg, '--shop=')) {
        $shopSlug = substr($arg, 7);
    }
}

if ($shopSlug === '') {
    fwrite(STDERR, "Usage: php scripts/seed-demo.php --shop=slug [--force] [--remove]\n");
    exit(1);
}

$stmt = Shop::central()->prepare('SELECT id, slug FROM shops WHERE slug = :slug');
$stmt->execute(['slug' => $shopSlug]);
$shop = $stmt->fetch();
if (!$shop) {
    fwrite(STDERR, "Shop not found.\n");
    exit(1);
}

if ($remove) {
    $n = DemoSeeder::remove((int) $shop['id']);
    echo "Removed demo rows for {$shop['slug']} ({$n}).\n";
    exit(0);
}

DemoSeeder::seed((int) $shop['id'], $force);
echo "Demo data added for {$shop['slug']}.\n";
