<?php

declare(strict_types=1);

final class BillingService
{
    public static function trialDays(): int
    {
        return max(1, (int) config('billing.trial_days', 14));
    }

    public static function graceDays(): int
    {
        return max(0, (int) config('billing.grace_days', 7));
    }

    public static function startTrial(int $shopId, ?int $planId): void
    {
        $ends = date('Y-m-d H:i:s', strtotime('+' . self::trialDays() . ' days'));
        $pdo = Shop::central();
        $pdo->prepare(
            'INSERT INTO subscriptions (shop_id, plan_id, status, trial_ends_at, current_period_start, current_period_end)
             VALUES (:shop_id, :plan_id, :status, :trial_ends_at, datetime(\'now\'), :period_end)
             ON CONFLICT(shop_id) DO UPDATE SET
                plan_id = excluded.plan_id,
                status = excluded.status,
                trial_ends_at = excluded.trial_ends_at,
                current_period_start = excluded.current_period_start,
                current_period_end = excluded.current_period_end,
                updated_at = datetime(\'now\')'
        )->execute([
            'shop_id' => $shopId,
            'plan_id' => $planId,
            'status' => 'trialing',
            'trial_ends_at' => $ends,
            'period_end' => $ends,
        ]);
        $pdo->prepare(
            'UPDATE shops SET billing_status = :status, trial_ends_at = :trial_ends_at, current_period_end = :period_end, plan_id = COALESCE(:plan_id, plan_id)
             WHERE id = :id'
        )->execute([
            'status' => 'trial',
            'trial_ends_at' => $ends,
            'period_end' => $ends,
            'plan_id' => $planId,
            'id' => $shopId,
        ]);
    }

    /** @return array<string, mixed> */
    public static function snapshot(int $shopId): array
    {
        self::refresh($shopId);
        $stmt = Shop::central()->prepare(
            'SELECT s.*, p.name AS plan_name, p.slug AS plan_slug, p.price_monthly, p.max_users, p.max_products,
                    sub.id AS subscription_id, sub.status AS subscription_status
             FROM shops s
             LEFT JOIN plans p ON p.id = s.plan_id
             LEFT JOIN subscriptions sub ON sub.shop_id = s.id
             WHERE s.id = :id'
        );
        $stmt->execute(['id' => $shopId]);
        $row = $stmt->fetch() ?: [];
        $row['invoices'] = self::invoicesForShop($shopId);
        $row['open_invoice'] = self::openInvoice($shopId);
        $row['open_upgrade'] = self::openUpgradeInvoice($shopId);
        $row['scheduled_plan_id'] = self::scheduledPlanId($shopId);
        $row['storefront_open'] = self::storefrontOpen($row);
        $row['in_grace'] = self::inGrace($row);
        $row['trial_days_left'] = self::daysLeft($row['trial_ends_at'] ?? null);
        $row['period_days_left'] = self::daysLeft($row['current_period_end'] ?? null);
        return $row;
    }

    public static function refresh(int $shopId): void
    {
        $stmt = Shop::central()->prepare('SELECT * FROM shops WHERE id = :id');
        $stmt->execute(['id' => $shopId]);
        $shop = $stmt->fetch();
        if (!$shop) {
            return;
        }

        $now = time();
        $status = (string) ($shop['billing_status'] ?? 'trial');
        $trialEnds = self::ts($shop['trial_ends_at'] ?? null);
        $periodEnds = self::ts($shop['current_period_end'] ?? null);

        if ($status === 'trial' && $trialEnds !== null && $trialEnds <= $now) {
            self::ensureOpenInvoice($shopId);
            self::setStatus($shopId, 'past_due', 'past_due');
            $status = 'past_due';
        }

        if ($status === 'active' && $periodEnds !== null && $periodEnds <= $now) {
            self::applyScheduledPlan($shopId);
            self::ensureOpenInvoice($shopId);
            self::setStatus($shopId, 'past_due', 'past_due');
        }
    }

    public static function refreshAll(): void
    {
        foreach (Shop::central()->query('SELECT id FROM shops')->fetchAll() as $row) {
            self::refresh((int) $row['id']);
        }
    }

    /** @param array<string, mixed>|null $shop */
    public static function storefrontOpen(?array $shop = null): bool
    {
        $shop ??= Shop::current();
        $status = (string) ($shop['billing_status'] ?? 'active');
        if (in_array($status, ['trial', 'active'], true)) {
            return true;
        }
        if ($status === 'past_due') {
            return self::inGrace($shop);
        }
        return false;
    }

    public static function adminRestricted(): bool
    {
        if (!isset($GLOBALS['shop'])) {
            return false;
        }
        $shop = Shop::current();
        self::refresh((int) $shop['id']);
        $fresh = self::shopRow((int) $shop['id']);
        if ($fresh) {
            $GLOBALS['shop'] = array_merge($shop, $fresh);
            $shop = $GLOBALS['shop'];
        }
        return !self::storefrontOpen($shop);
    }

    /** @return list<array<string, mixed>> */
    public static function invoicesForShop(int $shopId): array
    {
        $stmt = Shop::central()->prepare(
            'SELECT * FROM invoices WHERE shop_id = :id ORDER BY id DESC'
        );
        $stmt->execute(['id' => $shopId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public static function allInvoices(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['status']) && in_array($filters['status'], ['open', 'paid', 'failed', 'void'], true)) {
            $where[] = 'i.status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(i.number LIKE :q OR s.name LIKE :q OR s.slug LIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }
        $sql = 'SELECT i.*, s.name AS shop_name, s.slug AS shop_slug
                FROM invoices i
                JOIN shops s ON s.id = i.shop_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY i.id DESC';
        $stmt = Shop::central()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function findInvoice(int $id): ?array
    {
        $stmt = Shop::central()->prepare(
            'SELECT i.*, s.name AS shop_name, s.slug AS shop_slug, s.plan_id
             FROM invoices i
             JOIN shops s ON s.id = i.shop_id
             WHERE i.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findInvoiceByToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        $stmt = Shop::central()->prepare(
            'SELECT i.*, s.name AS shop_name, s.slug AS shop_slug
             FROM invoices i
             JOIN shops s ON s.id = i.shop_id
             WHERE i.payment_token = :token'
        );
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function openInvoice(int $shopId): ?array
    {
        $stmt = Shop::central()->prepare(
            "SELECT * FROM invoices
             WHERE shop_id = :id AND status = 'open' AND IFNULL(type, 'period') != 'upgrade'
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(['id' => $shopId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function openUpgradeInvoice(int $shopId): ?array
    {
        $stmt = Shop::central()->prepare(
            "SELECT * FROM invoices
             WHERE shop_id = :id AND status = 'open' AND type = 'upgrade'
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(['id' => $shopId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function ensureOpenInvoice(int $shopId): array
    {
        $existing = self::openInvoice($shopId);
        if ($existing) {
            return $existing;
        }

        $shop = self::shopRow($shopId);
        if (!$shop) {
            throw new RuntimeException('Shop not found.');
        }
        $plan = !empty($shop['plan_id']) ? Plan::find((int) $shop['plan_id']) : null;
        $amount = (int) ($plan['price_monthly'] ?? 0);
        $start = date('Y-m-d H:i:s');
        $end = date('Y-m-d H:i:s', strtotime('+1 month'));
        $due = date('Y-m-d H:i:s', strtotime('+' . self::graceDays() . ' days'));
        $subId = self::subscriptionId($shopId);

        Shop::central()->prepare(
            'INSERT INTO invoices (shop_id, subscription_id, number, amount, currency, status, period_start, period_end, due_at, payment_token, type)
             VALUES (:shop_id, :subscription_id, :number, :amount, :currency, :status, :period_start, :period_end, :due_at, :payment_token, :type)'
        )->execute([
            'shop_id' => $shopId,
            'subscription_id' => $subId,
            'number' => self::nextNumber(),
            'amount' => $amount,
            'currency' => 'MWK',
            'status' => 'open',
            'period_start' => $start,
            'period_end' => $end,
            'due_at' => $due,
            'payment_token' => unique_token(16),
            'type' => 'period',
        ]);

        $invoice = self::openInvoice($shopId);
        if (!$invoice) {
            throw new RuntimeException('Could not create the invoice.');
        }

        $email = self::shopOwnerEmail($shop);
        if ($email !== '') {
            Mailer::send(
                $email,
                'ShopPane invoice ' . $invoice['number'],
                "Your ShopPane invoice {$invoice['number']} for {$shop['name']} is ready.\nAmount: MK " . number_format($amount) . "\nPay from the shop admin Billing page."
            );
        }

        return $invoice;
    }

    public static function markPaid(int $invoiceId, string $provider, string $reference): void
    {
        $invoice = self::findInvoice($invoiceId);
        if (!$invoice) {
            throw new RuntimeException('Invoice not found.');
        }
        if ($invoice['status'] === 'paid') {
            return;
        }

        $isUpgrade = ((string) ($invoice['type'] ?? 'period')) === 'upgrade';
        $periodEnd = (string) ($invoice['period_end'] ?: date('Y-m-d H:i:s', strtotime('+1 month')));
        $pdo = Shop::central();
        $pdo->prepare(
            "UPDATE invoices SET status = 'paid', paid_at = datetime('now') WHERE id = :id"
        )->execute(['id' => $invoiceId]);
        $pdo->prepare(
            'INSERT INTO invoice_payments (invoice_id, provider, reference, amount, status)
             VALUES (:invoice_id, :provider, :reference, :amount, :status)'
        )->execute([
            'invoice_id' => $invoiceId,
            'provider' => $provider,
            'reference' => $reference,
            'amount' => (int) $invoice['amount'],
            'status' => 'paid',
        ]);

        if ($isUpgrade) {
            $pending = (int) ($invoice['pending_plan_id'] ?? 0);
            if ($pending > 0) {
                self::changePlan((int) $invoice['shop_id'], $pending);
            }
            return;
        }

        self::applyScheduledPlan((int) $invoice['shop_id']);
        $pdo->prepare(
            'UPDATE subscriptions
             SET status = :status, current_period_start = datetime(\'now\'), current_period_end = :period_end, updated_at = datetime(\'now\')
             WHERE shop_id = :shop_id'
        )->execute([
            'status' => 'active',
            'period_end' => $periodEnd,
            'shop_id' => (int) $invoice['shop_id'],
        ]);
        $pdo->prepare(
            'UPDATE shops SET billing_status = :status, current_period_end = :period_end WHERE id = :id'
        )->execute([
            'status' => 'active',
            'period_end' => $periodEnd,
            'id' => (int) $invoice['shop_id'],
        ]);
    }

    public static function markFailed(int $invoiceId, string $provider, string $reference): void
    {
        $invoice = self::findInvoice($invoiceId);
        if (!$invoice || $invoice['status'] === 'paid') {
            return;
        }
        Shop::central()->prepare(
            'INSERT INTO invoice_payments (invoice_id, provider, reference, amount, status)
             VALUES (:invoice_id, :provider, :reference, :amount, :status)'
        )->execute([
            'invoice_id' => $invoiceId,
            'provider' => $provider,
            'reference' => $reference,
            'amount' => (int) $invoice['amount'],
            'status' => 'failed',
        ]);
    }

    public static function changePlan(int $shopId, int $planId): void
    {
        $plan = Plan::find($planId);
        if (!$plan || (int) $plan['is_active'] !== 1) {
            throw new InvalidArgumentException('Choose a valid package.');
        }
        ShopAdminService::setPlan($shopId, $planId);
        Shop::central()->prepare(
            'UPDATE subscriptions SET plan_id = :plan_id, updated_at = datetime(\'now\') WHERE shop_id = :shop_id'
        )->execute(['plan_id' => $planId, 'shop_id' => $shopId]);

        $open = self::openInvoice($shopId);
        if ($open) {
            Shop::central()->prepare('UPDATE invoices SET amount = :amount WHERE id = :id')
                ->execute(['amount' => (int) $plan['price_monthly'], 'id' => (int) $open['id']]);
        }
        Shop::central()->prepare(
            'UPDATE subscriptions SET scheduled_plan_id = NULL, updated_at = datetime(\'now\') WHERE shop_id = :shop_id'
        )->execute(['shop_id' => $shopId]);
    }

    public static function requestUpgrade(int $shopId, int $planId): array
    {
        $plan = Plan::find($planId);
        if (!$plan || (int) $plan['is_active'] !== 1) {
            throw new InvalidArgumentException('Choose a valid package.');
        }
        $shop = self::shopRow($shopId);
        if (!$shop) {
            throw new RuntimeException('Shop not found.');
        }
        $current = !empty($shop['plan_id']) ? Plan::find((int) $shop['plan_id']) : null;
        $currentPrice = (int) ($current['price_monthly'] ?? 0);
        $newPrice = (int) $plan['price_monthly'];
        if ($newPrice <= $currentPrice) {
            throw new InvalidArgumentException('Choose a higher package to upgrade.');
        }

        $existing = self::openUpgradeInvoice($shopId);
        if ($existing && (int) ($existing['pending_plan_id'] ?? 0) === $planId) {
            return $existing;
        }
        if ($existing) {
            Shop::central()->prepare("UPDATE invoices SET status = 'void' WHERE id = :id")
                ->execute(['id' => (int) $existing['id']]);
        }

        $amount = self::proratedUpgradeAmount($shop, $currentPrice, $newPrice);
        $start = date('Y-m-d H:i:s');
        $end = (string) ($shop['current_period_end'] ?: date('Y-m-d H:i:s', strtotime('+1 month')));
        $due = date('Y-m-d H:i:s', strtotime('+' . self::graceDays() . ' days'));

        Shop::central()->prepare(
            'INSERT INTO invoices (shop_id, subscription_id, number, amount, currency, status, period_start, period_end, due_at, payment_token, type, pending_plan_id)
             VALUES (:shop_id, :subscription_id, :number, :amount, :currency, :status, :period_start, :period_end, :due_at, :payment_token, :type, :pending_plan_id)'
        )->execute([
            'shop_id' => $shopId,
            'subscription_id' => self::subscriptionId($shopId),
            'number' => self::nextNumber(),
            'amount' => $amount,
            'currency' => 'MWK',
            'status' => 'open',
            'period_start' => $start,
            'period_end' => $end,
            'due_at' => $due,
            'payment_token' => unique_token(16),
            'type' => 'upgrade',
            'pending_plan_id' => $planId,
        ]);

        $invoice = self::openUpgradeInvoice($shopId);
        if (!$invoice) {
            throw new RuntimeException('Could not create the upgrade invoice.');
        }
        return $invoice;
    }

    public static function scheduleDowngrade(int $shopId, int $planId): void
    {
        $plan = Plan::find($planId);
        if (!$plan || (int) $plan['is_active'] !== 1) {
            throw new InvalidArgumentException('Choose a valid package.');
        }
        $shop = self::shopRow($shopId);
        if (!$shop) {
            throw new RuntimeException('Shop not found.');
        }
        if ((int) ($shop['plan_id'] ?? 0) === $planId) {
            throw new InvalidArgumentException('That package is already active.');
        }
        Shop::central()->prepare(
            'UPDATE subscriptions SET scheduled_plan_id = :plan_id, updated_at = datetime(\'now\') WHERE shop_id = :shop_id'
        )->execute(['plan_id' => $planId, 'shop_id' => $shopId]);
    }

    public static function cancelScheduledPlan(int $shopId): void
    {
        Shop::central()->prepare(
            'UPDATE subscriptions SET scheduled_plan_id = NULL, updated_at = datetime(\'now\') WHERE shop_id = :shop_id'
        )->execute(['shop_id' => $shopId]);
    }

    public static function proratedUpgradeAmount(array $shop, int $currentPrice, int $newPrice): int
    {
        $diff = max(0, $newPrice - $currentPrice);
        $end = self::ts($shop['current_period_end'] ?? $shop['trial_ends_at'] ?? null);
        $start = self::ts($shop['trial_ends_at'] ?? null);
        $periodDays = 30;
        $stmt = Shop::central()->prepare('SELECT current_period_start, current_period_end FROM subscriptions WHERE shop_id = :id');
        $stmt->execute(['id' => (int) $shop['id']]);
        $sub = $stmt->fetch() ?: [];
        $subStart = self::ts($sub['current_period_start'] ?? null);
        $subEnd = self::ts($sub['current_period_end'] ?? null);
        if ($subStart && $subEnd && $subEnd > $subStart) {
            $periodDays = max(1, (int) ceil(($subEnd - $subStart) / 86400));
            $end = $subEnd;
        } elseif ($end && $start && $end > $start) {
            $periodDays = max(1, (int) ceil(($end - $start) / 86400));
        }
        $daysLeft = $end ? max(0, (int) ceil(($end - time()) / 86400)) : $periodDays;
        if ($daysLeft < 1) {
            $daysLeft = 1;
        }
        return (int) max(0, round($diff * ($daysLeft / $periodDays)));
    }

    /** @return array{users:int, products:int, over_users:bool, over_products:bool} */
    public static function usageAgainstPlan(int $shopId, array $plan): array
    {
        $shop = self::shopRow($shopId);
        $users = 0;
        $products = 0;
        if ($shop) {
            $pdo = Shop::openDatabaseFile((string) $shop['db_file']);
            if ($pdo) {
                try {
                    $users = (int) $pdo->query('SELECT COUNT(*) FROM admin_users WHERE is_active = 1')->fetchColumn();
                    $products = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
                } catch (Throwable) {
                }
            }
        }
        $maxUsers = (int) ($plan['max_users'] ?? -1);
        $maxProducts = (int) ($plan['max_products'] ?? -1);
        return [
            'users' => $users,
            'products' => $products,
            'over_users' => $maxUsers >= 0 && $users > $maxUsers,
            'over_products' => $maxProducts >= 0 && $products > $maxProducts,
        ];
    }

    private static function applyScheduledPlan(int $shopId): void
    {
        $planId = self::scheduledPlanId($shopId);
        if ($planId < 1) {
            return;
        }
        self::changePlan($shopId, $planId);
    }

    private static function scheduledPlanId(int $shopId): int
    {
        $stmt = Shop::central()->prepare('SELECT scheduled_plan_id FROM subscriptions WHERE shop_id = :id');
        $stmt->execute(['id' => $shopId]);
        return (int) ($stmt->fetchColumn() ?: 0);
    }

    public static function extendTrial(int $shopId, int $days): void
    {
        $days = max(1, min(90, $days));
        $shop = self::shopRow($shopId);
        if (!$shop) {
            throw new RuntimeException('Shop not found.');
        }
        $base = self::ts($shop['trial_ends_at'] ?? null);
        $from = ($base !== null && $base > time()) ? $base : time();
        $ends = date('Y-m-d H:i:s', strtotime('+' . $days . ' days', $from));
        Shop::central()->prepare(
            'UPDATE shops SET billing_status = :status, trial_ends_at = :ends, current_period_end = :ends WHERE id = :id'
        )->execute(['status' => 'trial', 'ends' => $ends, 'id' => $shopId]);
        Shop::central()->prepare(
            'UPDATE subscriptions SET status = :status, trial_ends_at = :ends, current_period_end = :ends, updated_at = datetime(\'now\') WHERE shop_id = :shop_id'
        )->execute(['status' => 'trialing', 'ends' => $ends, 'shop_id' => $shopId]);
        Shop::central()->prepare(
            "UPDATE invoices SET status = 'void' WHERE shop_id = :shop_id AND status = 'open'"
        )->execute(['shop_id' => $shopId]);
    }

    public static function collectedThisMonth(): int
    {
        return (int) Shop::central()->query(
            "SELECT COALESCE(SUM(amount), 0) FROM invoices
             WHERE status = 'paid' AND paid_at >= date('now', 'start of month')"
        )->fetchColumn();
    }

    public static function payingMrr(): int
    {
        return (int) Shop::central()->query(
            "SELECT COALESCE(SUM(p.price_monthly), 0)
             FROM shops s
             JOIN plans p ON p.id = s.plan_id
             WHERE s.status = 'active' AND s.billing_status = 'active'"
        )->fetchColumn();
    }

    public static function openInvoiceCount(): int
    {
        return (int) Shop::central()->query("SELECT COUNT(*) FROM invoices WHERE status = 'open'")->fetchColumn();
    }

    public static function pastDueCount(): int
    {
        return (int) Shop::central()->query("SELECT COUNT(*) FROM shops WHERE billing_status = 'past_due'")->fetchColumn();
    }

    /** @return array<string, mixed>|null */
    public static function shopRow(int $shopId): ?array
    {
        $stmt = Shop::central()->prepare('SELECT * FROM shops WHERE id = :id');
        $stmt->execute(['id' => $shopId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @param array<string, mixed> $shop */
    private static function inGrace(array $shop): bool
    {
        if ((string) ($shop['billing_status'] ?? '') !== 'past_due') {
            return false;
        }
        $invoice = self::openInvoice((int) $shop['id']);
        $due = self::ts($invoice['due_at'] ?? $shop['current_period_end'] ?? null);
        if ($due === null) {
            return true;
        }
        return time() <= $due;
    }

    private static function setStatus(int $shopId, string $billingStatus, string $subscriptionStatus): void
    {
        Shop::central()->prepare('UPDATE shops SET billing_status = :status WHERE id = :id')
            ->execute(['status' => $billingStatus, 'id' => $shopId]);
        Shop::central()->prepare(
            'UPDATE subscriptions SET status = :status, updated_at = datetime(\'now\') WHERE shop_id = :shop_id'
        )->execute(['status' => $subscriptionStatus, 'shop_id' => $shopId]);
    }

    private static function subscriptionId(int $shopId): ?int
    {
        $stmt = Shop::central()->prepare('SELECT id FROM subscriptions WHERE shop_id = :id');
        $stmt->execute(['id' => $shopId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private static function nextNumber(): string
    {
        $n = (int) Shop::central()->query('SELECT COUNT(*) FROM invoices')->fetchColumn() + 1;
        return 'SP-' . str_pad((string) $n, 6, '0', STR_PAD_LEFT);
    }

    /** @param array<string, mixed> $shop */
    private static function shopOwnerEmail(array $shop): string
    {
        $pdo = Shop::openDatabaseFile((string) $shop['db_file']);
        if ($pdo === null) {
            return '';
        }
        try {
            $email = (string) $pdo->query("SELECT value FROM settings WHERE key = 'email' LIMIT 1")->fetchColumn();
            return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
        } catch (Throwable) {
            return '';
        }
    }

    private static function ts(mixed $value): ?int
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        return $ts === false ? null : $ts;
    }

    private static function daysLeft(mixed $value): ?int
    {
        $ts = self::ts($value);
        if ($ts === null) {
            return null;
        }
        return (int) ceil(($ts - time()) / 86400);
    }
}
