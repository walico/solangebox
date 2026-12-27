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
        $slug = self::uniqueSlug((string) ($input['slug'] ?? ''), $shopName);
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $confirm = (string) ($input['password_confirm'] ?? $password);
        $adminName = trim((string) ($input['admin_name'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $website = self::normalizeWebsite((string) ($input['website'] ?? ''));
        $industry = trim((string) ($input['industry'] ?? ''));
        $country = trim((string) ($input['country'] ?? ''));
        $about = trim((string) ($input['about'] ?? ''));
        $planSlug = strtolower(trim((string) ($input['plan'] ?? 'starter')));
        $currency = strtoupper(trim((string) ($input['currency'] ?? 'MWK')));
        if (!in_array($currency, ['MWK', 'USD', 'ZAR', 'GBP'], true)) {
            $currency = 'MWK';
        }
        if (mb_strlen($industry) > 80) {
            $industry = mb_substr($industry, 0, 80);
        }
        if (mb_strlen($country) > 80) {
            $country = mb_substr($country, 0, 80);
        }

        $errors = [];
        if ($adminName === '' || mb_strlen($adminName) > 80) {
            $errors[] = 'Enter the admin name.';
        }
        $phoneDigits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
            $errors[] = 'Enter a phone number.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid admin email.';
        }
        if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
            $errors[] = 'Enter a valid website link, or leave it blank.';
        }
        if ($shopName === '' || mb_strlen($shopName) > 80) {
            $errors[] = 'Enter a shop name of up to 80 characters.';
        }
        if (mb_strlen($about) > 500) {
            $errors[] = 'Keep the shop description to 500 characters.';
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
        } elseif (Shop::usernameTaken($username)) {
            $errors[] = 'That username is already in use.';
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
        $theme = (string) config('platform.default_theme', 'shoppane');

        $central = Shop::central();
        if (self::slugTaken($central, $slug) || self::hostTaken($central, $host)) {
            $slug = self::uniqueSlug($slug, $shopName);
            $host = $slug . '.' . $baseDomain;
            $dbFile = $slug . '.sqlite';
        }

        $planId = self::planIdForSlug($central, $planSlug);
        $shopId = 0;

        try {
            $central->beginTransaction();
            $central->prepare(
                'INSERT INTO shops (slug, name, theme, db_file, status, plan_id, billing_status)
                 VALUES (:slug, :name, :theme, :db_file, :status, :plan_id, :billing_status)'
            )->execute([
                'slug' => $slug,
                'name' => $shopName,
                'theme' => $theme,
                'db_file' => $dbFile,
                'status' => 'active',
                'plan_id' => $planId,
                'billing_status' => 'trial',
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
            self::provisionShopDatabase($dbFile, $shopName, $username, $password, [
                'admin_name' => $adminName,
                'phone' => $phone,
                'email' => $email,
                'website' => $website,
                'industry' => $industry,
                'country' => $country,
                'about' => $about !== '' ? $about : $shopName . ' is ready for its first products.',
                'currency' => $currency,
            ]);
        } catch (Throwable $e) {
            $central->prepare('DELETE FROM shops WHERE id = :id')->execute(['id' => $shopId]);
            @unlink(ROOT_PATH . '/storage/shops/' . $dbFile);
            @unlink(ROOT_PATH . '/storage/shops/' . $dbFile . '-wal');
            @unlink(ROOT_PATH . '/storage/shops/' . $dbFile . '-shm');
            throw new RuntimeException('Could not create the shop database. Check storage/shops permissions.', 0, $e);
        }

        BillingService::startTrial($shopId, $planId);
        if ($email !== '') {
            Mailer::send(
                $email,
                'Your ShopPane shop is ready',
                "Welcome to ShopPane.\n\n{$shopName} is ready at {$host}.\nYour free trial lasts " . BillingService::trialDays() . " days.\nSign in: " . tenant_absolute_url($host, 'admin/login')
            );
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

    public static function normalizeWebsite(string $website): string
    {
        $website = trim($website);
        if ($website === '') {
            return '';
        }
        if (!preg_match('#^https?://#i', $website)) {
            $website = 'https://' . $website;
        }
        return $website;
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

    public static function uniqueSlug(string $slug, string $fallbackName = ''): string
    {
        $base = self::normalizeSlug($slug, $fallbackName);
        if ($base === '') {
            $base = 'shop';
        }

        $central = Shop::central();
        $baseDomain = strtolower(trim((string) config('platform.tenant_base_domain', 'localhost')));
        $candidate = $base;
        $n = 2;
        while (
            self::isReserved($candidate)
            || self::slugTaken($central, $candidate)
            || self::hostTaken($central, $candidate . '.' . $baseDomain)
        ) {
            $suffix = '-' . $n;
            $candidate = rtrim(substr($base, 0, max(1, 40 - strlen($suffix))), '-') . $suffix;
            $n += 1;
            if ($n > 1000) {
                throw new RuntimeException('Could not assign a shop address. Please try again.');
            }
        }

        return $candidate;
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

    private static function planIdForSlug(PDO $central, string $slug): ?int
    {
        if ($slug !== '') {
            $stmt = $central->prepare('SELECT id FROM plans WHERE slug = :slug AND is_active = 1 LIMIT 1');
            $stmt->execute(['slug' => $slug]);
            $id = $stmt->fetchColumn();
            if ($id) {
                return (int) $id;
            }
        }
        return self::defaultPlanId($central);
    }

    private static function defaultPlanId(PDO $central): ?int
    {
        $id = $central->query("SELECT id FROM plans WHERE slug = 'starter' AND is_active = 1 LIMIT 1")->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $id = $central->query("SELECT id FROM plans WHERE is_active = 1 ORDER BY price_monthly ASC LIMIT 1")->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $central->prepare(
            'INSERT INTO plans (slug, name, price_monthly, max_users, max_products, is_active)
             VALUES (:slug, :name, :price_monthly, :max_users, :max_products, 1)'
        )->execute([
            'slug' => 'starter',
            'name' => 'Starter',
            'price_monthly' => 15000,
            'max_users' => 2,
            'max_products' => 50,
        ]);
        return (int) $central->lastInsertId();
    }

    /** @param array<string, string> $profile */
    private static function provisionShopDatabase(
        string $dbFile,
        string $shopName,
        string $username,
        string $password,
        array $profile = []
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
        migrate_database($pdo);

        $pdo->beginTransaction();
        $currency = $profile['currency'] ?? (string) config('currency', 'MWK');
        $symbols = ['MWK' => 'MK', 'USD' => '$', 'ZAR' => 'R', 'GBP' => '£'];
        $stmt = $pdo->prepare('INSERT INTO settings (key, value) VALUES (:key, :value)');
        foreach ([
            'shop_name' => $shopName,
            'tagline' => 'Your shop is ready.',
            'currency' => $currency,
            'currency_symbol' => $symbols[$currency] ?? (string) config('currency_symbol', 'MK'),
            'payment_mode' => 'sandbox',
            'about' => $profile['about'] ?? ($shopName . ' is ready for its first products.'),
            'email' => $profile['email'] ?? '',
            'phone' => $profile['phone'] ?? '',
            'website' => $profile['website'] ?? '',
            'admin_name' => $profile['admin_name'] ?? '',
            'industry' => $profile['industry'] ?? '',
            'country' => $profile['country'] ?? '',
        ] as $key => $value) {
            $stmt->execute(['key' => $key, 'value' => $value]);
        }

        $pdo->prepare(
            'INSERT INTO admin_users (username, password_hash, full_name, email, role, permissions_json, is_active)
             VALUES (:u, :p, :n, :e, :role, :perms, 1)'
        )->execute([
            'u' => $username,
            'p' => password_hash($password, PASSWORD_DEFAULT),
            'n' => $profile['admin_name'] ?? '',
            'e' => $profile['email'] ?? '',
            'role' => 'owner',
            'perms' => Permissions::encode(Permissions::allKeys()),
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
