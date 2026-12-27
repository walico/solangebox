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

    /** @return array{modules:list<string>, bullets:list<string>} */
    public static function parseFeatures(?array $plan): array
    {
        $empty = ['modules' => [], 'bullets' => []];
        if (!$plan) {
            return $empty;
        }
        $raw = (string) ($plan['features_json'] ?? '');
        if ($raw === '') {
            $slug = (string) ($plan['slug'] ?? '');
            return [
                'modules' => Feature::defaultsForSlug($slug !== '' ? $slug : 'growth'),
                'bullets' => [],
            ];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [
                'modules' => Feature::defaultsForSlug((string) ($plan['slug'] ?? 'growth')),
                'bullets' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: []))),
            ];
        }
        if (array_is_list($decoded)) {
            $bullets = [];
            foreach ($decoded as $item) {
                $item = trim((string) $item);
                if ($item !== '') {
                    $bullets[] = $item;
                }
            }
            return [
                'modules' => Feature::defaultsForSlug((string) ($plan['slug'] ?? 'growth')),
                'bullets' => $bullets,
            ];
        }
        $bullets = [];
        foreach (($decoded['bullets'] ?? []) as $item) {
            $item = trim((string) $item);
            if ($item !== '') {
                $bullets[] = $item;
            }
        }
        $modules = Feature::normalize($decoded['modules'] ?? []);
        if ($modules === [] && !array_key_exists('modules', $decoded)) {
            $modules = Feature::defaultsForSlug((string) ($plan['slug'] ?? 'growth'));
        }
        return ['modules' => $modules, 'bullets' => $bullets];
    }

    /** @return list<string> */
    public static function features(?array $plan): array
    {
        return self::parseFeatures($plan)['bullets'];
    }

    /** @return list<string> */
    public static function modules(?array $plan): array
    {
        return self::parseFeatures($plan)['modules'];
    }

    public static function encodeFeatures(array $modules, array $bullets): string
    {
        $cleanBullets = [];
        foreach ($bullets as $item) {
            $item = trim((string) $item);
            if ($item !== '') {
                $cleanBullets[] = $item;
            }
        }
        return json_encode([
            'modules' => Feature::normalize($modules),
            'bullets' => $cleanBullets,
        ], JSON_UNESCAPED_UNICODE) ?: '{"modules":[],"bullets":[]}';
    }

    public static function saveModules(int $id, array $modules): void
    {
        $plan = self::find($id);
        if (!$plan) {
            throw new InvalidArgumentException('Package not found.');
        }
        $parsed = self::parseFeatures($plan);
        Shop::central()->prepare('UPDATE plans SET features_json = :json WHERE id = :id')->execute([
            'json' => self::encodeFeatures($modules, $parsed['bullets']),
            'id' => $id,
        ]);
    }

    public static function lowestWithFeature(string $key): ?array
    {
        foreach (self::all(true) as $plan) {
            if (in_array($key, self::modules($plan), true)) {
                return $plan;
            }
        }
        return null;
    }

    public static function archive(int $id): void
    {
        Shop::central()->prepare('UPDATE plans SET is_active = 0 WHERE id = :id')->execute(['id' => $id]);
    }

    public static function delete(int $id): void
    {
        if (self::shopCount($id) > 0) {
            throw new InvalidArgumentException('Move shops off this package before deleting it.');
        }
        Shop::central()->prepare('DELETE FROM plans WHERE id = :id')->execute(['id' => $id]);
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
