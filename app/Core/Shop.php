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
        migrate_central($pdo);

        return $pdo;
    }

    /** @return array<string, mixed> */
    public static function plan(): array
    {
        $planId = (int) (self::current()['plan_id'] ?? 0);
        if ($planId > 0) {
            $plan = Plan::find($planId);
            if ($plan) {
                return $plan;
            }
        }
        $fallback = Plan::findBySlug('growth') ?? Plan::findBySlug('starter');
        return $fallback ?: [
            'id' => 0,
            'slug' => 'growth',
            'name' => 'Growth',
            'price_monthly' => 0,
            'max_users' => 5,
            'max_products' => -1,
            'is_active' => 1,
        ];
    }

    public static function seatLimit(): int
    {
        return (int) (self::plan()['max_users'] ?? 1);
    }

    public static function seatsAvailable(): bool
    {
        $limit = self::seatLimit();
        if ($limit < 0) {
            return true;
        }
        return AdminUser::countActive() < $limit;
    }

    private static function seedCentral(PDO $pdo): void
    {
        $pdo->beginTransaction();
        $pdo->prepare(
            'INSERT INTO plans (slug, name, price_monthly, max_users, max_products, is_active)
             VALUES (:slug, :name, :price_monthly, :max_users, :max_products, 1)'
        )->execute([
            'slug' => 'growth',
            'name' => 'Growth',
            'price_monthly' => 35000,
            'max_users' => 5,
            'max_products' => 500,
        ]);
        $planId = (int) $pdo->lastInsertId();

        $pdo->prepare(
            'INSERT INTO shops (slug, name, theme, db_file, status, plan_id)
             VALUES (:slug, :name, :theme, :db_file, :status, :plan_id)'
        )->execute([
            'slug' => 'kaleki',
            'name' => 'Kaleki',
            'theme' => 'shoppane',
            'db_file' => 'solangebox.sqlite',
            'status' => 'active',
            'plan_id' => $planId,
        ]);
        $shopId = (int) $pdo->lastInsertId();

        $domain = $pdo->prepare('INSERT INTO shop_domains (shop_id, host) VALUES (:shop_id, :host)');
        $domain->execute(['shop_id' => $shopId, 'host' => 'kaleki.localhost']);
        $pdo->commit();
    }

    /** Move Kaleki off the platform hosts onto kaleki.localhost (keeps the same product database). */
    public static function migrateKalekiToOwnHost(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $pdo = self::central();
        $platformClash = (int) $pdo->query(
            "SELECT COUNT(*) FROM shop_domains WHERE host IN ('localhost', '127.0.0.1')"
        )->fetchColumn();
        $legacySlug = (int) $pdo->query(
            "SELECT COUNT(*) FROM shops WHERE slug = 'solangebox'"
        )->fetchColumn();
        $hasKalekiHost = (int) $pdo->query(
            "SELECT COUNT(*) FROM shop_domains d
             JOIN shops s ON s.id = d.shop_id
             WHERE d.host = 'kaleki.localhost' AND s.slug = 'kaleki'"
        )->fetchColumn();

        if ($platformClash < 1 && $legacySlug < 1 && $hasKalekiHost > 0) {
            return;
        }

        $stmt = $pdo->prepare(
            "SELECT id FROM shops WHERE slug IN ('kaleki', 'solangebox') ORDER BY id ASC LIMIT 1"
        );
        $stmt->execute();
        $shopId = (int) ($stmt->fetchColumn() ?: 0);
        if ($shopId < 1) {
            return;
        }

        $pdo->prepare(
            "UPDATE shops
             SET slug = 'kaleki', name = 'Kaleki', theme = 'shoppane', db_file = 'solangebox.sqlite', status = 'active'
             WHERE id = :id"
        )->execute(['id' => $shopId]);

        $pdo->prepare("DELETE FROM shop_domains WHERE host IN ('localhost', '127.0.0.1')")->execute();
        $pdo->prepare(
            "DELETE FROM shop_domains WHERE shop_id = :id AND host = 'kaleki.localhost'"
        )->execute(['id' => $shopId]);
        $pdo->prepare('INSERT INTO shop_domains (shop_id, host) VALUES (:shop_id, :host)')
            ->execute(['shop_id' => $shopId, 'host' => 'kaleki.localhost']);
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
