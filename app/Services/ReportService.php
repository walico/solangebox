<?php

declare(strict_types=1);

final class ReportService
{
    public static function dashboard(string $range = '30d', ?int $categoryId = null): array
    {
        $range = in_array($range, ['7d', '30d', '12m'], true) ? $range : '30d';
        [$from, $to, $prevFrom, $prevTo, $bucket] = self::rangeBounds($range);

        $sales = self::unitsSold($from, $to);
        $prevSales = self::unitsSold($prevFrom, $prevTo);
        $orders = self::orderCount($from, $to);
        $prevOrders = self::orderCount($prevFrom, $prevTo);
        $revenue = self::revenue($from, $to);
        $prevRevenue = self::revenue($prevFrom, $prevTo);
        $customers = self::customerCount($from, $to);
        $prevCustomers = self::customerCount($prevFrom, $prevTo);

        $monthStart = date('Y-m-01 00:00:00');
        $monthEnd = date('Y-m-t 23:59:59');
        $lastMonthStart = date('Y-m-01 00:00:00', strtotime('first day of last month'));
        $lastMonthEnd = date('Y-m-t 23:59:59', strtotime('last day of last month'));
        $monthRevenue = self::revenue($monthStart, $monthEnd);
        $lastMonthRevenue = self::revenue($lastMonthStart, $lastMonthEnd);
        $todayRevenue = self::revenue(date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59'));
        $target = max(0, (int) setting('monthly_target', '0'));
        $progress = $target > 0 ? min(100, round(($monthRevenue / $target) * 100, 2)) : 0;

        return [
            'range' => $range,
            'kpis' => [
                [
                    'label' => 'Total Sales',
                    'value' => number_format($sales),
                    'delta' => percent_delta($sales, $prevSales),
                    'href' => url('admin/reports'),
                    'menu' => [
                        ['View reports', url('admin/reports')],
                        ['View orders', url('admin/orders')],
                    ],
                ],
                [
                    'label' => 'Total Order',
                    'value' => number_format($orders),
                    'delta' => percent_delta($orders, $prevOrders),
                    'href' => url('admin/orders'),
                    'menu' => [
                        ['View orders', url('admin/orders')],
                        ['Awaiting payment', url('admin/orders?status=pending')],
                    ],
                ],
                [
                    'label' => 'Total Revenue',
                    'value' => money($revenue),
                    'delta' => percent_delta($revenue, $prevRevenue),
                    'href' => url('admin/reports'),
                    'menu' => [
                        ['View reports', url('admin/reports')],
                        ['Paid orders', url('admin/orders?payment=paid')],
                    ],
                ],
                [
                    'label' => 'Total Customer',
                    'value' => number_format($customers),
                    'delta' => percent_delta($customers, $prevCustomers),
                    'href' => url('admin/customers'),
                    'menu' => [
                        ['View customers', url('admin/customers')],
                    ],
                ],
            ],
            'series' => [
                'current' => self::revenueSeries($from, $to, $bucket),
                'previous' => self::revenueSeries($prevFrom, $prevTo, $bucket),
                'current_total' => $revenue,
                'previous_total' => self::revenue($prevFrom, $prevTo),
            ],
            'locations' => self::salesByCity($from, $to, 6),
            'categories' => self::salesByCategory($from, $to),
            'top_products' => self::topProducts($from, $to, 8, $categoryId),
            'category_id' => $categoryId,
            'target' => [
                'amount' => $target,
                'revenue' => $monthRevenue,
                'today' => $todayRevenue,
                'progress' => $progress,
                'delta' => percent_delta($monthRevenue, $lastMonthRevenue),
            ],
            'low_stock' => ProductService::needingStock(low_stock_threshold(), 6),
            'recent_orders' => Order::all(['limit' => 6]),
        ];
    }

    public static function reports(string $from, string $to): array
    {
        $fromSql = $from . ' 00:00:00';
        $toSql = $to . ' 23:59:59';
        return [
            'from' => $from,
            'to' => $to,
            'revenue' => self::revenue($fromSql, $toSql),
            'orders' => self::orderCount($fromSql, $toSql),
            'units' => self::unitsSold($fromSql, $toSql),
            'customers' => self::customerCount($fromSql, $toSql),
            'profit' => self::grossProfit($fromSql, $toSql),
            'series' => self::revenueSeries($fromSql, $toSql, self::bucketFor($from, $to)),
            'by_status' => self::ordersByStatus($fromSql, $toSql),
            'by_category' => self::salesByCategory($fromSql, $toSql),
            'by_brand' => self::salesByBrand($fromSql, $toSql),
            'by_product' => self::topProducts($fromSql, $toSql, 20, null),
            'by_city' => self::salesByCity($fromSql, $toSql, 12),
        ];
    }

    public static function exportRows(string $type, string $from, string $to): array
    {
        $data = self::reports($from, $to);
        return match ($type) {
            'category' => [['Category', 'Qty', 'Amount'], ...array_map(
                static fn ($row) => [$row['name'], $row['qty'], $row['amount']],
                $data['by_category']
            )],
            'brand' => [['Brand', 'Qty', 'Amount'], ...array_map(
                static fn ($row) => [$row['name'], $row['qty'], $row['amount']],
                $data['by_brand']
            )],
            'product' => [['Product', 'Qty', 'Amount'], ...array_map(
                static fn ($row) => [$row['name'], $row['qty'], $row['amount']],
                $data['by_product']
            )],
            'city' => [['City', 'Orders', 'Amount'], ...array_map(
                static fn ($row) => [$row['name'], $row['orders'], $row['amount']],
                $data['by_city']
            )],
            default => [['Date', 'Revenue'], ...array_map(
                static fn ($row) => [$row['label'], $row['value']],
                $data['series']
            )],
        };
    }

    /** @return array{0:string,1:string,2:string,3:string,4:string} */
    private static function rangeBounds(string $range): array
    {
        if ($range === '7d') {
            $to = date('Y-m-d 23:59:59');
            $from = date('Y-m-d 00:00:00', strtotime('-6 days'));
            $prevTo = date('Y-m-d 23:59:59', strtotime('-7 days'));
            $prevFrom = date('Y-m-d 00:00:00', strtotime('-13 days'));
            return [$from, $to, $prevFrom, $prevTo, 'day'];
        }
        if ($range === '12m') {
            $to = date('Y-m-d 23:59:59');
            $from = date('Y-m-01 00:00:00', strtotime('-11 months'));
            $prevTo = date('Y-m-d 23:59:59', strtotime($from . ' -1 day'));
            $prevFrom = date('Y-m-01 00:00:00', strtotime($from . ' -12 months'));
            return [$from, $to, $prevFrom, $prevTo, 'month'];
        }
        $to = date('Y-m-d 23:59:59');
        $from = date('Y-m-d 00:00:00', strtotime('-29 days'));
        $prevTo = date('Y-m-d 23:59:59', strtotime('-30 days'));
        $prevFrom = date('Y-m-d 00:00:00', strtotime('-59 days'));
        return [$from, $to, $prevFrom, $prevTo, 'day'];
    }

    private static function bucketFor(string $from, string $to): string
    {
        $days = (int) ((strtotime($to) - strtotime($from)) / 86400);
        return $days > 90 ? 'month' : 'day';
    }

    private static function revenue(string $from, string $to): int
    {
        $stmt = db()->prepare(
            "SELECT COALESCE(SUM(total), 0) FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return (int) $stmt->fetchColumn();
    }

    private static function orderCount(string $from, string $to): int
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM orders WHERE created_at >= :from AND created_at <= :to'
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return (int) $stmt->fetchColumn();
    }

    private static function unitsSold(string $from, string $to): int
    {
        $stmt = db()->prepare(
            "SELECT COALESCE(SUM(oi.qty), 0)
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE o.payment_status = 'paid' AND o.created_at >= :from AND o.created_at <= :to"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return (int) $stmt->fetchColumn();
    }

    private static function customerCount(string $from, string $to): int
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM customers WHERE created_at >= :from AND created_at <= :to'
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return (int) $stmt->fetchColumn();
    }

    private static function grossProfit(string $from, string $to): int
    {
        $stmt = db()->prepare(
            "SELECT COALESCE(SUM(oi.line_total - (COALESCE(p.cost_price, 0) * oi.qty)), 0)
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE o.payment_status = 'paid' AND o.created_at >= :from AND o.created_at <= :to
               AND p.cost_price IS NOT NULL"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return (int) $stmt->fetchColumn();
    }

    /** @return list<array{label:string,value:int}> */
    private static function revenueSeries(string $from, string $to, string $bucket): array
    {
        $format = $bucket === 'month' ? '%Y-%m' : '%Y-%m-%d';
        $stmt = db()->prepare(
            "SELECT strftime(:fmt, created_at) AS bucket, COALESCE(SUM(total), 0) AS total
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY bucket
             ORDER BY bucket ASC"
        );
        $stmt->execute(['fmt' => $format, 'from' => $from, 'to' => $to]);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(string) $row['bucket']] = (int) $row['total'];
        }

        $points = [];
        $cursor = strtotime($from);
        $end = strtotime($to);
        while ($cursor <= $end) {
            $key = $bucket === 'month' ? date('Y-m', $cursor) : date('Y-m-d', $cursor);
            $label = $bucket === 'month' ? date('M', $cursor) : date('j M', $cursor);
            $points[] = ['label' => $label, 'value' => $map[$key] ?? 0];
            $cursor = strtotime($bucket === 'month' ? '+1 month' : '+1 day', $cursor);
        }
        return $points;
    }

