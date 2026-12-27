<?php

declare(strict_types=1);

final class FinanceService
{
    public static function dashboard(string $from, string $to): array
    {
        $fromSql = $from . ' 00:00:00';
        $toSql = $to . ' 23:59:59';
        $revenue = self::revenue($fromSql, $toSql);
        $expenses = self::expenseTotal($from, $to);
        $orders = self::paidOrders($fromSql, $toSql);
        return [
            'from' => $from,
            'to' => $to,
            'revenue' => $revenue,
            'expenses' => $expenses,
            'profit' => $revenue - $expenses,
            'orders' => $orders,
            'aov' => $orders > 0 ? (int) round($revenue / $orders) : 0,
            'series' => [
                'current' => self::revenueSeries($fromSql, $toSql),
                'previous' => self::expenseSeries($from, $to),
            ],
            'expense_slices' => self::expensesByCategory($from, $to),
            'by_channel' => self::salesByChannel($fromSql, $toSql),
            'by_method' => self::salesByMethod($fromSql, $toSql),
            'expense_rows' => self::expenses($from, $to),
            'categories' => self::categories(),
        ];
    }

    public static function categories(): array
    {
        return db()->query('SELECT * FROM expense_categories ORDER BY name')->fetchAll();
    }

    public static function expenses(string $from, string $to): array
    {
        $stmt = db()->prepare(
            'SELECT e.*, c.name AS category_name
             FROM expenses e
             LEFT JOIN expense_categories c ON c.id = e.category_id
             WHERE e.spent_on >= :from AND e.spent_on <= :to
             ORDER BY e.spent_on DESC, e.id DESC'
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return $stmt->fetchAll();
    }

    public static function saveExpense(?int $id, array $data): int
    {
        $amount = (int) ($data['amount'] ?? 0);
        if ($amount < 1) {
            throw new InvalidArgumentException('Enter an expense amount.');
        }
        $spent = (string) ($data['spent_on'] ?? date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $spent)) {
            $spent = date('Y-m-d');
        }
        $payload = [
            'spent_on' => $spent,
            'category_id' => !empty($data['category_id']) ? (int) $data['category_id'] : null,
            'amount' => $amount,
            'note' => trim((string) ($data['note'] ?? '')) ?: null,
            'method' => in_array(($data['method'] ?? ''), ['cash', 'mobile', 'card', 'bank'], true)
                ? $data['method']
                : 'cash',
        ];
        if ($id) {
            $payload['id'] = $id;
            db()->prepare(
                'UPDATE expenses SET spent_on = :spent_on, category_id = :category_id, amount = :amount, note = :note, method = :method WHERE id = :id'
            )->execute($payload);
            return $id;
        }
        db()->prepare(
            'INSERT INTO expenses (spent_on, category_id, amount, note, method)
             VALUES (:spent_on, :category_id, :amount, :note, :method)'
        )->execute($payload);
        return (int) db()->lastInsertId();
    }

    public static function deleteExpense(int $id): void
    {
        db()->prepare('DELETE FROM expenses WHERE id = :id')->execute(['id' => $id]);
    }

