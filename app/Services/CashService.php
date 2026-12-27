<?php

declare(strict_types=1);

final class CashService
{
    /** @return list<int> */
    public static function denominations(): array
    {
        return [5000, 2000, 1000, 500, 200, 100, 50, 20, 10, 5, 1];
    }

    public static function expectedCash(?array $session = null): int
    {
        $session = $session ?? PosService::openSession();
        if (!$session) {
            return 0;
        }
        $id = (int) $session['id'];
        $cashSales = PosService::cashSales($id);
        $in = self::sumMoves($id, 'in');
        $out = self::sumMoves($id, 'out');
        return (int) $session['opening_float'] + $cashSales + $in - $out;
    }

    public static function sumMoves(int $sessionId, string $direction): int
    {
        $stmt = db()->prepare(
            'SELECT COALESCE(SUM(amount), 0) FROM cash_movements WHERE pos_session_id = :id AND direction = :direction'
        );
        $stmt->execute(['id' => $sessionId, 'direction' => $direction]);
        return (int) $stmt->fetchColumn();
    }

    public static function addCategory(string $name): int
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        if ($name === '') {
            throw new InvalidArgumentException('Enter a category name.');
        }
        if (mb_strlen($name) > 60) {
            throw new InvalidArgumentException('Category names can be up to 60 characters.');
        }
        foreach (FinanceService::categories() as $category) {
            if (mb_strtolower((string) $category['name']) === mb_strtolower($name)) {
                return (int) $category['id'];
            }
        }
        db()->prepare('INSERT INTO expense_categories (name) VALUES (:name)')->execute(['name' => $name]);
        return (int) db()->lastInsertId();
    }

    public static function pay(string $direction, int $amount, string $note, int $categoryId = 0, string $newCategory = '', string $method = 'cash'): array
    {
        $direction = $direction === 'out' ? 'out' : 'in';
        $method = $direction === 'out' && in_array($method, ['cash', 'mobile', 'card', 'bank'], true) ? $method : 'cash';
        $session = PosService::openSession();
        if (!$session && $method === 'cash') {
            throw new RuntimeException('Open the till before moving cash.');
        }
        $amount = max(0, $amount);
        if ($amount < 1) {
            throw new RuntimeException('Enter an amount.');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            if (trim($newCategory) !== '') {
                $categoryId = self::addCategory($newCategory);
            } elseif ($categoryId > 0) {
                $check = $pdo->prepare('SELECT id FROM expense_categories WHERE id = :id');
                $check->execute(['id' => $categoryId]);
                if (!$check->fetchColumn()) {
                    throw new InvalidArgumentException('Choose a valid category.');
                }
            } elseif ($direction === 'out') {
                $categoryId = (int) $pdo->query("SELECT id FROM expense_categories WHERE name = 'Other' LIMIT 1")->fetchColumn();
            }

            $expenseId = null;
            if ($direction === 'out') {
                $expenseId = FinanceService::saveExpense(null, [
                    'spent_on' => date('Y-m-d'),
                    'category_id' => $categoryId,
                    'amount' => $amount,
                    'note' => $note !== '' ? $note : 'Pay out',
                    'method' => $method,
                ]);
            }
            if ($method !== 'cash') {
                $pdo->commit();
                ShopActivity::log('cash', 'Paid out ' . money($amount) . ($note !== '' ? ' · ' . $note : ''), [
                    'type' => 'expense',
                    'id' => $expenseId,
                ]);
                return ['expense_id' => $expenseId];
            }

            $pdo->prepare(
                'INSERT INTO cash_movements (pos_session_id, direction, amount, note, user_id, category_id, expense_id)
                 VALUES (:session, :direction, :amount, :note, :user_id, :category_id, :expense_id)'
            )->execute([
                'session' => (int) $session['id'],
                'direction' => $direction,
                'amount' => $amount,
                'note' => $note !== '' ? $note : null,
                'user_id' => Auth::id(),
                'category_id' => $categoryId ?: null,
                'expense_id' => $expenseId,
            ]);
            $id = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        ShopActivity::log('cash', ($direction === 'in' ? 'Paid in ' : 'Paid out ') . money($amount) . ($note !== '' ? ' · ' . $note : ''), [
            'type' => 'cash_movement',
            'id' => $id,
        ]);
        $stmt = $pdo->prepare('SELECT * FROM cash_movements WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: [];
    }

    /** Combined cash movements and expenses, without duplicating linked pay outs. */
    public static function ledger(string $from, string $to): array
    {
        $zone = new DateTimeZone(date_default_timezone_get());
        $utc = new DateTimeZone('UTC');
        $start = (new DateTimeImmutable($from . ' 00:00:00', $zone))->setTimezone($utc)->format('Y-m-d H:i:s');
        $end = (new DateTimeImmutable($to . ' 23:59:59', $zone))->setTimezone($utc)->format('Y-m-d H:i:s');

        $stmt = db()->prepare(
            "SELECT m.*, c.name AS category_name, u.full_name, u.username
             FROM cash_movements m
             LEFT JOIN expense_categories c ON c.id = m.category_id
             LEFT JOIN admin_users u ON u.id = m.user_id
             WHERE m.created_at >= :start AND m.created_at <= :end"
        );
        $stmt->execute(['start' => $start, 'end' => $end]);
        $rows = [];
        foreach ($stmt->fetchAll() as $m) {
            $date = (new DateTimeImmutable((string) $m['created_at'], $utc))->setTimezone($zone);
            $rows[] = [
                'date' => $date->format('Y-m-d'),
                'sort' => $date->format('Y-m-d H:i:s'),
                'time' => $date->format('g:i A'),
                'direction' => $m['direction'],
                'amount' => (int) $m['amount'],
                'category_id' => (int) ($m['category_id'] ?? 0),
                'category_name' => $m['category_name'],
                'method' => 'cash',
                'note' => $m['note'],
                'staff' => $m['full_name'] ?: ($m['username'] ?: ''),
                'expense_id' => null,
            ];
        }
        $stmt = db()->prepare(
            "SELECT e.*, c.name AS category_name
             FROM expenses e
             LEFT JOIN expense_categories c ON c.id = e.category_id
             WHERE e.spent_on >= :from AND e.spent_on <= :to
               AND NOT EXISTS (SELECT 1 FROM cash_movements m WHERE m.expense_id = e.id)"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        foreach ($stmt->fetchAll() as $e) {
            $rows[] = [
                'date' => $e['spent_on'],
                'sort' => $e['spent_on'] . ' 00:00:00',
                'time' => '',
                'direction' => 'out',
                'amount' => (int) $e['amount'],
                'category_id' => (int) ($e['category_id'] ?? 0),
                'category_name' => $e['category_name'],
                'method' => $e['method'],
                'note' => $e['note'],
                'staff' => '',
                'expense_id' => (int) $e['id'],
            ];
        }
        usort($rows, static fn ($a, $b) => strcmp($b['sort'], $a['sort']));
        return $rows;
    }

    /** @param array<int|string, int> $counts */
    public static function saveCount(array $counts): array
    {
        $session = PosService::openSession();
        if (!$session) {
            throw new RuntimeException('Open the till before counting the drawer.');
        }
        $clean = [];
        $counted = 0;
        foreach (self::denominations() as $denom) {
            $qty = max(0, (int) ($counts[$denom] ?? $counts[(string) $denom] ?? 0));
            $clean[(string) $denom] = $qty;
            $counted += $denom * $qty;
        }
        $expected = self::expectedCash($session);
        db()->prepare(
            'INSERT INTO drawer_counts (pos_session_id, denominations_json, counted, expected, variance, user_id)
             VALUES (:session, :denoms, :counted, :expected, :variance, :user_id)'
        )->execute([
            'session' => (int) $session['id'],
            'denoms' => json_encode($clean, JSON_UNESCAPED_UNICODE),
            'counted' => $counted,
            'expected' => $expected,
            'variance' => $counted - $expected,
            'user_id' => Auth::id(),
        ]);
        $id = (int) db()->lastInsertId();
        ShopActivity::log('cash', 'Counted the drawer · ' . money($counted) . ' vs ' . money($expected), [
            'type' => 'drawer_count',
            'id' => $id,
        ]);
        $stmt = db()->prepare('SELECT * FROM drawer_counts WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: [];
    }

    /** @return list<array<string, mixed>> */
    public static function counts(?int $sessionId = null, int $limit = 20): array
    {
        $base = 'SELECT d.*, u.full_name, u.username FROM drawer_counts d LEFT JOIN admin_users u ON u.id = d.user_id';
        if ($sessionId) {
            $stmt = db()->prepare($base . ' WHERE d.pos_session_id = :id ORDER BY d.id DESC LIMIT ' . max(1, $limit));
            $stmt->execute(['id' => $sessionId]);
            return $stmt->fetchAll();
        }
        return db()->query($base . ' ORDER BY d.id DESC LIMIT ' . max(1, $limit))->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public static function movements(?int $sessionId = null, string $direction = '', int $limit = 40): array
    {
        $where = ['1=1'];
        $params = [];
        if ($sessionId) {
            $where[] = 'm.pos_session_id = :session';
            $params['session'] = $sessionId;
        }
        if (in_array($direction, ['in', 'out'], true)) {
            $where[] = 'm.direction = :direction';
            $params['direction'] = $direction;
        }
        $stmt = db()->prepare(
            'SELECT m.*, c.name AS category_name, u.full_name, u.username
             FROM cash_movements m
             LEFT JOIN expense_categories c ON c.id = m.category_id
             LEFT JOIN admin_users u ON u.id = m.user_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY m.id DESC
             LIMIT ' . max(1, $limit)
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function createDeposit(int $amount, string $reference = ''): array
    {
        $session = PosService::openSession();
        $amount = max(0, $amount);
        if ($amount < 1) {
            throw new RuntimeException('Enter a deposit amount.');
        }
        db()->prepare(
            'INSERT INTO cash_deposits (pos_session_id, amount, status, reference, user_id)
             VALUES (:session, :amount, \'bagged\', :reference, :user_id)'
        )->execute([
            'session' => $session ? (int) $session['id'] : null,
            'amount' => $amount,
            'reference' => $reference !== '' ? $reference : null,
            'user_id' => Auth::id(),
        ]);
        $id = (int) db()->lastInsertId();
        ShopActivity::log('cash', 'Bagged a deposit of ' . money($amount), ['type' => 'cash_deposit', 'id' => $id]);
        $stmt = db()->prepare('SELECT * FROM cash_deposits WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: [];
    }

    public static function advanceDeposit(int $id, string $status): void
    {
        if (!in_array($status, ['picked_up', 'banked'], true)) {
            throw new RuntimeException('Unknown deposit step.');
        }
        $stmt = db()->prepare('SELECT * FROM cash_deposits WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Deposit not found.');
        }
        $field = $status === 'picked_up' ? 'picked_up_at' : 'banked_at';
        db()->prepare("UPDATE cash_deposits SET status = :status, {$field} = datetime('now') WHERE id = :id")
            ->execute(['status' => $status, 'id' => $id]);
        ShopActivity::log('cash', 'Deposit #' . $id . ' marked ' . str_replace('_', ' ', $status), [
            'type' => 'cash_deposit',
            'id' => $id,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public static function deposits(): array
    {
        return db()->query(
            'SELECT d.*, u.full_name, u.username
             FROM cash_deposits d
             LEFT JOIN admin_users u ON u.id = d.user_id
             ORDER BY d.id DESC'
        )->fetchAll();
    }

    /** @return array{from:string,to:string,total:int,card:int,cash:int,other:int,gift:int,split:int,refunded:int,series:list<array<string,mixed>>,mix:list<array<string,mixed>>} */
    public static function tenders(string $range = '7d'): array
    {
        [$from, $to] = self::rangeBounds($range);
        $stmt = db()->prepare(
            "SELECT payment_method, COALESCE(SUM(total), 0) AS amount, COUNT(*) AS sales,
                    COALESCE(SUM(IFNULL(refunded_amount, 0)), 0) AS refunded
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY payment_method"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        $card = $cash = $other = $gift = $split = $refunded = 0;
        $mix = [];
        foreach ($stmt->fetchAll() as $row) {
            $method = (string) ($row['payment_method'] ?? 'cash');
            $amount = (int) $row['amount'];
            $refunded += (int) $row['refunded'];
            if ($method === 'card') {
                $card += $amount;
            } elseif ($method === 'cash') {
                $cash += $amount;
            } elseif ($method === 'gift') {
                $gift += $amount;
            } elseif ($method === 'split') {
                $split += $amount;
            } else {
                $other += $amount;
            }
            $mix[] = [
                'method' => $method !== '' ? $method : 'cash',
                'amount' => $amount,
                'sales' => (int) $row['sales'],
                'refunded' => (int) $row['refunded'],
            ];
        }
        $total = $card + $cash + $other + $gift + $split;
        $series = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime('-' . $i . ' days'));
            $dayStmt = db()->prepare(
                "SELECT
                    COALESCE(SUM(CASE WHEN payment_method = 'card' THEN total ELSE 0 END), 0) AS card,
                    COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN total ELSE 0 END), 0) AS cash
                 FROM orders
                 WHERE payment_status = 'paid' AND date(created_at) = :day"
            );
            $dayStmt->execute(['day' => $day]);
            $point = $dayStmt->fetch() ?: ['card' => 0, 'cash' => 0];
            $series[] = [
                'day' => $day,
                'label' => date('D', strtotime($day)),
                'card' => (int) $point['card'],
                'cash' => (int) $point['cash'],
            ];
        }
        return [
            'from' => $from,
            'to' => $to,
            'total' => $total,
            'card' => $card,
            'cash' => $cash,
            'other' => $other + $gift + $split,
            'gift' => $gift,
            'split' => $split,
            'refunded' => $refunded,
            'series' => $series,
            'mix' => $mix,
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function tenderTimeline(string $range): array
    {
        [$from, $to] = self::rangeBounds($range);
        $bucket = $range === 'today' ? "strftime('%H', created_at)" : "strftime('%Y-%m-%d', created_at)";
        $stmt = db()->prepare(
            "SELECT $bucket AS bucket, COALESCE(NULLIF(payment_method, ''), 'cash') AS method,
                    COALESCE(SUM(total), 0) AS amount
             FROM orders
             WHERE payment_status = 'paid' AND created_at >= :from AND created_at <= :to
             GROUP BY bucket, method"
        );
        $stmt->execute(['from' => $from, 'to' => $to]);
        $data = [];
        foreach ($stmt->fetchAll() as $row) {
            $data[$row['bucket']][$row['method']] = (int) $row['amount'];
        }
        $out = [];
        if ($range === 'today') {
            for ($h = 0; $h <= (int) date('G'); $h++) {
                $key = sprintf('%02d', $h);
                $out[] = $data[$key] ?? [];
            }
        } else {
            for ($t = strtotime(substr($from, 0, 10)); $t <= strtotime(substr($to, 0, 10)); $t = strtotime('+1 day', $t)) {
                $out[] = $data[date('Y-m-d', $t)] ?? [];
            }
        }
        if (count($out) === 1) {
            array_unshift($out, []);
        }
        return $out;
    }

    /** @return array{0:string,1:string} */
    public static function rangeBounds(string $range): array
    {
        $to = date('Y-m-d 23:59:59');
        if ($range === 'today') {
            return [date('Y-m-d 00:00:00'), $to];
        }
        if ($range === '30d') {
            return [date('Y-m-d 00:00:00', strtotime('-29 days')), $to];
        }
        return [date('Y-m-d 00:00:00', strtotime('-6 days')), $to];
    }
}