    /** @return list<array{name:string,amount:int,orders:int,pct:int}> */
    private static function salesByCity(string $from, string $to, int $limit): array
    {
        $stmt = db()->prepare(
            "SELECT COALESCE(NULLIF(customer_city, ''), 'Unknown') AS name,
                    COUNT(*) AS orders,
                    COALESCE(SUM(total), 0) AS amount
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY COALESCE(NULLIF(customer_city, ''), 'Unknown')
             ORDER BY amount DESC
             LIMIT " . max(1, $limit)
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        $rows = $stmt->fetchAll();
        $max = 0;
        foreach ($rows as $row) {
            $max = max($max, (int) $row['amount']);
        }
        $out = [];
        foreach ($rows as $row) {
            $amount = (int) $row['amount'];
            $out[] = [
                'name' => (string) $row['name'],
                'amount' => $amount,
                'orders' => (int) $row['orders'],
                'pct' => $max > 0 ? (int) round(($amount / $max) * 100) : 0,
            ];
        }
        return $out;
    }

    /** @return list<array{name:string,qty:int,amount:int,pct:float}> */
    private static function salesByCategory(string $from, string $to): array
    {
        $stmt = db()->prepare(
            "SELECT COALESCE(c.name, 'Uncategorised') AS name,
                    COALESCE(SUM(oi.qty), 0) AS qty,
                    COALESCE(SUM(oi.line_total), 0) AS amount
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             LEFT JOIN products p ON p.id = oi.product_id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE o.payment_status = 'paid' AND o.created_at >= :from AND o.created_at <= :to
             GROUP BY COALESCE(c.name, 'Uncategorised')
             ORDER BY amount DESC"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return self::withPct($stmt->fetchAll());
    }

    /** @return list<array{name:string,qty:int,amount:int,pct:float}> */
    private static function salesByBrand(string $from, string $to): array
    {
        $stmt = db()->prepare(
            "SELECT COALESCE(b.name, 'No brand') AS name,
                    COALESCE(SUM(oi.qty), 0) AS qty,
                    COALESCE(SUM(oi.line_total), 0) AS amount
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             LEFT JOIN products p ON p.id = oi.product_id
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE o.payment_status = 'paid' AND o.created_at >= :from AND o.created_at <= :to
             GROUP BY COALESCE(b.name, 'No brand')
             ORDER BY amount DESC"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return self::withPct($stmt->fetchAll());
    }

    /** @return list<array<string, mixed>> */
    private static function topProducts(string $from, string $to, int $limit, ?int $categoryId): array
    {
        $sql = "SELECT p.id, COALESCE(p.name, oi.name) AS name, p.price, p.slug,
                       COALESCE(c.name, '') AS category_name,
                       COALESCE(SUM(oi.qty), 0) AS qty,
                       COALESCE(SUM(oi.line_total), 0) AS amount,
                       (SELECT path FROM product_images WHERE product_id = p.id ORDER BY sort_order, id LIMIT 1) AS image
                FROM order_items oi
                JOIN orders o ON o.id = oi.order_id
                LEFT JOIN products p ON p.id = oi.product_id
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE o.payment_status = 'paid' AND o.created_at >= :from AND o.created_at <= :to";
        $params = ['from' => $from, 'to' => $to];
        if ($categoryId) {
            $sql .= ' AND p.category_id = :cid';
            $params['cid'] = $categoryId;
        }
        $sql .= ' GROUP BY oi.product_id, oi.name ORDER BY amount DESC LIMIT ' . max(1, $limit);
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return list<array{status:string,count:int}> */
    private static function ordersByStatus(string $from, string $to): array
    {
        $stmt = db()->prepare(
            'SELECT status, COUNT(*) AS count FROM orders
             WHERE created_at >= :from AND created_at <= :to
             GROUP BY status'
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return $stmt->fetchAll();
    }

    /** @param list<array<string, mixed>> $rows */
    private static function withPct(array $rows): array
    {
        $total = 0;
        foreach ($rows as $row) {
            $total += (int) $row['amount'];
        }
        $out = [];
        foreach ($rows as $row) {
            $amount = (int) $row['amount'];
            $out[] = [
                'name' => (string) $row['name'],
                'qty' => (int) ($row['qty'] ?? 0),
                'amount' => $amount,
                'pct' => $total > 0 ? round(($amount / $total) * 100, 1) : 0,
            ];
        }
        return $out;
    }
}
