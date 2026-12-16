<?php

declare(strict_types=1);

final class Shop
{
    public static function resolve(): void
    {
        $host = self::host();
        $stmt = self::central()->prepare(
            'SELECT s.*
             FROM shops s
             JOIN shop_domains d ON d.shop_id = s.id
             WHERE d.host = :host AND s.status = :status
             LIMIT 1'
        );
        $stmt->execute(['host' => $host, 'status' => 'active']);
        $shop = $stmt->fetch();
        if (!$shop) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Shop not found';
            exit;
        }

        $shop['db_file'] = self::safeDbFile((string) $shop['db_file']);
        $GLOBALS['shop'] = $shop;
    }

    /** @return array<string, mixed> */
    public static function current(): array
    {
        if (!isset($GLOBALS['shop']) || !is_array($GLOBALS['shop'])) {
            throw new RuntimeException('Shop is not resolved.');
        }
        return $GLOBALS['shop'];
    }

    public static function id(): int
    {
        return (int) self::current()['id'];
    }

    public static function slug(): string
    {
        $slug = preg_replace('/[^a-z0-9_-]/i', '', (string) self::current()['slug']) ?? '';
        return $slug !== '' ? $slug : 'shop';
    }

    public static function host(): string
    {
        $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;
        return $host;
    }

    /** @return list<string> */
    public static function enabledAddons(): array
    {
        $stmt = self::central()->prepare(
            'SELECT addon FROM shop_addons WHERE shop_id = :id AND enabled = 1 ORDER BY addon'
        );
        $stmt->execute(['id' => self::id()]);
        return array_map(static fn (array $row): string => (string) $row['addon'], $stmt->fetchAll());
    }

    public static function central(): PDO
    {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $dir = ROOT_PATH . '/storage';
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create the storage folder.');
        }

        $path = $dir . '/central.sqlite';
        $needsInstall = !is_file($path) || filesize($path) === 0;
        @chmod($dir, 0777);
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');

        @chmod($path, 0666);
        if ($needsInstall) {
            $schema = file_get_contents(ROOT_PATH . '/central.sql');
            if ($schema === false) {
                throw new RuntimeException('Unable to read central.sql');
            }
            $pdo->exec($schema);
            self::seedCentral($pdo);
        }

        return $pdo;
    }

    private static function seedCentral(PDO $pdo): void
    {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO plans (slug, name) VALUES (:slug, :name)')
            ->execute(['slug' => 'standard', 'name' => 'Standard']);
        $planId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            'INSERT INTO shops (slug, name, theme, db_file, status, plan_id)
             VALUES (:slug, :name, :theme, :db_file, :status, :plan_id)'
        )->execute([
            'slug' => 'solangebox',
            'name' => 'Kaleki',
            'theme' => 'solange',
            'db_file' => 'solangebox.sqlite',
            'status' => 'active',
            'plan_id' => $planId,
        ]);
        $shopId = (int) $pdo->lastInsertId();

        $domain = $pdo->prepare('INSERT INTO shop_domains (shop_id, host) VALUES (:shop_id, :host)');
        $domain->execute(['shop_id' => $shopId, 'host' => 'localhost']);
        $domain->execute(['shop_id' => $shopId, 'host' => '127.0.0.1']);
        $pdo->commit();
    }

    private static function safeDbFile(string $file): string
    {
        $file = basename($file);
        if (!preg_match('/^[a-z0-9_-]+\.sqlite$/', $file)) {
            throw new RuntimeException('Invalid shop database.');
        }
        return $file;
    }
}
