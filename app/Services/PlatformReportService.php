<?php

declare(strict_types=1);

final class PlatformReportService
{
    public static function dashboard(): array
    {
        $central = Shop::central();
        $totalShops = (int) $central->query('SELECT COUNT(*) FROM shops')->fetchColumn();
        $activeShops = (int) $central->query("SELECT COUNT(*) FROM shops WHERE status = 'active'")->fetchColumn();
        $mrr = (int) $central->query(
            "SELECT COALESCE(SUM(p.price_monthly), 0)
             FROM shops s
             JOIN plans p ON p.id = s.plan_id
             WHERE s.status = 'active'"
        )->fetchColumn();
        $gmv = self::platformGmv();
        $orders = self::platformOrders();

        $thisMonth = (int) $central->query(
            "SELECT COUNT(*) FROM shops WHERE created_at >= date('now', 'start of month')"
        )->fetchColumn();
        $lastMonth = (int) $central->query(
            "SELECT COUNT(*) FROM shops
             WHERE created_at >= date('now', 'start of month', '-1 month')
               AND created_at < date('now', 'start of month')"
        )->fetchColumn();

        $target = 20;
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
                    'delta' => percent_delta($mrr, $mrr),
                    'href' => url('superadmin/plans'),
                    'menu' => [['Packages', url('superadmin/plans')]],
                ],
                [
                    'label' => 'Platform Orders',
                    'value' => number_format($orders),
                    'delta' => percent_delta($orders, $orders),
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
                $sum += (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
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
