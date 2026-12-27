<?php

declare(strict_types=1);

final class PosService
{
    public static function openSession(): ?array
    {
        $row = db()->query('SELECT * FROM pos_sessions WHERE closed_at IS NULL ORDER BY id DESC LIMIT 1')->fetch();
        return $row ?: null;
    }

    public static function startSession(int $cashierId, string $cashierName, int $float): array
    {
        $open = self::openSession();
        if ($open) {
            return $open;
        }
        db()->prepare(
            'INSERT INTO pos_sessions (cashier_id, cashier_name, opening_float)
             VALUES (:cashier_id, :cashier_name, :opening_float)'
        )->execute([
            'cashier_id' => $cashierId,
            'cashier_name' => $cashierName,
            'opening_float' => max(0, $float),
        ]);
        $session = self::openSession();
        if (!$session) {
            throw new RuntimeException('Could not open the till.');
        }
        return $session;
    }

    public static function closeSession(int $closingCash, string $notes = ''): array
    {
        $session = self::openSession();
        if (!$session) {
            throw new RuntimeException('No till session is open.');
        }
        $expected = class_exists('CashService') ? CashService::expectedCash($session) : ((int) $session['opening_float'] + self::cashSales((int) $session['id']));
        db()->prepare(
            'UPDATE pos_sessions
             SET closed_at = datetime(\'now\'), closing_cash = :closing, expected_cash = :expected, notes = :notes
             WHERE id = :id'
        )->execute([
            'closing' => max(0, $closingCash),
            'expected' => $expected,
            'notes' => $notes !== '' ? $notes : null,
            'id' => (int) $session['id'],
        ]);
        $stmt = db()->prepare('SELECT * FROM pos_sessions WHERE id = :id');
        $stmt->execute(['id' => (int) $session['id']]);
        $closed = $stmt->fetch() ?: $session;
        self::writeZReport($closed);
        ShopActivity::log('cash', 'Closed till #' . (int) $closed['id'] . ' · counted ' . money((int) $closed['closing_cash']), [
            'type' => 'pos_session',
            'id' => (int) $closed['id'],
        ]);
        return $closed;
    }

    public static function writeZReport(array $session): void
    {
        $sid = (int) ($session['id'] ?? 0);
        if ($sid < 1) {
            return;
        }
        $exists = db()->prepare('SELECT id FROM z_reports WHERE pos_session_id = :id');
        $exists->execute(['id' => $sid]);
        if ($exists->fetchColumn()) {
            return;
        }
        $stats = db()->prepare(
            "SELECT
                COUNT(*) AS sales_count,
                COALESCE(SUM(total), 0) AS net,
                COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN total ELSE 0 END), 0) AS cash,
                COALESCE(SUM(CASE WHEN payment_method = 'card' THEN total ELSE 0 END), 0) AS card,
                COALESCE(SUM(CASE WHEN IFNULL(payment_method, '') NOT IN ('cash', 'card') THEN total ELSE 0 END), 0) AS other,
                COALESCE(SUM(IFNULL(refunded_amount, 0)), 0) AS refunds
             FROM orders
             WHERE pos_session_id = :id AND payment_status = 'paid'"
        );
        $stats->execute(['id' => $sid]);
        $row = $stats->fetch() ?: [];
        $z = (int) db()->query('SELECT COALESCE(MAX(z_number), 0) FROM z_reports')->fetchColumn() + 1;
        $expected = (int) ($session['expected_cash'] ?? 0);
        $counted = (int) ($session['closing_cash'] ?? 0);
        db()->prepare(
            'INSERT INTO z_reports (
                pos_session_id, day, z_number, net, sales_count, cash, card, other, refunds,
                expected_cash, counted_cash, variance, closed_by
             ) VALUES (
                :pos_session_id, :day, :z_number, :net, :sales_count, :cash, :card, :other, :refunds,
                :expected_cash, :counted_cash, :variance, :closed_by
             )'
        )->execute([
            'pos_session_id' => $sid,
            'day' => date('Y-m-d'),
            'z_number' => $z,
            'net' => (int) ($row['net'] ?? 0),
            'sales_count' => (int) ($row['sales_count'] ?? 0),
            'cash' => (int) ($row['cash'] ?? 0),
            'card' => (int) ($row['card'] ?? 0),
            'other' => (int) ($row['other'] ?? 0),
            'refunds' => (int) ($row['refunds'] ?? 0),
            'expected_cash' => $expected,
            'counted_cash' => $counted,
            'variance' => $counted - $expected,
            'closed_by' => (string) ($session['cashier_name'] ?? ''),
        ]);
    }

    /** @return array{sales:int,amount:int,last_at:?string} */
    public static function sessionSummary(int $sessionId): array
    {
        $stmt = db()->prepare(
            "SELECT COUNT(*) AS sales, COALESCE(SUM(total), 0) AS amount, MAX(created_at) AS last_at
             FROM orders
             WHERE pos_session_id = :id AND payment_status = 'paid'"
        );
        $stmt->execute(['id' => $sessionId]);
        $row = $stmt->fetch() ?: [];
        return [
            'sales' => (int) ($row['sales'] ?? 0),
            'amount' => (int) ($row['amount'] ?? 0),
            'last_at' => $row['last_at'] ?? null,
        ];
    }

    /** @return array<int, int> */
    public static function soldCounts(): array
    {
        $rows = db()->query(
            "SELECT oi.product_id, COALESCE(SUM(oi.qty), 0) AS qty
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE o.payment_status = 'paid' AND oi.product_id IS NOT NULL
             GROUP BY oi.product_id"
        )->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row['product_id']] = (int) $row['qty'];
        }
        return $out;
    }

    public static function cashSales(int $sessionId): int
    {
        $stmt = db()->prepare(
            "SELECT COALESCE(SUM(total), 0) FROM orders
             WHERE pos_session_id = :id AND payment_status = 'paid' AND payment_method = 'cash'"
        );
        $stmt->execute(['id' => $sessionId]);
        return (int) $stmt->fetchColumn();
    }

    public static function catalog(string $q = '', ?int $categoryId = null): array
    {
        $filters = ['status' => 'active', 'sort' => 'name'];
        if ($q !== '') {
            $filters['q'] = $q;
        }
        if ($categoryId) {
            $filters['category_id'] = $categoryId;
        }
        $rows = ProductService::catalog($filters);
        foreach ($rows as &$row) {
            $row['variants'] = ProductService::variants((int) $row['id']);
            $images = ProductService::images((int) $row['id']);
            $row['image'] = $images[0]['path'] ?? '';
        }
        unset($row);
        return $rows;
    }

    public static function sale(array $payload, array $cashier): array
    {
        $session = self::openSession();
        if (!$session) {
            throw new RuntimeException('Open the till before taking a sale.');
        }
        $lines = $payload['items'] ?? [];
        if (!is_array($lines) || $lines === []) {
            throw new RuntimeException('Add at least one product.');
        }
        $method = (string) ($payload['payment_method'] ?? 'cash');
        if (!in_array($method, ['cash', 'mobile', 'card'], true)) {
            $method = 'cash';
        }
        $name = trim((string) ($payload['customer_name'] ?? ''));
        $phone = trim((string) ($payload['customer_phone'] ?? ''));
        $customerId = (int) ($payload['customer_id'] ?? 0);
        $customer = [
            'id' => $customerId,
            'name' => $name !== '' ? $name : 'Walk-in customer',
            'email' => trim((string) ($payload['customer_email'] ?? '')),
            'phone' => $phone !== '' ? $phone : 'POS',
            'address' => 'In-store sale',
            'city' => '',
            'notes' => trim((string) ($payload['notes'] ?? '')),
        ];
        $discountAmount = 0;
        $code = trim((string) ($payload['discount_code'] ?? ''));
        $order = OrderService::place($customer, $lines, [
            'channel' => 'pos',
            'status' => 'paid',
            'payment_status' => 'paid',
            'payment_provider' => 'pos',
            'payment_method' => $method,
            'cashier_id' => (int) ($cashier['id'] ?? 0),
            'pos_session_id' => (int) $session['id'],
            'discount_code' => $code,
            'decrement_stock' => true,
            'customer_id' => $customerId,
        ]);
        $tendered = max(0, (int) ($payload['tendered'] ?? $order['total']));
        $order['tendered'] = $tendered;
        $order['change'] = max(0, $tendered - (int) $order['total']);
        $order['items'] = Order::items((int) $order['id']);
        $walkIn = strcasecmp((string) ($order['customer_name'] ?? ''), 'Walk-in customer') === 0
            || strcasecmp((string) ($order['customer_phone'] ?? ''), 'POS') === 0;
        if (!empty($order['customer_id']) && !$walkIn) {
            MemberService::award((int) $order['customer_id'], (int) $order['total']);
        }
        ShopActivity::log('sale', 'Sale #' . $order['id'] . ' · ' . money((int) $order['total']) . ' · ' . ($order['customer_name'] ?? 'Walk-in'), [
            'type' => 'order',
            'id' => (int) $order['id'],
        ]);
        return $order;
    }

    /** @return list<array<string, mixed>> */
    public static function parkedTickets(): array
    {
        return db()->query('SELECT * FROM parked_tickets ORDER BY id DESC')->fetchAll();
    }

    public static function parkTicket(array $payload, string $ticketNo, string $note = ''): array
    {
        db()->prepare(
            'INSERT INTO parked_tickets (ticket_no, note, payload_json, customer_id, created_by)
             VALUES (:ticket_no, :note, :payload_json, :customer_id, :created_by)'
        )->execute([
            'ticket_no' => $ticketNo !== '' ? $ticketNo : 'P-' . date('His'),
            'note' => $note !== '' ? $note : null,
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}',
            'customer_id' => !empty($payload['customer_id']) ? (int) $payload['customer_id'] : null,
            'created_by' => Auth::id(),
        ]);
        $id = (int) db()->lastInsertId();
        $stmt = db()->prepare('SELECT * FROM parked_tickets WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: [];
    }

    public static function takeParked(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM parked_tickets WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        db()->prepare('DELETE FROM parked_tickets WHERE id = :id')->execute(['id' => $id]);
        return $row;
    }
}
