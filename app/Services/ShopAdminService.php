<?php

declare(strict_types=1);

final class ShopAdminService
{
    public static function all(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['status']) && in_array($filters['status'], ['active', 'disabled'], true)) {
            $where[] = 's.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['plan_id'])) {
            $where[] = 's.plan_id = :plan_id';
            $params['plan_id'] = (int) $filters['plan_id'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(s.name LIKE :q OR s.slug LIKE :q OR IFNULL(d.host, \'\') LIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }
        $sql = 'SELECT s.*, p.name AS plan_name, p.slug AS plan_slug, p.max_users, p.price_monthly,
                       (SELECT host FROM shop_domains WHERE shop_id = s.id AND verified = 1 ORDER BY is_custom ASC, id ASC LIMIT 1) AS host
                FROM shops s
                LEFT JOIN plans p ON p.id = s.plan_id
                LEFT JOIN shop_domains d ON d.shop_id = s.id
                WHERE ' . implode(' AND ', $where) . '
                GROUP BY s.id
                ORDER BY s.created_at DESC, s.id DESC';
        $stmt = Shop::central()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['user_count'] = self::userCount((string) $row['db_file']);
            $row['addons'] = self::addons((int) $row['id']);
        }
        unset($row);
        return $rows;
    }

    public static function find(int $id): ?array
    {
        $stmt = Shop::central()->prepare(
            'SELECT s.*, p.name AS plan_name, p.max_users, p.price_monthly,
                    (SELECT host FROM shop_domains WHERE shop_id = s.id AND verified = 1 ORDER BY is_custom ASC, id ASC LIMIT 1) AS host
             FROM shops s
             LEFT JOIN plans p ON p.id = s.plan_id
             WHERE s.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['user_count'] = self::userCount((string) $row['db_file']);
        $row['addons'] = self::addons((int) $row['id']);
        $row['owner'] = self::ownerProfile((string) $row['db_file']);
        $row['staff'] = self::staff((string) $row['db_file']);
        $row['domains'] = self::domains((int) $row['id']);
        return $row;
    }

    /** @return array{admin_name:string,email:string,phone:string} */
    public static function ownerProfile(string $dbFile): array
    {
        $out = ['admin_name' => '', 'email' => '', 'phone' => ''];
        $pdo = Shop::openDatabaseFile($dbFile);
        if ($pdo === null) {
            return $out;
        }
        try {
            foreach ($pdo->query("SELECT key, value FROM settings WHERE key IN ('admin_name', 'email', 'phone')")->fetchAll() as $row) {
                $out[(string) $row['key']] = (string) $row['value'];
            }
        } catch (Throwable) {
        }
        return $out;
    }

    /** @return list<array<string, mixed>> */
    public static function staff(string $dbFile): array
    {
        $pdo = Shop::openDatabaseFile($dbFile);
        if ($pdo === null) {
            return [];
        }
        try {
            $locked = isset(sqlite_columns($pdo, 'admin_users')['pin_locked']) ? 'pin_locked' : '0 AS pin_locked';
            return $pdo->query(
                'SELECT id, username, full_name, email, role, is_active, ' . $locked . ' FROM admin_users ORDER BY role = \'owner\' DESC, username ASC'
            )->fetchAll();
        } catch (Throwable) {
            return [];
        }
    }

    public static function unlockOwner(int $shopId, int $userId): void
    {
        $shop = self::find($shopId);
        if (!$shop) {
            throw new RuntimeException('Shop not found.');
        }
        $pdo = Shop::openDatabaseFile((string) $shop['db_file']);
        if ($pdo === null) {
            throw new RuntimeException('Could not open the shop database.');
        }
        $stmt = $pdo->prepare("UPDATE admin_users SET pin_locked = 0, pin_failed_attempts = 0 WHERE id = ? AND role = 'owner' AND pin_locked = 1");
        $stmt->execute([$userId]);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('This owner account is not locked.');
        }
    }

    public static function setStaffActive(int $shopId, int $userId, bool $active): void
    {
        $shop = self::find($shopId);
        if (!$shop) {
            throw new RuntimeException('Shop not found.');
        }
        $pdo = Shop::openDatabaseFile((string) $shop['db_file']);
        if ($pdo === null) {
            throw new RuntimeException('Could not open the shop database.');
        }
        $stmt = $pdo->prepare('SELECT role FROM admin_users WHERE id = :id');
        $stmt->execute(['id' => $userId]);
        $role = (string) $stmt->fetchColumn();
        if ($role === 'owner' && !$active) {
            throw new InvalidArgumentException('The shop owner cannot be deactivated.');
        }
        $pdo->prepare('UPDATE admin_users SET is_active = :active WHERE id = :id')
            ->execute(['active' => $active ? 1 : 0, 'id' => $userId]);
    }

    public static function ownerUserId(int $shopId): ?int
    {
        $shop = self::find($shopId);
        if (!$shop) {
            return null;
        }
        foreach ($shop['staff'] as $member) {
            if (($member['role'] ?? '') === 'owner' && (int) ($member['is_active'] ?? 1) === 1) {
                return (int) $member['id'];
            }
        }
        return null;
    }

    /** @return list<array<string, mixed>> */
    public static function domains(int $shopId): array
    {
        $stmt = Shop::central()->prepare('SELECT * FROM shop_domains WHERE shop_id = :id ORDER BY is_custom ASC, id ASC');
        $stmt->execute(['id' => $shopId]);
        return $stmt->fetchAll();
    }

    public static function addCustomDomain(int $shopId, string $host): void
    {
        $shop = self::find($shopId);
        if (!$shop) {
            throw new RuntimeException('Shop not found.');
        }
        if (empty($shop['addons']['custom_domain'])) {
            throw new InvalidArgumentException('Turn on the custom domain add-on first.');
        }
        $host = strtolower(trim($host));
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;
        if ($host === '' || !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $host)) {
            throw new InvalidArgumentException('Enter a valid domain, for example shop.example.com.');
        }
        $token = 'shoppane-verify=' . unique_token(8);
        Shop::central()->prepare(
            'INSERT INTO shop_domains (shop_id, host, is_custom, verified, verify_token)
             VALUES (:shop_id, :host, 1, 0, :token)'
        )->execute([
            'shop_id' => $shopId,
            'host' => $host,
            'token' => $token,
        ]);
    }

    public static function verifyCustomDomain(int $shopId, int $domainId): void
    {
        $stmt = Shop::central()->prepare(
            'SELECT * FROM shop_domains WHERE id = :id AND shop_id = :shop_id AND is_custom = 1'
        );
        $stmt->execute(['id' => $domainId, 'shop_id' => $shopId]);
        $domain = $stmt->fetch();
        if (!$domain) {
            throw new RuntimeException('Domain not found.');
        }
        $token = (string) ($domain['verify_token'] ?? '');
        $records = @dns_get_record((string) $domain['host'], DNS_TXT) ?: [];
        $ok = false;
        foreach ($records as $record) {
            $txt = (string) ($record['txt'] ?? '');
            if ($token !== '' && str_contains($txt, $token)) {
                $ok = true;
                break;
            }
        }
        if (!$ok) {
            throw new RuntimeException('DNS TXT record not found yet. Add ' . $token . ' and try again.');
        }
        Shop::central()->prepare('UPDATE shop_domains SET verified = 1 WHERE id = :id')
            ->execute(['id' => $domainId]);
    }

    public static function removeCustomDomain(int $shopId, int $domainId): void
    {
        Shop::central()->prepare(
            'DELETE FROM shop_domains WHERE id = :id AND shop_id = :shop_id AND is_custom = 1'
        )->execute(['id' => $domainId, 'shop_id' => $shopId]);
    }

    public static function exportPath(int $shopId): string
    {
        $shop = self::find($shopId);
        if (!$shop) {
            throw new RuntimeException('Shop not found.');
        }
        $path = ROOT_PATH . '/storage/shops/' . basename((string) $shop['db_file']);
        if (!is_file($path)) {
            throw new RuntimeException('Shop database is missing.');
        }
        return $path;
    }

    public static function delete(int $shopId, string $confirmSlug): void
    {
        $shop = self::find($shopId);
        if (!$shop) {
            throw new RuntimeException('Shop not found.');
        }
        if (in_array((string) $shop['slug'], ['kaleki', 'no9-studio'], true)) {
            throw new InvalidArgumentException('This shop is protected and cannot be deleted.');
        }
        if (!hash_equals((string) $shop['slug'], trim($confirmSlug))) {
            throw new InvalidArgumentException('Type the shop slug to confirm deletion.');
        }
        $db = ROOT_PATH . '/storage/shops/' . basename((string) $shop['db_file']);
        Shop::central()->prepare('DELETE FROM shops WHERE id = :id')->execute(['id' => $shopId]);
        foreach ([$db, $db . '-wal', $db . '-shm'] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $uploadDir = PUBLIC_PATH . '/uploads/shops/' . preg_replace('/[^a-z0-9_-]/i', '', (string) $shop['slug']);
        if (is_dir($uploadDir)) {
            self::removeDir($uploadDir);
        }
    }

    private static function removeDir(string $dir): void
    {
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                self::removeDir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }

    public static function setStatus(int $id, string $status): void
    {
        if (!in_array($status, ['active', 'disabled'], true)) {
            throw new InvalidArgumentException('Invalid shop status.');
        }
        $shop = self::find($id);
        Shop::central()->prepare('UPDATE shops SET status = :status WHERE id = :id')
            ->execute(['id' => $id, 'status' => $status]);
        if ($shop && $status === 'disabled' && ($shop['status'] ?? '') !== 'disabled') {
            $email = (string) (($shop['owner']['email'] ?? '') ?: '');
            if ($email !== '') {
                Mailer::send(
                    $email,
                    $shop['name'] . ' is suspended',
                    "Your ShopPane shop {$shop['name']} has been suspended.\nContact the platform owner if you need it reopened."
                );
            }
        }
    }

    public static function setPlan(int $id, int $planId): void
    {
        if (!Plan::find($planId)) {
            throw new InvalidArgumentException('Choose a valid package.');
        }
        Shop::central()->prepare('UPDATE shops SET plan_id = :plan_id WHERE id = :id')
            ->execute(['id' => $id, 'plan_id' => $planId]);
    }

    public static function setAddon(int $shopId, string $addon, bool $enabled): void
    {
        $addon = preg_replace('/[^a-z0-9_-]/i', '', $addon) ?? '';
        if ($addon === '') {
            return;
        }
        Shop::central()->prepare(
            'INSERT INTO shop_addons (shop_id, addon, enabled) VALUES (:shop_id, :addon, :enabled)
             ON CONFLICT(shop_id, addon) DO UPDATE SET enabled = excluded.enabled'
        )->execute([
            'shop_id' => $shopId,
            'addon' => $addon,
            'enabled' => $enabled ? 1 : 0,
        ]);
    }

    /** @return list<string> */
    public static function knownAddons(): array
    {
        return ['blog', 'whatsapp', 'custom_domain'];
    }

    public static function userCount(string $dbFile): int
    {
        $path = ROOT_PATH . '/storage/shops/' . basename($dbFile);
        if (!is_file($path)) {
            return 0;
        }
        try {
            $pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            if (!sqlite_has_table($pdo, 'admin_users')) {
                return 0;
            }
            $cols = sqlite_columns($pdo, 'admin_users');
            if (isset($cols['is_active'])) {
                return (int) $pdo->query('SELECT COUNT(*) FROM admin_users WHERE is_active = 1')->fetchColumn();
            }
            return (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
    }

    /** @return array<string, int> */
    private static function addons(int $shopId): array
    {
        $stmt = Shop::central()->prepare('SELECT addon, enabled FROM shop_addons WHERE shop_id = :id');
        $stmt->execute(['id' => $shopId]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[(string) $row['addon']] = (int) $row['enabled'];
        }
        return $out;
    }
}
