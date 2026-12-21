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
                       (SELECT host FROM shop_domains WHERE shop_id = s.id ORDER BY id ASC LIMIT 1) AS host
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
                    (SELECT host FROM shop_domains WHERE shop_id = s.id ORDER BY id ASC LIMIT 1) AS host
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
        return $row;
    }

    public static function setStatus(int $id, string $status): void
    {
        if (!in_array($status, ['active', 'disabled'], true)) {
            throw new InvalidArgumentException('Invalid shop status.');
        }
        Shop::central()->prepare('UPDATE shops SET status = :status WHERE id = :id')
            ->execute(['id' => $id, 'status' => $status]);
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
