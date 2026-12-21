<?php

declare(strict_types=1);

final class ProductService
{
    public static function find(int $id): ?array
    {
        $stmt = db()->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE p.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? DiscountService::decorate($row) : null;
    }

    public static function findBySlug(string $slug): ?array
    {
        $stmt = db()->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE p.slug = :slug'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ? DiscountService::decorate($row) : null;
    }

    public static function paginate(array $filters = []): array
    {
        $rows = self::catalog($filters);
        foreach ($rows as &$row) {
            $row['images'] = self::images((int) $row['id']);
        }
        unset($row);

        return $rows;
    }

    public static function catalog(array $filters = []): array
    {
        [$where, $params, $order] = self::constraints($filters);
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name,
                       COALESCE(p.sale_price, p.price) AS effective_price
                FROM products p
                JOIN categories c ON c.id = p.category_id
                LEFT JOIN brands b ON b.id = p.brand_id
                WHERE ' . $where . '
                ORDER BY ' . $order;

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row = DiscountService::decorate($row);
            $row['effective_price'] = (int) $row['display_price'];
        }
        unset($row);
        return $rows;
    }

    /** @return array{min:int,max:int} */
    public static function priceBounds(): array
    {
        $row = db()->query(
            "SELECT MIN(COALESCE(sale_price, price)) AS min_price,
                    MAX(COALESCE(sale_price, price)) AS max_price
             FROM products
             WHERE status = 'active'"
        )->fetch();

        return [
            'min' => (int) ($row['min_price'] ?? 0),
            'max' => (int) ($row['max_price'] ?? 0),
        ];
    }

    public static function count(array $filters = []): int
    {
        [$where, $params] = self::constraints($filters);
        $sql = 'SELECT COUNT(*)
                FROM products p
                JOIN categories c ON c.id = p.category_id
                WHERE ' . $where;
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function needingStock(int $threshold, int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = db()->prepare(
            'SELECT p.id, p.name, p.stock, p.slug, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.stock <= :threshold
             ORDER BY p.stock ASC, p.name ASC
             LIMIT ' . $limit
        );
        $stmt->execute(['threshold' => $threshold]);
        return $stmt->fetchAll();
    }

    /**
     * @param array<int|string, mixed> $stocks
     * @param array<int|string, mixed> $variantStocks
     */
    public static function saveInventory(array $stocks, array $variantStocks): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $variantStmt = $pdo->prepare('UPDATE product_variants SET stock = :stock WHERE id = :id');
            $touched = [];
            foreach ($variantStocks as $id => $stock) {
                $variant = self::findVariant((int) $id);
                if (!$variant) {
                    continue;
                }
                $variantStmt->execute([
                    'id' => (int) $id,
                    'stock' => max(0, (int) $stock),
                ]);
                $touched[(int) $variant['product_id']] = true;
            }

            $sumStmt = $pdo->prepare('SELECT COALESCE(SUM(stock), 0) FROM product_variants WHERE product_id = :id');
            $productStmt = $pdo->prepare('UPDATE products SET stock = :stock WHERE id = :id');
            foreach (array_keys($touched) as $productId) {
                $sumStmt->execute(['id' => $productId]);
                $productStmt->execute([
                    'id' => $productId,
                    'stock' => (int) $sumStmt->fetchColumn(),
                ]);
                unset($stocks[$productId], $stocks[(string) $productId]);
            }

            foreach ($stocks as $id => $stock) {
                if (!self::find((int) $id) || self::variants((int) $id)) {
                    continue;
                }
                $productStmt->execute([
                    'id' => (int) $id,
                    'stock' => max(0, (int) $stock),
                ]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @return array{0:string,1:array<string,mixed>,2:string} */
    private static function constraints(array $filters): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'p.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['category_ids']) && is_array($filters['category_ids'])) {
            $placeholders = [];
            foreach (array_values($filters['category_ids']) as $i => $id) {
                $key = 'cid' . $i;
                $placeholders[] = ':' . $key;
                $params[$key] = (int) $id;
            }
            $where[] = 'p.category_id IN (' . implode(',', $placeholders) . ')';
        }
        if (!empty($filters['q'])) {
            $where[] = '(p.name LIKE :q OR p.description LIKE :q OR IFNULL(p.sku, \'\') LIKE :q OR IFNULL(p.barcode, \'\') LIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['brand_id'])) {
            $where[] = 'p.brand_id = :brand_id';
            $params['brand_id'] = (int) $filters['brand_id'];
        }
        if (!empty($filters['product_type'])) {
            $where[] = 'p.product_type = :product_type';
            $params['product_type'] = (string) $filters['product_type'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = :category_id';
            $params['category_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['in_stock'])) {
            $where[] = 'p.stock > 0';
        }
        if (!empty($filters['on_sale'])) {
            $where[] = '(p.sale_price IS NOT NULL AND p.sale_price < p.price OR EXISTS (
                SELECT 1 FROM discounts d
                WHERE d.active = 1
                  AND (d.starts_at IS NULL OR d.starts_at = \'\' OR d.starts_at <= datetime(\'now\'))
                  AND (d.ends_at IS NULL OR d.ends_at = \'\' OR d.ends_at >= datetime(\'now\'))
                  AND (d.scope = \'all\' OR (d.scope = \'product\' AND d.scope_id = p.id) OR (d.scope = \'category\' AND d.scope_id = p.category_id))
            ))';
        }
        $effective = 'CAST((CASE WHEN p.sale_price IS NOT NULL AND p.sale_price != \'\' THEN p.sale_price ELSE p.price END) AS INTEGER)';
        if (isset($filters['min_price'])) {
            $where[] = $effective . ' >= :min_price';
            $params['min_price'] = max(0, (int) $filters['min_price']);
        }
        if (isset($filters['max_price'])) {
            $where[] = $effective . ' <= :max_price';
            $params['max_price'] = max(0, (int) $filters['max_price']);
        }
        $stock = (string) ($filters['stock'] ?? '');
        if ($stock === 'out') {
            $where[] = 'p.stock <= 0';
        } elseif ($stock === 'low') {
            $where[] = 'p.stock > 0 AND p.stock <= :low_max';
            $params['low_max'] = (int) ($filters['low_threshold'] ?? 5);
        } elseif ($stock === 'watch') {
            $where[] = 'p.stock <= :low_max';
            $params['low_max'] = (int) ($filters['low_threshold'] ?? 5);
        }

        $sort = $filters['sort'] ?? 'newest';
        if ($sort === 'price_asc') {
            $order = 'effective_price ASC, p.name ASC';
        } elseif ($sort === 'price_desc') {
            $order = 'effective_price DESC, p.name ASC';
        } elseif ($sort === 'name') {
            $order = 'p.name ASC';
        } elseif ($sort === 'name_desc') {
            $order = 'p.name DESC';
        } elseif ($sort === 'stock') {
            $order = 'p.stock ASC, p.name ASC';
        } else {
            $order = 'p.created_at DESC, p.id DESC';
        }

        return [implode(' AND ', $where), $params, $order];
    }

    public static function latest(int $limit = 8): array
    {
        $limit = max(1, $limit);
        $stmt = db()->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE p.status = :status
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT ' . $limit
        );
        $stmt->execute(['status' => 'active']);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row = DiscountService::decorate($row);
            $row['images'] = self::images((int) $row['id']);
        }
        unset($row);

        return $rows;
    }

    public static function images(int $productId): array
    {
        $stmt = db()->prepare(
            'SELECT * FROM product_images WHERE product_id = :id ORDER BY sort_order, id'
        );
        $stmt->execute(['id' => $productId]);
        return $stmt->fetchAll();
    }

    public static function variants(int $productId): array
    {
        $stmt = db()->prepare(
            'SELECT * FROM product_variants WHERE product_id = :id ORDER BY id'
        );
        $stmt->execute(['id' => $productId]);
        return $stmt->fetchAll();
    }

    public static function specs(int $productId): array
    {
        $stmt = db()->prepare(
            'SELECT * FROM product_specs WHERE product_id = :id ORDER BY sort_order, id'
        );
        $stmt->execute(['id' => $productId]);
        return $stmt->fetchAll();
    }

    public static function findVariant(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM product_variants WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = slugify($slug);
        $try = $base;
        $n = 2;
        while (true) {
            $sql = 'SELECT id FROM products WHERE slug = :slug';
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

    public static function create(array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO products (
                category_id, brand_id, name, slug, description, price, sale_price, cost_price, stock,
                sku, barcode, product_type, unit, weight_grams, expiry_date, warranty_months,
                option1_label, option2_label, status
             ) VALUES (
                :category_id, :brand_id, :name, :slug, :description, :price, :sale_price, :cost_price, :stock,
                :sku, :barcode, :product_type, :unit, :weight_grams, :expiry_date, :warranty_months,
                :option1_label, :option2_label, :status
             )'
        );
        $stmt->execute(self::productBind($data));
        return (int) db()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $payload = self::productBind($data);
        $payload['id'] = $id;
        db()->prepare(
            'UPDATE products
             SET category_id = :category_id, brand_id = :brand_id, name = :name, slug = :slug,
                 description = :description, price = :price, sale_price = :sale_price, cost_price = :cost_price,
                 stock = :stock, sku = :sku, barcode = :barcode, product_type = :product_type, unit = :unit,
                 weight_grams = :weight_grams, expiry_date = :expiry_date, warranty_months = :warranty_months,
                 option1_label = :option1_label, option2_label = :option2_label, status = :status
             WHERE id = :id'
        )->execute($payload);
    }

    /** @return array<string, mixed> */
    private static function productBind(array $data): array
    {
        $types = array_keys(product_types());
        $units = array_keys(product_units());
        $type = (string) ($data['product_type'] ?? 'general');
        $unit = (string) ($data['unit'] ?? 'pcs');
        $sale = $data['sale_price'] ?? '';
        $cost = $data['cost_price'] ?? '';
        return [
            'category_id' => (int) $data['category_id'],
            'brand_id' => !empty($data['brand_id']) ? (int) $data['brand_id'] : null,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? '',
            'price' => (int) $data['price'],
            'sale_price' => $sale !== '' && $sale !== null ? (int) $sale : null,
            'cost_price' => $cost !== '' && $cost !== null ? (int) $cost : null,
            'stock' => (int) ($data['stock'] ?? 0),
            'sku' => trim((string) ($data['sku'] ?? '')) ?: null,
            'barcode' => trim((string) ($data['barcode'] ?? '')) ?: null,
            'product_type' => in_array($type, $types, true) ? $type : 'general',
            'unit' => in_array($unit, $units, true) ? $unit : 'pcs',
            'weight_grams' => ($data['weight_grams'] ?? '') !== '' && $data['weight_grams'] !== null ? (int) $data['weight_grams'] : null,
            'expiry_date' => trim((string) ($data['expiry_date'] ?? '')) ?: null,
            'warranty_months' => ($data['warranty_months'] ?? '') !== '' && $data['warranty_months'] !== null ? (int) $data['warranty_months'] : null,
            'option1_label' => trim((string) ($data['option1_label'] ?? 'Size')) ?: 'Size',
            'option2_label' => trim((string) ($data['option2_label'] ?? 'Colour')) ?: 'Colour',
            'status' => $data['status'] ?? 'active',
        ];
    }

    public static function addImages(int $productId, array $paths): void
    {
        $stmt = db()->prepare(
            'INSERT INTO product_images (product_id, path, sort_order) VALUES (:product_id, :path, :sort_order)'
        );
        $max = db()->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM product_images WHERE product_id = :id');
        $max->execute(['id' => $productId]);
        $order = (int) $max->fetchColumn() + 1;
        foreach ($paths as $path) {
            $stmt->execute([
                'product_id' => $productId,
                'path' => $path,
                'sort_order' => $order++,
            ]);
        }
    }

    public static function deleteImage(int $imageId, int $productId): void
    {
        $stmt = db()->prepare('SELECT path FROM product_images WHERE id = :id AND product_id = :pid');
        $stmt->execute(['id' => $imageId, 'pid' => $productId]);
        $row = $stmt->fetch();
        if (!$row) {
            return;
        }
        $file = PUBLIC_PATH . '/' . ltrim($row['path'], '/');
        if (is_file($file) && !str_ends_with($row['path'], '.svg')) {
            @unlink($file);
        }
        db()->prepare('DELETE FROM product_images WHERE id = :id')->execute(['id' => $imageId]);
    }

    public static function syncVariants(int $productId, array $variants): void
    {
        db()->prepare('DELETE FROM product_variants WHERE product_id = :id')->execute(['id' => $productId]);
        $stmt = db()->prepare(
            'INSERT INTO product_variants (product_id, size, color, sku, barcode, extra_price, stock)
             VALUES (:product_id, :size, :color, :sku, :barcode, :extra_price, :stock)'
        );
        foreach ($variants as $variant) {
            $size = trim((string) ($variant['size'] ?? ''));
            $color = trim((string) ($variant['color'] ?? ''));
            if ($size === '' && $color === '') {
                continue;
            }
            $stmt->execute([
                'product_id' => $productId,
                'size' => $size !== '' ? $size : null,
                'color' => $color !== '' ? $color : null,
                'sku' => trim((string) ($variant['sku'] ?? '')) ?: null,
                'barcode' => trim((string) ($variant['barcode'] ?? '')) ?: null,
                'extra_price' => (int) ($variant['extra_price'] ?? 0),
                'stock' => (int) ($variant['stock'] ?? 0),
            ]);
        }
    }

    public static function syncSpecs(int $productId, array $specs): void
    {
        db()->prepare('DELETE FROM product_specs WHERE product_id = :id')->execute(['id' => $productId]);
        $stmt = db()->prepare(
            'INSERT INTO product_specs (product_id, label, value, sort_order)
             VALUES (:product_id, :label, :value, :sort_order)'
        );
        $order = 0;
        foreach ($specs as $spec) {
            $label = trim((string) ($spec['label'] ?? ''));
            $value = trim((string) ($spec['value'] ?? ''));
            if ($label === '' || $value === '') {
                continue;
            }
            $stmt->execute([
                'product_id' => $productId,
                'label' => $label,
                'value' => $value,
                'sort_order' => $order++,
            ]);
        }
    }

    public static function delete(int $id): void
    {
        foreach (self::images($id) as $image) {
            $file = PUBLIC_PATH . '/' . ltrim($image['path'], '/');
            if (is_file($file) && !str_ends_with($image['path'], '.svg')) {
                @unlink($file);
            }
        }
        db()->prepare('DELETE FROM products WHERE id = :id')->execute(['id' => $id]);
    }

    public static function categories(): array
    {
        return db()->query(
            'SELECT c.*, p.name AS parent_name
             FROM categories c
             LEFT JOIN categories p ON p.id = c.parent_id
             ORDER BY COALESCE(c.parent_id, c.id), c.parent_id IS NOT NULL, c.sort_order, c.name'
        )->fetchAll();
    }

    public static function categoryTree(): array
    {
        $all = self::categories();
        $byId = [];
        foreach ($all as $row) {
            $row['children'] = [];
            $byId[(int) $row['id']] = $row;
        }
        $roots = [];
        foreach ($byId as $id => $row) {
            if (!empty($row['parent_id']) && isset($byId[(int) $row['parent_id']])) {
                $byId[(int) $row['parent_id']]['children'][] = &$byId[$id];
            } else {
                $roots[] = &$byId[$id];
            }
        }
        return $roots;
    }

    public static function categoryRoots(): array
    {
        $stmt = db()->query(
            'SELECT * FROM categories WHERE parent_id IS NULL ORDER BY sort_order, name'
        );
        return $stmt->fetchAll();
    }

    public static function categoryRootsWithCovers(): array
    {
        $roots = self::categoryRoots();
        foreach ($roots as &$category) {
            $ids = self::categoryDescendantIds((int) $category['id']);
            $placeholders = [];
            $params = ['status' => 'active'];
            foreach ($ids as $i => $id) {
                $key = 'id' . $i;
                $placeholders[] = ':' . $key;
                $params[$key] = $id;
            }
            $stmt = db()->prepare(
                'SELECT pi.path
                 FROM products p
                 JOIN product_images pi ON pi.product_id = p.id
                 WHERE p.status = :status AND p.category_id IN (' . implode(',', $placeholders) . ')
                 ORDER BY p.id ASC, pi.sort_order ASC
                 LIMIT 1'
            );
            $stmt->execute($params);
            $category['image'] = $stmt->fetchColumn() ?: null;
        }
        unset($category);

        return $roots;
    }

    public static function category(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function categoryBySlug(string $slug): ?array
    {
        $stmt = db()->prepare('SELECT * FROM categories WHERE slug = :slug');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return array<string, int> */
    public static function categoryProductCounts(): array
    {
        $rows = db()->query(
            "SELECT category_id, COUNT(*) AS total
             FROM products
             WHERE status = 'active'
             GROUP BY category_id"
        )->fetchAll();
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['category_id']] = (int) $row['total'];
        }

        $counts = [];
        foreach (self::categoryRoots() as $category) {
            $total = 0;
            foreach (self::categoryDescendantIds((int) $category['id']) as $id) {
                $total += $byId[$id] ?? 0;
            }
            $counts[$category['slug']] = $total;
        }

        return $counts;
    }

    public static function categoryDescendantIds(int $id): array
    {
        $ids = [$id];
        $stmt = db()->prepare('SELECT id FROM categories WHERE parent_id = :id');
        $stmt->execute(['id' => $id]);
        foreach ($stmt->fetchAll() as $child) {
            $ids = array_merge($ids, self::categoryDescendantIds((int) $child['id']));
        }
        return $ids;
    }

    public static function createCategory(array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO categories (name, slug, parent_id, sort_order)
             VALUES (:name, :slug, :parent_id, :sort_order)'
        );
        $stmt->execute([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'parent_id' => $data['parent_id'] ?: null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        return (int) db()->lastInsertId();
    }

    public static function updateCategory(int $id, array $data): void
    {
        $stmt = db()->prepare(
            'UPDATE categories
             SET name = :name, slug = :slug, parent_id = :parent_id, sort_order = :sort_order
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'name' => $data['name'],
            'slug' => $data['slug'],
            'parent_id' => $data['parent_id'] ?: null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    public static function deleteCategory(int $id): void
    {
        $count = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
        $count->execute(['id' => $id]);
        if ((int) $count->fetchColumn() > 0) {
            throw new RuntimeException('This category still has products. Move or delete them first.');
        }
        $stmt = db()->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public static function uniqueCategorySlug(string $slug, ?int $ignoreId = null): string
    {
        $base = slugify($slug);
        $try = $base;
        $n = 2;
        while (true) {
            $sql = 'SELECT id FROM categories WHERE slug = :slug';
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
