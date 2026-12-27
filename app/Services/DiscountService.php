<?php

declare(strict_types=1);

final class DiscountService
{
    /** @var list<array<string, mixed>>|null */
    private static ?array $active = null;

    public static function all(?string $tab = null): array
    {
        $rows = db()->query('SELECT * FROM discounts ORDER BY created_at DESC, id DESC')->fetchAll();
        if ($tab === null || $tab === '' || $tab === 'all') {
            return $rows;
        }
        $now = date('Y-m-d H:i:s');
        return array_values(array_filter($rows, static function (array $row) use ($tab, $now): bool {
            $state = self::state($row, $now);
            return $state === $tab;
        }));
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM discounts WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function state(array $row, ?string $now = null): string
    {
        $now ??= date('Y-m-d H:i:s');
        if (!(int) $row['active']) {
            return 'expired';
        }
        if (!empty($row['ends_at']) && $row['ends_at'] < $now) {
            return 'expired';
        }
        if (!empty($row['starts_at']) && $row['starts_at'] > $now) {
            return 'scheduled';
        }
        if ((int) $row['is_flash'] === 1) {
            return 'flash';
        }
        return 'active';
    }

    public static function save(?int $id, array $data): int
    {
        $payload = [
            'name' => $data['name'],
            'type' => $data['type'] === 'fixed' ? 'fixed' : 'percent',
            'value' => max(0, (int) $data['value']),
            'scope' => in_array($data['scope'], ['all', 'category', 'product'], true) ? $data['scope'] : 'all',
            'scope_id' => $data['scope'] === 'all' ? null : ((int) ($data['scope_id'] ?? 0) ?: null),
            'starts_at' => $data['starts_at'] ?: null,
            'ends_at' => $data['ends_at'] ?: null,
            'is_flash' => !empty($data['is_flash']) ? 1 : 0,
            'active' => !empty($data['active']) ? 1 : 0,
        ];
        if ($id) {
            $payload['id'] = $id;
            db()->prepare(
                'UPDATE discounts
                 SET name = :name, type = :type, value = :value, scope = :scope, scope_id = :scope_id,
                     starts_at = :starts_at, ends_at = :ends_at, is_flash = :is_flash, active = :active
                 WHERE id = :id'
            )->execute($payload);
            self::$active = null;
            return $id;
        }
        db()->prepare(
            'INSERT INTO discounts (name, type, value, scope, scope_id, starts_at, ends_at, is_flash, active)
             VALUES (:name, :type, :value, :scope, :scope_id, :starts_at, :ends_at, :is_flash, :active)'
        )->execute($payload);
        self::$active = null;
        return (int) db()->lastInsertId();
    }

    public static function delete(int $id): void
    {
        db()->prepare('DELETE FROM discounts WHERE id = :id')->execute(['id' => $id]);
        self::$active = null;
    }

    /** @return list<array<string, mixed>> */
    public static function activeNow(): array
    {
        if (self::$active !== null) {
            return self::$active;
        }
        $now = date('Y-m-d H:i:s');
        $stmt = db()->prepare(
            'SELECT * FROM discounts
             WHERE active = 1
               AND (starts_at IS NULL OR starts_at = \'\' OR starts_at <= :now)
               AND (ends_at IS NULL OR ends_at = \'\' OR ends_at >= :now2)
             ORDER BY is_flash DESC, value DESC, id DESC'
        );
        $stmt->execute(['now' => $now, 'now2' => $now]);
        self::$active = $stmt->fetchAll();
        return self::$active;
    }

    public static function activeFor(array $product): ?array
    {
        $best = null;
        $bestPrice = null;
        $base = self::basePrice($product, null);
        foreach (self::activeNow() as $discount) {
            if (!self::matches($discount, $product)) {
                continue;
            }
            $price = self::apply($base, $discount);
            if ($bestPrice === null || $price < $bestPrice) {
                $best = $discount;
                $bestPrice = $price;
            }
        }
        return $best;
    }

    public static function effectivePrice(array $product, ?array $variant = null): int
    {
        $base = self::basePrice($product, $variant);
        $discount = self::activeFor($product);
        if (!$discount) {
            return $base;
        }
        return self::apply($base, $discount);
    }

    public static function decorate(array $product): array
    {
        $list = (int) $product['price'];
        $sale = !empty($product['sale_price']) ? (int) $product['sale_price'] : null;
        $effective = self::effectivePrice($product, null);
        $discount = self::activeFor($product);
        $product['display_price'] = $effective;
        $product['compare_price'] = $effective < $list ? $list : null;
        $product['on_sale'] = $effective < $list || ($sale !== null && $sale < $list);
        $product['discount'] = $discount;
        $product['is_flash'] = $discount && (int) $discount['is_flash'] === 1;
        $product['flash_ends_at'] = $product['is_flash'] ? ($discount['ends_at'] ?? null) : null;
        return $product;
    }

    public static function usageCount(array $discount): int
    {
        $from = (string) ($discount['starts_at'] ?: '1970-01-01 00:00:00');
        $to = (string) ($discount['ends_at'] ?: date('Y-m-d H:i:s'));
        $scope = (string) ($discount['scope'] ?? 'all');
        $sql = "SELECT COUNT(DISTINCT o.id)
                FROM orders o
                JOIN order_items oi ON oi.order_id = o.id
                LEFT JOIN products p ON p.id = oi.product_id
                WHERE o.payment_status = 'paid'
                  AND o.created_at >= :from AND o.created_at <= :to";
        $params = ['from' => $from, 'to' => $to];
        if ($scope === 'product') {
            $sql .= ' AND oi.product_id = :scope_id';
            $params['scope_id'] = (int) ($discount['scope_id'] ?? 0);
        } elseif ($scope === 'category') {
            $sql .= ' AND p.category_id = :scope_id';
            $params['scope_id'] = (int) ($discount['scope_id'] ?? 0);
        }
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function endingSoon(int $hours = 24): array
    {
        $now = date('Y-m-d H:i:s');
        $until = date('Y-m-d H:i:s', time() + ($hours * 3600));
        $stmt = db()->prepare(
            'SELECT * FROM discounts
             WHERE active = 1 AND is_flash = 1
               AND ends_at IS NOT NULL AND ends_at != \'\'
               AND ends_at >= :now AND ends_at <= :until
             ORDER BY ends_at ASC'
        );
        $stmt->execute(['now' => $now, 'until' => $until]);
        return $stmt->fetchAll();
    }

    private static function basePrice(array $product, ?array $variant): int
    {
        $base = !empty($product['sale_price']) ? (int) $product['sale_price'] : (int) $product['price'];
        $extra = $variant ? (int) ($variant['extra_price'] ?? 0) : 0;
        return max(0, $base + $extra);
    }

    private static function matches(array $discount, array $product): bool
    {
        $scope = (string) $discount['scope'];
        if ($scope === 'all') {
            return true;
        }
        if ($scope === 'product') {
            return (int) $discount['scope_id'] === (int) $product['id'];
        }
        if ($scope === 'category') {
            return (int) $discount['scope_id'] === (int) $product['category_id'];
        }
        return false;
    }

    private static function apply(int $price, array $discount): int
    {
        if ($discount['type'] === 'fixed') {
            return max(0, $price - (int) $discount['value']);
        }
        $pct = max(0, min(100, (int) $discount['value']));
        return max(0, (int) round($price * (100 - $pct) / 100));
    }
}
