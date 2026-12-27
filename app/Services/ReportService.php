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

    /** @return array<string, mixed> */
    public static function todayBoard(): array
    {
        $todayFrom = date('Y-m-d 00:00:00');
        $todayTo = date('Y-m-d 23:59:59');
        $yesterdayFrom = date('Y-m-d 00:00:00', strtotime('-1 day'));
        $yesterdayTo = date('Y-m-d 23:59:59', strtotime('-1 day'));
        $weekFrom = date('Y-m-d 00:00:00', strtotime('-6 days'));

        $revenue = self::revenue($todayFrom, $todayTo);
        $prevRevenue = self::revenue($yesterdayFrom, $yesterdayTo);
        $sales = self::paidOrderCount($todayFrom, $todayTo);
        $prevSales = self::paidOrderCount($yesterdayFrom, $yesterdayTo);
        $units = self::unitsSold($todayFrom, $todayTo);
        $prevUnits = self::unitsSold($yesterdayFrom, $yesterdayTo);
        $basket = $sales > 0 ? (int) round($revenue / $sales) : 0;
        $prevBasket = $prevSales > 0 ? (int) round($prevRevenue / $prevSales) : 0;

        $session = class_exists('PosService') ? PosService::openSession() : null;
        $till = null;
        if ($session) {
            $cashSales = PosService::cashSales((int) $session['id']);
            $counts = CashService::counts((int) $session['id'], 1);
            $lastCount = $counts[0] ?? null;
            $till = [
                'id' => (int) $session['id'],
                'open' => true,
                'cashier' => (string) ($session['cashier_name'] ?? 'Cashier'),
                'opened_at' => (string) $session['opened_at'],
                'float' => (int) $session['opening_float'],
                'cash_sales' => $cashSales,
                'paid_in' => CashService::sumMoves((int) $session['id'], 'in'),
                'paid_out' => CashService::sumMoves((int) $session['id'], 'out'),
                'expected' => CashService::expectedCash($session),
                'last_count' => $lastCount,
            ];
        }

        $parkedTickets = [];
        foreach (PosService::parkedTickets() as $ticket) {
            $payload = json_decode((string) $ticket['payload_json'], true) ?: [];
            $subtotal = 0;
            foreach (($payload['cart'] ?? []) as $line) {
                if (is_array($line)) {
                    $subtotal += (float) ($line['price'] ?? 0) * (float) ($line['qty'] ?? 0);
                }
            }
            $discount = $payload['discount'] ?? null;
            $discountAmount = 0;
            if (is_array($discount)) {
                $value = (float) ($discount['value'] ?? 0);
                $discountAmount = ($discount['type'] ?? '') === 'fixed'
                    ? min($subtotal, max(0, $value))
                    : round($subtotal * max(0, min(100, $value)) / 100);
            }
            $parkedTickets[] = [
                'id' => (int) $ticket['id'],
                'ticket_no' => (string) $ticket['ticket_no'],
                'name' => (string) ($ticket['note'] ?: (($payload['name'] ?? '') !== '' ? $payload['name'] : 'Walk-in')),
                'total' => (int) round(max(0, $subtotal - $discountAmount)),
            ];
        }

        $staff = [];
        foreach (AdminUser::all() as $member) {
            if ((int) ($member['is_active'] ?? 1) !== 1) {
                continue;
            }
            $staff[] = $member;
        }

        return [
            'date_label' => date('l, F j'),
            'kpis' => [
                [
                    'label' => 'Net sales',
                    'value' => money($revenue),
                    'delta' => percent_delta($revenue, $prevRevenue),
                    'tone' => 'peach',
                    'spark' => array_column(self::revenueSeries($weekFrom, $todayTo, 'day'), 'value'),
                ],
                [
                    'label' => 'Sales',
                    'value' => number_format($sales),
                    'delta' => percent_delta($sales, $prevSales),
                    'tone' => 'mint',
                    'spark' => self::dailyCounts($weekFrom, $todayTo),
                ],
                [
                    'label' => 'Average basket',
                    'value' => money($basket),
                    'delta' => percent_delta($basket, $prevBasket),
                    'tone' => 'sand',
                    'spark' => self::dailyBasket($weekFrom, $todayTo),
                ],
                [
                    'label' => 'Items sold',
                    'value' => number_format($units),
                    'delta' => percent_delta($units, $prevUnits),
                    'tone' => 'lilac',
                    'spark' => self::dailyUnits($weekFrom, $todayTo),
                ],
            ],
            'hours' => self::hourlySales($todayFrom, $todayTo),
            'hours_yesterday' => self::hourlySales($yesterdayFrom, $yesterdayTo),
            'hour_peak' => self::peakHourLabel(self::hourlySales($todayFrom, $todayTo)),
            'till' => $till,
            'parked_tickets' => $parkedTickets,
            'best_sellers' => self::topProducts($todayFrom, $todayTo, 6, null),
            'receipts' => Order::all(['limit' => 6]),
            'staff' => $staff,
            'low_stock' => ProductService::needingStock(low_stock_threshold(), 8),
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

    private static function paidOrderCount(string $from, string $to): int
    {
        $stmt = db()->prepare(
            "SELECT COUNT(*) FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return (int) $stmt->fetchColumn();
    }

    /** @return list<int> */
    private static function dailyCounts(string $from, string $to): array
    {
        return self::dailyMetric($from, $to, 'COUNT(*)');
    }

    /** @return list<int> */
    private static function dailyUnits(string $from, string $to): array
    {
        $stmt = db()->prepare(
            "SELECT strftime('%Y-%m-%d', o.created_at) AS bucket, COALESCE(SUM(oi.qty), 0) AS total
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE o.payment_status = 'paid' AND o.created_at >= :from AND o.created_at <= :to
             GROUP BY bucket"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return self::fillDays($from, $to, $stmt->fetchAll());
    }

    /** @return list<int> */
    private static function dailyBasket(string $from, string $to): array
    {
        $stmt = db()->prepare(
            "SELECT strftime('%Y-%m-%d', created_at) AS bucket,
                    CASE WHEN COUNT(*) = 0 THEN 0 ELSE CAST(ROUND(SUM(total) * 1.0 / COUNT(*)) AS INTEGER) END AS total
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY bucket"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return self::fillDays($from, $to, $stmt->fetchAll());
    }

    /** @return list<int> */
    private static function dailyMetric(string $from, string $to, string $expr): array
    {
        $stmt = db()->prepare(
            "SELECT strftime('%Y-%m-%d', created_at) AS bucket, {$expr} AS total
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY bucket"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return self::fillDays($from, $to, $stmt->fetchAll());
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<int>
     */
    private static function fillDays(string $from, string $to, array $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['bucket']] = (int) $row['total'];
        }
        $points = [];
        $cursor = strtotime($from);
        $end = strtotime($to);
        while ($cursor <= $end) {
            $points[] = $map[date('Y-m-d', $cursor)] ?? 0;
            $cursor = strtotime('+1 day', $cursor);
        }
        return $points;
    }

    /** @return list<array{hour:int,label:string,value:int}> */
    private static function hourlySales(string $from, string $to): array
    {
        $stmt = db()->prepare(
            "SELECT CAST(strftime('%H', created_at) AS INTEGER) AS hour, COALESCE(SUM(total), 0) AS total, COUNT(*) AS sales
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY hour"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        $map = [];
        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['hour']] = (int) $row['total'];
            $counts[(int) $row['hour']] = (int) $row['sales'];
        }
        $points = [];
        for ($hour = 8; $hour <= 20; $hour++) {
            $label = ($hour % 12 === 0 ? 12 : $hour % 12) . ($hour >= 12 ? 'p' : 'a');
            $points[] = ['hour' => $hour, 'label' => $label, 'value' => $map[$hour] ?? 0, 'count' => $counts[$hour] ?? 0];
        }
        return $points;
    }

    /** @param list<array{hour:int,label:string,value:int}> $hours */
    private static function peakHourLabel(array $hours): string
    {
        $best = null;
        foreach ($hours as $point) {
            if ($best === null || $point['value'] > $best['value']) {
                $best = $point;
            }
        }
        if (!$best || $best['value'] <= 0) {
            return 'No sales yet today';
        }
        $hour = (int) $best['hour'];
        $clock = $hour === 0 ? '12 AM' : ($hour < 12 ? $hour . ' AM' : ($hour === 12 ? '12 PM' : ($hour - 12) . ' PM'));
        return 'Today against yesterday · peak ' . $clock;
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

    /** @return array<string, mixed> */
    public static function insights(string $range): array
    {
        $range = in_array($range, ['7d', '30d', '6w'], true) ? $range : '7d';
        [$from, $to, $prevFrom, $prevTo, $days] = self::insightBounds($range);
        $fromSql = $from . ' 00:00:00';
        $toSql = $to . ' 23:59:59';
        $prevFromSql = $prevFrom . ' 00:00:00';
        $prevToSql = $prevTo . ' 23:59:59';

        $net = self::revenue($fromSql, $toSql);
        $prevNet = self::revenue($prevFromSql, $prevToSql);
        $sales = self::paidOrderCount($fromSql, $toSql);
        $prevSales = self::paidOrderCount($prevFromSql, $prevToSql);
        $refunds = self::refundTotal($fromSql, $toSql);
        $prevRefunds = self::refundTotal($prevFromSql, $prevToSql);
        $basket = $sales > 0 ? (int) round($net / $sales) : 0;
        $prevBasket = $prevSales > 0 ? (int) round($prevNet / $prevSales) : 0;

        $series = self::datedRevenue($from, $to);
        $previous = self::datedRevenue($prevFrom, $prevTo);
        $best = null;
        foreach ($series as $point) {
            if ($best === null || (int) $point['value'] > (int) $best['value']) {
                $best = $point;
            }
        }

        $categories = self::salesByCategory($fromSql, $toSql);
        $colors = ['var(--ad-highlight)', '#d4a017', '#3d8b6e', '#4a6fa5', '#8a8176', 'var(--ad-brand)', '#6b8f71'];
        foreach ($categories as $i => &$category) {
            $category['color'] = $colors[$i % count($colors)];
            $category['id'] = $i;
        }
        unset($category);

        $weekday = self::weekdayAverages($from, $to);
        $lead = $weekday[0] ?? ['label' => 'Sunday', 'short' => 'Sun', 'value' => 0, 'share' => 0];
        foreach ($weekday as $day) {
            if ((int) $day['value'] > (int) $lead['value']) {
                $lead = $day;
            }
        }

        $rangeLabel = $days === 7 ? '7 days' : ($days === 42 ? '6 weeks' : '30 days');
        $fromLabel = date('M j', strtotime($from));
        $toLabel = date('M j', strtotime($to));

        return [
            'range' => $range,
            'from' => $from,
            'to' => $to,
            'days' => $days,
            'range_label' => $rangeLabel,
            'period_label' => $fromLabel . ' – ' . $toLabel . ' · against the range before',
            'summary' => money($net) . ' net in the last ' . $rangeLabel . ' · ' . $lead['label'] . 's bring in ' . (int) $lead['share'] . '% of the week.',
            'kpis' => [
                ['key' => 'net', 'label' => 'Net sales', 'value' => money($net), 'delta' => percent_delta($net, $prevNet), 'tone' => 'peach'],
                ['key' => 'sales', 'label' => 'Sales', 'value' => number_format($sales), 'delta' => percent_delta($sales, $prevSales), 'tone' => 'sage'],
                ['key' => 'basket', 'label' => 'Average basket', 'value' => money($basket), 'delta' => percent_delta($basket, $prevBasket), 'tone' => 'cream'],
                ['key' => 'refunds', 'label' => 'Refunds', 'value' => money($refunds), 'delta' => percent_delta($refunds, $prevRefunds), 'tone' => 'sky'],
            ],
            'series' => $series,
            'previous' => $previous,
            'best_day' => $best,
            'categories' => $categories,
            'weekday' => $weekday,
            'lead_weekday' => $lead,
            'products' => self::productInsights($fromSql, $toSql),
            'hours' => self::hourlySales($fromSql, $toSql),
            'hour_orders' => self::hourlyOrders($fromSql, $toSql),
        ];
    }

    /** @return array{0:string,1:string,2:string,3:string,4:int} */
    private static function insightBounds(string $range): array
    {
        $days = $range === '7d' ? 7 : ($range === '6w' ? 42 : 30);
        $to = date('Y-m-d');
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $prevTo = date('Y-m-d', strtotime($from . ' -1 day'));
        $prevFrom = date('Y-m-d', strtotime($prevTo . ' -' . ($days - 1) . ' days'));
        return [$from, $to, $prevFrom, $prevTo, $days];
    }

    private static function refundTotal(string $from, string $to): int
    {
        $stmt = db()->prepare(
            "SELECT COALESCE(SUM(total), 0) FROM orders
             WHERE created_at >= :from AND created_at <= :to
               AND (status = 'cancelled' OR payment_status = 'failed')"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return (int) $stmt->fetchColumn();
    }

    /** @return list<array{date:string,label:string,short:string,value:int}> */
    private static function datedRevenue(string $from, string $to): array
    {
        $stmt = db()->prepare(
            "SELECT strftime('%Y-%m-%d', created_at) AS bucket, COALESCE(SUM(total), 0) AS total
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY bucket"
        );
        $stmt->execute(['from' => $from . ' 00:00:00', 'to' => $to . ' 23:59:59']);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(string) $row['bucket']] = (int) $row['total'];
        }
        $points = [];
        $cursor = strtotime($from);
        $end = strtotime($to);
        while ($cursor <= $end) {
            $key = date('Y-m-d', $cursor);
            $points[] = [
                'date' => $key,
                'label' => date('M j', $cursor),
                'short' => date('D', $cursor),
                'value' => $map[$key] ?? 0,
            ];
            $cursor = strtotime('+1 day', $cursor);
        }
        return $points;
    }

    /** @return list<array{dow:int,label:string,short:string,value:int,share:int}> */
    private static function weekdayAverages(string $from, string $to): array
    {
        $names = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $shorts = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        $totals = array_fill(0, 7, 0);
        $counts = array_fill(0, 7, 0);
        $cursor = strtotime($from);
        $end = strtotime($to);
        while ($cursor <= $end) {
            $counts[(int) date('w', $cursor)]++;
            $cursor = strtotime('+1 day', $cursor);
        }
        $stmt = db()->prepare(
            "SELECT CAST(strftime('%w', created_at) AS INTEGER) AS dow, COALESCE(SUM(total), 0) AS total
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY dow"
        );
        $stmt->execute(['from' => $from . ' 00:00:00', 'to' => $to . ' 23:59:59']);
        foreach ($stmt->fetchAll() as $row) {
            $totals[(int) $row['dow']] = (int) $row['total'];
        }
        $averages = [];
        $sum = 0;
        for ($dow = 0; $dow < 7; $dow++) {
            $avg = $counts[$dow] > 0 ? (int) round($totals[$dow] / $counts[$dow]) : 0;
            $averages[$dow] = $avg;
            $sum += $avg;
        }
        $out = [];
        for ($dow = 0; $dow < 7; $dow++) {
            $out[] = [
                'dow' => $dow,
                'label' => $names[$dow],
                'short' => $shorts[$dow],
                'value' => $averages[$dow],
                'share' => $sum > 0 ? (int) round(($averages[$dow] / $sum) * 100) : 0,
            ];
        }
        return $out;
    }

    /** @return list<array<string, mixed>> */
    private static function productInsights(string $from, string $to): array
    {
        $threshold = low_stock_threshold();
        $stmt = db()->prepare(
            "SELECT p.id, p.name, p.sku, p.price, p.sale_price, p.cost_price, p.stock, p.status,
                    COALESCE(c.name, '') AS category_name,
                    (SELECT path FROM product_images WHERE product_id = p.id ORDER BY sort_order, id LIMIT 1) AS image,
                    COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN oi.qty ELSE 0 END), 0) AS sold,
                    COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN oi.line_total ELSE 0 END), 0) AS revenue
             FROM products p
             LEFT JOIN categories c ON c.id = p.category_id
             LEFT JOIN order_items oi ON oi.product_id = p.id
             LEFT JOIN orders o ON o.id = oi.order_id
                AND o.payment_status = 'paid' AND o.created_at >= :from AND o.created_at <= :to
             GROUP BY p.id
             ORDER BY revenue DESC, sold DESC, p.name ASC"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        $rows = $stmt->fetchAll();

        $sparkFrom = date('Y-m-d 00:00:00', strtotime('-13 days'));
        $sparkTo = date('Y-m-d 23:59:59');
        $sparkStmt = db()->prepare(
            "SELECT oi.product_id, strftime('%Y-%m-%d', o.created_at) AS day, COALESCE(SUM(oi.qty), 0) AS qty
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE o.payment_status = 'paid' AND o.created_at >= :from AND o.created_at <= :to
             GROUP BY oi.product_id, day"
        );
        $sparkStmt->execute(['from' => $sparkFrom, 'to' => $sparkTo]);
        $sparks = [];
        foreach ($sparkStmt->fetchAll() as $row) {
            $sparks[(int) $row['product_id']][(string) $row['day']] = (int) $row['qty'];
        }
        $days = [];
        $cursor = strtotime('-13 days');
        for ($i = 0; $i < 14; $i++) {
            $days[] = date('Y-m-d', $cursor);
            $cursor = strtotime('+1 day', $cursor);
        }

        $out = [];
        foreach ($rows as $row) {
            $price = (int) (($row['sale_price'] !== null && $row['sale_price'] !== '') ? $row['sale_price'] : $row['price']);
            $cost = $row['cost_price'] !== null && $row['cost_price'] !== '' ? (int) $row['cost_price'] : null;
            $margin = ($cost !== null && $price > 0) ? (int) round((($price - $cost) / $price) * 100) : null;
            $stock = (int) $row['stock'];
            if ($stock <= 0) {
                $stockLabel = 'Sold out';
                $stockTone = 'out';
            } elseif ($stock <= $threshold) {
                $stockLabel = $stock . ' left';
                $stockTone = 'low';
            } else {
                $stockLabel = $stock . ' in stock';
                $stockTone = 'ok';
            }
            $spark = [];
            foreach ($days as $day) {
                $spark[] = $sparks[(int) $row['id']][$day] ?? 0;
            }
            $out[] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'sku' => (string) ($row['sku'] ?? ''),
                'category_name' => (string) $row['category_name'],
                'image' => (string) ($row['image'] ?? ''),
                'sold' => (int) $row['sold'],
                'revenue' => (int) $row['revenue'],
                'margin' => $margin,
                'stock' => $stock,
                'stock_label' => $stockLabel,
                'stock_tone' => $stockTone,
                'spark' => $spark,
            ];
        }
        return $out;
    }

    /** @return list<array{hour:int,label:string,value:int}> */
    private static function hourlyOrders(string $from, string $to): array
    {
        $stmt = db()->prepare(
            "SELECT CAST(strftime('%H', created_at) AS INTEGER) AS hour, COUNT(*) AS total
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY hour"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['hour']] = (int) $row['total'];
        }
        $points = [];
        for ($hour = 8; $hour <= 20; $hour++) {
            $label = $hour === 12 ? '12p' : ($hour > 12 ? ($hour - 12) . 'p' : (string) $hour);
            $points[] = ['hour' => $hour, 'label' => $label, 'value' => $map[$hour] ?? 0];
        }
        return $points;
    }
}
