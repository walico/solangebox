<?php

declare(strict_types=1);

final class Shop
{
    public static function resolve(): void
    {
        $host = self::host();
        $stmt = self::central()->prepare(
            'SELECT s.*, d.verified, d.is_custom
             FROM shops s
             JOIN shop_domains d ON d.shop_id = s.id
             WHERE d.host = :host
             LIMIT 1'
        );
        $stmt->execute(['host' => $host]);
        $shop = $stmt->fetch();
        if (!$shop || ((int) ($shop['is_custom'] ?? 0) === 1 && (int) ($shop['verified'] ?? 0) !== 1)) {
            self::renderUnavailable('Shop not found', 'This shop address is not available.', 404);
        }
        if (($shop['status'] ?? '') !== 'active') {
            self::renderUnavailable(
                (string) ($shop['name'] ?? 'This shop') . ' is unavailable',
                'This shop is temporarily closed. Please check back later.',
                503
            );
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

    /**
     * Open another shop's database without making it the current shop.
     * Used by the platform login to check a shop admin's password.
     */
    public static function openDatabaseFile(string $dbFile): ?PDO
    {
        $path = ROOT_PATH . '/storage/shops/' . self::safeDbFile($dbFile);
        if (!is_file($path) || filesize($path) === 0) {
            return null;
        }

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        migrate_database($pdo);
        return $pdo;
    }

    /**
     * Check whether a username is already taken by a superadmin or by any shop's admin_users.
     * Pass $ignoreShopId + $ignoreUserId when updating an existing shop admin user.
     */
    public static function usernameTaken(string $username, ?int $ignoreShopId = null, ?int $ignoreUserId = null): bool
    {
        $needle = strtolower(trim($username));
        if ($needle === '') {
            return false;
        }

        $central = self::central();
        $stmt = $central->prepare('SELECT 1 FROM superadmin_users WHERE LOWER(username) = :u LIMIT 1');
        $stmt->execute(['u' => $needle]);
        if ($stmt->fetchColumn()) {
            return true;
        }

        foreach ($central->query('SELECT id, db_file FROM shops')->fetchAll() as $shop) {
            $pdo = self::openDatabaseFile((string) $shop['db_file']);
            if ($pdo === null) {
                continue;
            }
            $uStmt = $pdo->prepare('SELECT id FROM admin_users WHERE LOWER(username) = :u LIMIT 1');
            $uStmt->execute(['u' => $needle]);
            $foundId = $uStmt->fetchColumn();
            if ($foundId === false) {
                continue;
            }
            if ($ignoreShopId !== null && $ignoreUserId !== null
                && (int) $shop['id'] === $ignoreShopId && (int) $foundId === $ignoreUserId) {
                continue;
            }
            return true;
        }

        return false;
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

    /** @return array{grant:list<string>, revoke:list<string>} */
    public static function featureOverrides(?array $shop = null): array
    {
        $shop ??= self::current();
        $raw = (string) ($shop['feature_overrides_json'] ?? '');
        $decoded = $raw !== '' ? json_decode($raw, true) : [];
        if (!is_array($decoded)) {
            $decoded = [];
        }
        return [
            'grant' => Feature::normalize($decoded['grant'] ?? []),
            'revoke' => Feature::normalize($decoded['revoke'] ?? []),
        ];
    }

    public static function hasFeature(string $key, ?array $shop = null): bool
    {
        if (!Feature::exists($key)) {
            return false;
        }
        $shop ??= (isset($GLOBALS['shop']) && is_array($GLOBALS['shop']) ? $GLOBALS['shop'] : null);
        if (!$shop) {
            return false;
        }

        $overrides = self::featureOverrides($shop);
        if (in_array($key, $overrides['revoke'], true)) {
            return false;
        }
        if (in_array($key, $overrides['grant'], true)) {
            return true;
        }

        $planId = (int) ($shop['plan_id'] ?? 0);
        $plan = $planId > 0 ? Plan::find($planId) : (Plan::findBySlug('growth') ?? Plan::findBySlug('starter'));
        if (in_array($key, Plan::modules($plan), true)) {
            return true;
        }

        if (in_array($key, Feature::addonKeys(), true)) {
            $stmt = self::central()->prepare(
                'SELECT enabled FROM shop_addons WHERE shop_id = :id AND addon = :addon LIMIT 1'
            );
            $stmt->execute(['id' => (int) $shop['id'], 'addon' => $key]);
            return (int) $stmt->fetchColumn() === 1;
        }

        return false;
    }

    public static function setFeatureOverride(int $shopId, string $key, string $mode): void
    {
        if (!Feature::exists($key)) {
            throw new InvalidArgumentException('Unknown feature.');
        }
        if (!in_array($mode, ['default', 'grant', 'revoke'], true)) {
            throw new InvalidArgumentException('Choose default, grant, or revoke.');
        }
        $stmt = self::central()->prepare('SELECT feature_overrides_json FROM shops WHERE id = :id');
        $stmt->execute(['id' => $shopId]);
        $raw = (string) ($stmt->fetchColumn() ?: '');
        $decoded = $raw !== '' ? json_decode($raw, true) : [];
        if (!is_array($decoded)) {
            $decoded = [];
        }
        $grant = Feature::normalize($decoded['grant'] ?? []);
        $revoke = Feature::normalize($decoded['revoke'] ?? []);
        $grant = array_values(array_filter($grant, static fn ($item) => $item !== $key));
        $revoke = array_values(array_filter($revoke, static fn ($item) => $item !== $key));
        if ($mode === 'grant') {
            $grant[] = $key;
        } elseif ($mode === 'revoke') {
            $revoke[] = $key;
        }
        self::central()->prepare('UPDATE shops SET feature_overrides_json = :json WHERE id = :id')->execute([
            'json' => json_encode(['grant' => $grant, 'revoke' => $revoke], JSON_UNESCAPED_UNICODE),
            'id' => $shopId,
        ]);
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

    private static function renderUnavailable(string $title, string $message, int $code): never
    {
        http_response_code($code);
        header('Content-Type: text/html; charset=utf-8');
        $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $safeTitle . '</title></head><body style="font-family:Inter,sans-serif;background:#fafafa;color:#2f3138;display:grid;place-items:center;min-height:100vh;margin:0"><main style="max-width:420px;padding:32px;background:#fff;border:1px solid #ececec;border-radius:16px"><h1 style="margin:0 0 8px;font-size:1.4rem">' . $safeTitle . '</h1><p style="margin:0;color:#878787">' . $safeMessage . '</p></main></body></html>';
        exit;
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