    public static function exportRows(string $from, string $to): array
    {
        $rows = [['Date', 'Category', 'Amount', 'Method', 'Note']];
        foreach (self::expenses($from, $to) as $row) {
            $rows[] = [
                $row['spent_on'],
                $row['category_name'] ?? '',
                $row['amount'],
                $row['method'],
                $row['note'] ?? '',
            ];
        }
        return $rows;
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

    private static function paidOrders(string $from, string $to): int
    {
        $stmt = db()->prepare(
            "SELECT COUNT(*) FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return (int) $stmt->fetchColumn();
    }

    private static function expenseTotal(string $from, string $to): int
    {
        $stmt = db()->prepare(
            'SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE spent_on >= :from AND spent_on <= :to'
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return (int) $stmt->fetchColumn();
    }

    /** @return list<array{label:string,value:int}> */
    private static function revenueSeries(string $from, string $to): array
    {
        $stmt = db()->prepare(
            "SELECT strftime('%Y-%m-%d', created_at) AS bucket, COALESCE(SUM(total), 0) AS total
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY bucket ORDER BY bucket"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return self::fillDays($from, $to, $stmt->fetchAll());
    }

    /** @return list<array{label:string,value:int}> */
    private static function expenseSeries(string $from, string $to): array
    {
        $stmt = db()->prepare(
            'SELECT spent_on AS bucket, COALESCE(SUM(amount), 0) AS total
             FROM expenses WHERE spent_on >= :from AND spent_on <= :to
             GROUP BY spent_on ORDER BY spent_on'
        );
        $stmt->execute(['from' => substr($from, 0, 10), 'to' => substr($to, 0, 10)]);
        return self::fillDays($from, $to, $stmt->fetchAll());
    }

    /** @param list<array<string,mixed>> $rows */
    private static function fillDays(string $from, string $to, array $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['bucket']] = (int) $row['total'];
        }
        $points = [];
        $cursor = strtotime(substr($from, 0, 10));
        $end = strtotime(substr($to, 0, 10));
        while ($cursor <= $end) {
            $key = date('Y-m-d', $cursor);
            $points[] = ['label' => date('j M', $cursor), 'value' => $map[$key] ?? 0];
            $cursor = strtotime('+1 day', $cursor);
        }
        return $points;
    }

    private static function expensesByCategory(string $from, string $to): array
    {
        $stmt = db()->prepare(
            "SELECT COALESCE(c.name, 'Uncategorised') AS name, COALESCE(SUM(e.amount), 0) AS amount
             FROM expenses e
             LEFT JOIN expense_categories c ON c.id = e.category_id
             WHERE e.spent_on >= :from AND e.spent_on <= :to
             GROUP BY COALESCE(c.name, 'Uncategorised')
             ORDER BY amount DESC"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        $rows = $stmt->fetchAll();
        $total = 0;
        foreach ($rows as $row) {
            $total += (int) $row['amount'];
        }
        $out = [];
        foreach ($rows as $row) {
            $amount = (int) $row['amount'];
            $out[] = [
                'name' => (string) $row['name'],
                'amount' => $amount,
                'qty' => 0,
                'pct' => $total > 0 ? round(($amount / $total) * 100, 1) : 0,
            ];
        }
        return $out;
    }

    private static function salesByChannel(string $from, string $to): array
    {
        $stmt = db()->prepare(
            "SELECT COALESCE(NULLIF(channel, ''), 'online') AS name,
                    COUNT(*) AS orders,
                    COALESCE(SUM(total), 0) AS amount
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY COALESCE(NULLIF(channel, ''), 'online')
             ORDER BY amount DESC"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return self::bars($stmt->fetchAll());
    }

    private static function salesByMethod(string $from, string $to): array
    {
        $stmt = db()->prepare(
            "SELECT COALESCE(NULLIF(payment_method, ''), payment_provider, 'online') AS name,
                    COUNT(*) AS orders,
                    COALESCE(SUM(total), 0) AS amount
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY COALESCE(NULLIF(payment_method, ''), payment_provider, 'online')
             ORDER BY amount DESC"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        return self::bars($stmt->fetchAll());
    }

    /** @param list<array<string,mixed>> $rows */
    private static function bars(array $rows): array
    {
        $max = 0;
        foreach ($rows as $row) {
            $max = max($max, (int) $row['amount']);
        }
        $out = [];
        foreach ($rows as $row) {
            $amount = (int) $row['amount'];
            $out[] = [
                'name' => ucfirst((string) $row['name']),
                'amount' => $amount,
                'orders' => (int) $row['orders'],
                'pct' => $max > 0 ? (int) round(($amount / $max) * 100) : 0,
            ];
        }
        return $out;
    }
}
