<?php

declare(strict_types=1);

final class PlatformReportService
{
    public static function dashboard(): array
    {
        $central = Shop::central();
        $totalShops = (int) $central->query('SELECT COUNT(*) FROM shops')->fetchColumn();
        $activeShops = (int) $central->query("SELECT COUNT(*) FROM shops WHERE status = 'active'")->fetchColumn();
        BillingService::refreshAll();
        $mrr = BillingService::payingMrr();
        $collected = BillingService::collectedThisMonth();
        $lastMonthCollected = (int) $central->query(
            "SELECT COALESCE(SUM(amount), 0) FROM invoices
             WHERE status = 'paid'
               AND paid_at >= date('now', 'start of month', '-1 month')
               AND paid_at < date('now', 'start of month')"
        )->fetchColumn();
        $gmv = self::platformGmv();
        $orders = self::platformOrders();
        $ordersThisMonth = self::platformOrdersSince(date('Y-m-01 00:00:00'));
        $ordersLastMonth = self::platformOrdersBetween(
            date('Y-m-01 00:00:00', strtotime('first day of last month')),
            date('Y-m-01 00:00:00')
        );
        $gmvThisMonth = self::platformGmvSince(date('Y-m-01 00:00:00'));
        $gmvLastMonth = self::platformGmvBetween(
            date('Y-m-01 00:00:00', strtotime('first day of last month')),
            date('Y-m-01 00:00:00')
        );

        $thisMonth = (int) $central->query(
            "SELECT COUNT(*) FROM shops WHERE created_at >= date('now', 'start of month')"
        )->fetchColumn();
        $lastMonth = (int) $central->query(
            "SELECT COUNT(*) FROM shops
             WHERE created_at >= date('now', 'start of month', '-1 month')
               AND created_at < date('now', 'start of month')"
        )->fetchColumn();

        $target = max(1, (int) platform_setting('shop_target', 20));
        $progress = $target > 0 ? min(100, round(($activeShops / $target) * 100, 2)) : 0;

        return [
            'kpis' => [
                [
                    'label' => 'Total Shops',
                    'value' => number_format($totalShops),
                    'delta' => percent_delta($thisMonth, $lastMonth),
                    'href' => url('superadmin/shops'),
                    'menu' => [['View shops', url('superadmin/shops')]],
                ],
                [
                    'label' => 'Active Shops',
                    'value' => number_format($activeShops),
                    'delta' => percent_delta($activeShops, max(1, $totalShops)),
                    'href' => url('superadmin/shops?status=active'),
                    'menu' => [['Active shops', url('superadmin/shops?status=active')]],
                ],
                [
                    'label' => 'Monthly Recurring',
                    'value' => platform_money($mrr),
                    'delta' => percent_delta($collected, $lastMonthCollected),
                    'href' => url('superadmin/billing'),
                    'menu' => [['Collected ' . platform_money($collected), url('superadmin/billing')], ['Packages', url('superadmin/plans')]],
                ],
                [
                    'label' => 'Platform Orders',
                    'value' => number_format($orders),
                    'delta' => percent_delta($ordersThisMonth, $ordersLastMonth),
                    'href' => url('superadmin/shops'),
                    'menu' => [['GMV ' . platform_money($gmv), url('superadmin')]],
                ],
            ],
            'series' => [
                'current' => self::shopsSeries(12),
                'previous' => self::shopsSeries(12, 12),
                'current_total' => $thisMonth,
                'previous_total' => $lastMonth,
            ],
            'locations' => self::shopsByStatus(),
            'packages' => self::shopsByPlan(),
            'top_shops' => array_slice(ShopAdminService::all(), 0, 8),
            'target' => [
                'amount' => $target,
                'revenue' => $activeShops,
                'today' => $thisMonth,
                'progress' => $progress,
                'delta' => percent_delta($thisMonth, $lastMonth),
                'unit' => 'shops',
            ],
            'gmv' => $gmv,
            'gmv_delta' => percent_delta($gmvThisMonth, $gmvLastMonth),
        ];
    }

    /** @return array<string, mixed> */
    public static function analytics(): array
    {
        $dash = self::dashboard();
        $central = Shop::central();
        $totalShops = (int) $central->query('SELECT COUNT(*) FROM shops')->fetchColumn();
        $trialing = (int) $central->query("SELECT COUNT(*) FROM shops WHERE billing_status = 'trial'")->fetchColumn();
        $paid = (int) $central->query("SELECT COUNT(*) FROM shops WHERE billing_status = 'active'")->fetchColumn();
        $pastDue = (int) $central->query("SELECT COUNT(*) FROM shops WHERE billing_status = 'past_due'")->fetchColumn();
        $disabled = (int) $central->query("SELECT COUNT(*) FROM shops WHERE status = 'disabled'")->fetchColumn();
        $converted = (int) $central->query(
            "SELECT COUNT(*) FROM subscriptions WHERE status = 'active' AND trial_ends_at IS NOT NULL"
        )->fetchColumn();
        $everTrial = (int) $central->query(
            "SELECT COUNT(*) FROM subscriptions WHERE trial_ends_at IS NOT NULL"
        )->fetchColumn();
        $churned = $pastDue + $disabled;
        $churnBase = max(1, $totalShops);

        $revenue = $central->query(
            "SELECT COALESCE(p.name, 'No plan') AS name, COALESCE(SUM(i.amount), 0) AS amount
             FROM invoices i
             JOIN shops s ON s.id = i.shop_id
             LEFT JOIN plans p ON p.id = s.plan_id
             WHERE i.status = 'paid'
             GROUP BY COALESCE(p.name, 'No plan')
             ORDER BY amount DESC"
        )->fetchAll();

        return $dash + [
            'trialing' => $trialing,
            'paid_shops' => $paid,
            'past_due' => $pastDue,
            'disabled' => $disabled,
            'churn_rate' => round(($churned / $churnBase) * 100, 1),
            'conversion_rate' => $everTrial > 0 ? round(($converted / $everTrial) * 100, 1) : 0.0,
            'converted' => $converted,
            'ever_trial' => $everTrial,
            'revenue_by_package' => $revenue,
            'orders_this_month' => self::platformOrdersSince(date('Y-m-01 00:00:00')),
            'gmv_this_month' => self::platformGmvSince(date('Y-m-01 00:00:00')),
        ];
    }

