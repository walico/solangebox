<?php

declare(strict_types=1);

final class TenantService
{
    /**
     * @param array{
     *   shop_name:string,
     *   slug?:string,
     *   username:string,
     *   password:string,
     *   password_confirm?:string
     * } $input
     * @return array{shop:array<string,mixed>, host:string, admin_url:string}
     */
    public static function create(array $input): array
    {
        $shopName = trim((string) ($input['shop_name'] ?? ''));
        $slug = self::normalizeSlug((string) ($input['slug'] ?? ''), $shopName);
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $confirm = (string) ($input['password_confirm'] ?? $password);

        $errors = [];
        if ($shopName === '' || mb_strlen($shopName) > 80) {
            $errors[] = 'Enter a shop name of up to 80 characters.';
        }
        if ($slug === '') {
            $errors[] = 'Choose a subdomain made of letters, numbers, and hyphens.';
        } elseif (self::isReserved($slug)) {
            $errors[] = 'That subdomain is reserved. Pick another.';
        }
        if ($username === '' || mb_strlen($username) > 60) {
            $errors[] = 'Choose an admin username of up to 60 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9._@+-]+$/', $username)) {
            $errors[] = 'Use letters, numbers, and . _ @ + - in the username.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Use a password of at least 8 characters.';
        }
        if ($password !== $confirm) {
            $errors[] = 'The passwords do not match.';
        }
        if ($errors) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }

        $baseDomain = strtolower(trim((string) config('platform.tenant_base_domain', 'localhost')));
        $host = $slug . '.' . $baseDomain;
        $dbFile = $slug . '.sqlite';
        $theme = (string) config('platform.default_theme', 'solange');

        $central = Shop::central();
        if (self::slugTaken($central, $slug)) {
            throw new InvalidArgumentException('That subdomain is already taken.');
        }
        if (self::hostTaken($central, $host)) {
            throw new InvalidArgumentException('That shop address is already in use.');
        }

        $planId = self::defaultPlanId($central);
        $shopId = 0;

        try {
            $central->beginTransaction();
            $central->prepare(
                'INSERT INTO shops (slug, name, theme, db_file, status, plan_id)
                 VALUES (:slug, :name, :theme, :db_file, :status, :plan_id)'
            )->execute([
                'slug' => $slug,
                'name' => $shopName,
                'theme' => $theme,
                'db_file' => $dbFile,
                'status' => 'active',
                'plan_id' => $planId,
            ]);
            $shopId = (int) $central->lastInsertId();
            $central->prepare(
                'INSERT INTO shop_domains (shop_id, host) VALUES (:shop_id, :host)'
            )->execute([
                'shop_id' => $shopId,
                'host' => $host,
            ]);
            $central->commit();
        } catch (Throwable $e) {
            if ($central->inTransaction()) {
                $central->rollBack();
            }
            throw new RuntimeException('Could not register the shop. Please try again.', 0, $e);
        }

        try {
            self::provisionShopDatabase($dbFile, $shopName, $username, $password);
        } catch (Throwable $e) {
            $central->prepare('DELETE FROM shops WHERE id = :id')->execute(['id' => $shopId]);
            @unlink(ROOT_PATH . '/storage/shops/' . $dbFile);
            @unlink(ROOT_PATH . '/storage/shops/' . $dbFile . '-wal');
            @unlink(ROOT_PATH . '/storage/shops/' . $dbFile . '-shm');
            throw new RuntimeException('Could not create the shop database. Check storage/shops permissions.', 0, $e);
        }

        $shop = [
            'id' => $shopId,
            'slug' => $slug,
            'name' => $shopName,
            'theme' => $theme,
            'db_file' => $dbFile,
            'status' => 'active',
            'plan_id' => $planId,
        ];

        return [
            'shop' => $shop,
            'host' => $host,
            'admin_url' => tenant_absolute_url($host, 'admin/login'),
            'store_url' => tenant_absolute_url($host, ''),
        ];
    }

    public static function normalizeSlug(string $slug, string $fallbackName = ''): string
    {
        $value = $slug !== '' ? $slug : $fallbackName;
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        $value = trim($value, '-');
        if (strlen($value) > 40) {
            $value = rtrim(substr($value, 0, 40), '-');
        }
        return $value;
    }

    public static function isReserved(string $slug): bool
    {
        $reserved = config('platform.reserved_slugs', []);
        if (!is_array($reserved)) {
            $reserved = [];
        }
        $reserved = array_map(static fn ($item) => strtolower((string) $item), $reserved);
        return in_array(strtolower($slug), $reserved, true);
    }

    private static function slugTaken(PDO $central, string $slug): bool
    {
        $stmt = $central->prepare('SELECT id FROM shops WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        return (bool) $stmt->fetch();
    }

    private static function hostTaken(PDO $central, string $host): bool
    {
        $stmt = $central->prepare('SELECT id FROM shop_domains WHERE host = :host LIMIT 1');
        $stmt->execute(['host' => $host]);
        return (bool) $stmt->fetch();
    }

    private static function defaultPlanId(PDO $central): ?int
    {
        $id = $central->query("SELECT id FROM plans WHERE slug = 'standard' LIMIT 1")->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $central->prepare('INSERT INTO plans (slug, name) VALUES (:slug, :name)')
            ->execute(['slug' => 'standard', 'name' => 'Standard']);
        return (int) $central->lastInsertId();
    }

    private static function provisionShopDatabase(
        string $dbFile,
        string $shopName,
        string $username,
        string $password
    ): void {
        $dir = ROOT_PATH . '/storage/shops';
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create the shop database folder.');
        }
        @chmod($dir, 0777);

        $path = $dir . '/' . basename($dbFile);
        if (is_file($path) && filesize($path) > 0) {
            throw new RuntimeException('That shop database already exists.');
        }

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        @chmod($path, 0666);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');

        $schema = file_get_contents(ROOT_PATH . '/schema.sql');
        if ($schema === false) {
            throw new RuntimeException('Unable to read schema.sql');
        }
        $pdo->exec($schema);

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO settings (key, value) VALUES (:key, :value)');
        foreach ([
            'shop_name' => $shopName,
            'tagline' => 'Your shop is ready.',
            'currency' => (string) config('currency', 'MWK'),
            'currency_symbol' => (string) config('currency_symbol', 'MK'),
            'payment_mode' => 'sandbox',
            'about' => $shopName . ' is ready for its first products.',
        ] as $key => $value) {
            $stmt->execute(['key' => $key, 'value' => $value]);
        }

        $pdo->prepare('INSERT INTO admin_users (username, password_hash) VALUES (:u, :p)')
            ->execute([
                'u' => $username,
                'p' => password_hash($password, PASSWORD_DEFAULT),
            ]);

        $pdo->prepare(
            'INSERT INTO categories (name, slug, parent_id, sort_order)
             VALUES (:name, :slug, NULL, 1)'
        )->execute([
            'name' => 'General',
            'slug' => 'general',
        ]);
        $pdo->commit();
    }
}
