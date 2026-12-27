<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run this script from the command line.\n");
    exit(1);
}

$root = dirname(__DIR__);
$stamp = date('Ymd-His');
$dest = $root . '/storage/backups/' . $stamp;
if (!is_dir($dest) && !mkdir($dest, 0775, true) && !is_dir($dest)) {
    fwrite(STDERR, "Could not create {$dest}\n");
    exit(1);
}

$copySqlite = static function (string $source, string $target): void {
    if (!is_file($source)) {
        return;
    }
    $pdo = new PDO('sqlite:' . $source, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $quoted = str_replace("'", "''", $target);
    $pdo->exec("VACUUM INTO '" . $quoted . "'");
};

$copySqlite($root . '/storage/central.sqlite', $dest . '/central.sqlite');

$shopDir = $root . '/storage/shops';
if (is_dir($shopDir)) {
    $shopDest = $dest . '/shops';
    if (!is_dir($shopDest) && !mkdir($shopDest, 0775, true) && !is_dir($shopDest)) {
        fwrite(STDERR, "Could not create {$shopDest}\n");
        exit(1);
    }
    foreach (glob($shopDir . '/*.sqlite') ?: [] as $file) {
        $copySqlite($file, $shopDest . '/' . basename($file));
    }
}

echo "Backup written to {$dest}\n";