    /** @return list<array{label:string,value:int}> */
    private static function shopsSeries(int $months, int $offset = 0): array
    {
        $points = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $stamp = strtotime('-' . ($i + $offset) . ' months');
            $key = date('Y-m', $stamp);
            $stmt = Shop::central()->prepare(
                "SELECT COUNT(*) FROM shops WHERE strftime('%Y-%m', created_at) = :key"
            );
            $stmt->execute(['key' => $key]);
            $points[] = ['label' => date('M', $stamp), 'value' => (int) $stmt->fetchColumn()];
        }
        return $points;
    }

    /** @return list<array{name:string,amount:int,orders:int,pct:int}> */
    private static function shopsByStatus(): array
    {
        $rows = Shop::central()->query(
            "SELECT status AS name, COUNT(*) AS amount FROM shops GROUP BY status"
        )->fetchAll();
        $max = 1;
        foreach ($rows as $row) {
            $max = max($max, (int) $row['amount']);
        }
        $out = [];
        foreach ($rows as $row) {
            $amount = (int) $row['amount'];
            $out[] = [
                'name' => ucfirst((string) $row['name']),
                'amount' => $amount,
                'orders' => $amount,
                'pct' => (int) round(($amount / $max) * 100),
            ];
        }
        return $out;
    }

    /** @return list<array{name:string,qty:int,amount:int,pct:float}> */
    private static function shopsByPlan(): array
    {
        $rows = Shop::central()->query(
            "SELECT COALESCE(p.name, 'No plan') AS name, COUNT(*) AS amount
             FROM shops s
             LEFT JOIN plans p ON p.id = s.plan_id
             GROUP BY COALESCE(p.name, 'No plan')
             ORDER BY amount DESC"
        )->fetchAll();
        $total = 0;
        foreach ($rows as $row) {
            $total += (int) $row['amount'];
        }
        $out = [];
        foreach ($rows as $row) {
            $amount = (int) $row['amount'];
            $out[] = [
                'name' => (string) $row['name'],
                'qty' => $amount,
                'amount' => $amount,
                'pct' => $total > 0 ? round(($amount / $total) * 100, 1) : 0,
            ];
        }
        return $out;
    }

    private static function platformGmv(): int
    {
        $sum = 0;
        foreach (self::shopFiles() as $file) {
            $sum += self::shopPaidTotal($file);
        }
        return $sum;
    }

    private static function platformOrders(): int
    {
        return self::platformOrdersSince(null);
    }

    private static function platformOrdersSince(?string $from): int
    {
        return self::platformOrdersBetween($from, null);
    }

    private static function platformOrdersBetween(?string $from, ?string $to): int
    {
        $sum = 0;
        foreach (self::shopFiles() as $file) {
            $path = ROOT_PATH . '/storage/shops/' . $file;
            if (!is_file($path)) {
                continue;
            }
            try {
                $pdo = new PDO('sqlite:' . $path);
                if (!sqlite_has_table($pdo, 'orders')) {
                    continue;
                }
                $sql = 'SELECT COUNT(*) FROM orders WHERE 1=1';
                $params = [];
                if ($from !== null) {
                    $sql .= ' AND created_at >= :from';
                    $params['from'] = $from;
                }
                if ($to !== null) {
                    $sql .= ' AND created_at < :to';
                    $params['to'] = $to;
                }
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $sum += (int) $stmt->fetchColumn();
            } catch (Throwable) {
            }
        }
        return $sum;
    }

    private static function platformGmvSince(?string $from): int
    {
        return self::platformGmvBetween($from, null);
    }

    private static function platformGmvBetween(?string $from, ?string $to): int
    {
        $sum = 0;
        foreach (self::shopFiles() as $file) {
            $path = ROOT_PATH . '/storage/shops/' . $file;
            if (!is_file($path)) {
                continue;
            }
            try {
                $pdo = new PDO('sqlite:' . $path);
                if (!sqlite_has_table($pdo, 'orders')) {
                    continue;
                }
                $sql = "SELECT COALESCE(SUM(total), 0) FROM orders WHERE payment_status = 'paid'";
                $params = [];
                if ($from !== null) {
                    $sql .= ' AND created_at >= :from';
                    $params['from'] = $from;
                }
                if ($to !== null) {
                    $sql .= ' AND created_at < :to';
                    $params['to'] = $to;
                }
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $sum += (int) $stmt->fetchColumn();
            } catch (Throwable) {
            }
        }
        return $sum;
    }

    private static function shopPaidTotal(string $file): int
    {
        $path = ROOT_PATH . '/storage/shops/' . $file;
        if (!is_file($path)) {
            return 0;
        }
        try {
            $pdo = new PDO('sqlite:' . $path);
            if (!sqlite_has_table($pdo, 'orders')) {
                return 0;
            }
            return (int) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
    }

    /** @return list<string> */
    private static function shopFiles(): array
    {
        return array_map(
            static fn (array $row): string => basename((string) $row['db_file']),
            Shop::central()->query('SELECT db_file FROM shops')->fetchAll()
        );
    }
}
