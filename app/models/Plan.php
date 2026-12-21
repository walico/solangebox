<?php

declare(strict_types=1);

final class Plan
{
    public static function all(bool $activeOnly = false): array
    {
        $sql = 'SELECT * FROM plans';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY price_monthly ASC, name ASC';
        return Shop::central()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Shop::central()->prepare('SELECT * FROM plans WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findBySlug(string $slug): ?array
    {
        $stmt = Shop::central()->prepare('SELECT * FROM plans WHERE slug = :slug');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $stmt = Shop::central()->prepare(
            'INSERT INTO plans (slug, name, price_monthly, max_users, max_products, features_json, is_active)
             VALUES (:slug, :name, :price_monthly, :max_users, :max_products, :features_json, :is_active)'
        );
        $stmt->execute(self::bind($data));
        return (int) Shop::central()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $payload = self::bind($data);
        $payload['id'] = $id;
        Shop::central()->prepare(
            'UPDATE plans
             SET slug = :slug, name = :name, price_monthly = :price_monthly,
                 max_users = :max_users, max_products = :max_products,
                 features_json = :features_json, is_active = :is_active
             WHERE id = :id'
        )->execute($payload);
    }

    public static function shopCount(int $planId): int
    {
        $stmt = Shop::central()->prepare('SELECT COUNT(*) FROM shops WHERE plan_id = :id');
        $stmt->execute(['id' => $planId]);
        return (int) $stmt->fetchColumn();
    }

    public static function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = slugify($slug);
        $try = $base;
        $n = 2;
        while (true) {
            $sql = 'SELECT id FROM plans WHERE slug = :slug';
            $params = ['slug' => $try];
            if ($ignoreId) {
                $sql .= ' AND id != :id';
                $params['id'] = $ignoreId;
            }
            $stmt = Shop::central()->prepare($sql);
            $stmt->execute($params);
            if (!$stmt->fetch()) {
                return $try;
            }
            $try = $base . '-' . $n;
            $n++;
        }
    }

    /** @return array<string, mixed> */
    private static function bind(array $data): array
    {
        return [
            'slug' => $data['slug'],
            'name' => $data['name'],
            'price_monthly' => max(0, (int) $data['price_monthly']),
            'max_users' => (int) $data['max_users'],
            'max_products' => (int) $data['max_products'],
            'features_json' => $data['features_json'] ?? null,
            'is_active' => !empty($data['is_active']) ? 1 : 0,
        ];
    }
}
