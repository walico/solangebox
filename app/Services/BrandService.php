<?php

declare(strict_types=1);

final class BrandService
{
    public static function all(): array
    {
        return db()->query('SELECT * FROM brands ORDER BY sort_order, name')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM brands WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        db()->prepare(
            'INSERT INTO brands (name, slug, sort_order) VALUES (:name, :slug, :sort_order)'
        )->execute([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        db()->prepare(
            'UPDATE brands SET name = :name, slug = :slug, sort_order = :sort_order WHERE id = :id'
        )->execute([
            'id' => $id,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    public static function delete(int $id): void
    {
        db()->prepare('UPDATE products SET brand_id = NULL WHERE brand_id = :id')->execute(['id' => $id]);
        db()->prepare('DELETE FROM brands WHERE id = :id')->execute(['id' => $id]);
    }

    public static function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = slugify($slug);
        $try = $base;
        $n = 2;
        while (true) {
            $sql = 'SELECT id FROM brands WHERE slug = :slug';
            $params = ['slug' => $try];
            if ($ignoreId) {
                $sql .= ' AND id != :id';
                $params['id'] = $ignoreId;
            }
            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            if (!$stmt->fetch()) {
                return $try;
            }
            $try = $base . '-' . $n;
            $n++;
        }
    }
}
