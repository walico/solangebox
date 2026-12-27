<?php

declare(strict_types=1);

final class NotificationService
{
    /** @return list<array{title:string, detail:string, href:string, tone:string, icon:string, when:string}> */
    public static function shop(): array
    {
        $items = [];
        $threshold = low_stock_threshold();
        $alertLow = (string) setting('alert_low_stock', '1') !== '0';
        if ($alertLow) {
        foreach (ProductService::needingStock($threshold, 5) as $product) {
            $items[] = [
                'title' => $product['name'] . ' is low on stock',
                'detail' => (int) $product['stock'] . ' left · restock from inventory',
                'href' => url('admin/products?tab=stock&stock=low'),
                'tone' => 'warn',
                'icon' => 'inventory',
                'when' => 'Now',
            ];
        }
        }
        try {
            if ((string) setting('alert_returns', '1') !== '0') {
                $pendingReturns = (int) db()->query("SELECT COUNT(*) FROM order_returns WHERE status = 'pending'")->fetchColumn();
                if ($pendingReturns > 0) {
                    $items[] = [
                        'title' => $pendingReturns . ' return' . ($pendingReturns === 1 ? '' : 's') . ' waiting',
                        'detail' => 'Approve or decline from Receipts',
                        'href' => url('admin/orders?tab=returns'),
                        'tone' => 'warn',
                        'icon' => 'orders',
                        'when' => 'Now',
                    ];
                }
            }
            if ((string) setting('alert_deposits', '1') !== '0') {
                $openDeposits = (int) db()->query("SELECT COUNT(*) FROM cash_deposits WHERE status != 'banked'")->fetchColumn();
                if ($openDeposits > 0) {
                    $items[] = [
                        'title' => $openDeposits . ' deposit' . ($openDeposits === 1 ? '' : 's') . ' still open',
                        'detail' => 'Track bagged and picked-up cash',
                        'href' => url('admin/payouts?tab=deposits'),
                        'tone' => 'info',
                        'icon' => 'finance',
                        'when' => 'Today',
                    ];
                }
            }
            if ((string) setting('alert_devices', '1') !== '0') {
                $offline = 0;
                foreach (DeviceService::all() as $device) {
                    if (DeviceService::isOffline($device)) {
                        $offline++;
                    }
                }
                if ($offline > 0) {
                    $items[] = [
                        'title' => $offline . ' device' . ($offline === 1 ? '' : 's') . ' offline',
                        'detail' => 'Check Security → Devices',
                        'href' => url('admin/users?tab=devices'),
                        'tone' => 'warn',
                        'icon' => 'device',
                        'when' => 'Now',
                    ];
                }
            }
        } catch (Throwable $e) {
        }
        $pending = Order::counts()['pending'] ?? 0;
        if ($pending > 0) {
            $items[] = [
                'title' => $pending . ' order' . ($pending === 1 ? '' : 's') . ' awaiting payment',
                'detail' => 'Review pending checkouts',
                'href' => url('admin/orders?status=pending'),
                'tone' => 'info',
                'icon' => 'orders',
                'when' => 'Now',
            ];
        }
        $failed = Order::countPayment('failed');
        if ($failed > 0) {
            $items[] = [
                'title' => $failed . ' failed payment' . ($failed === 1 ? '' : 's'),
                'detail' => 'Follow up with the customer',
                'href' => url('admin/orders?payment=failed'),
                'tone' => 'bad',
                'icon' => 'orders',
                'when' => 'Now',
            ];
        }
        $billing = BillingService::snapshot(Shop::id());
        if (($billing['billing_status'] ?? '') === 'trial' && ($billing['trial_days_left'] ?? 99) <= 3) {
            $items[] = [
                'title' => 'Trial ending soon',
                'detail' => (int) $billing['trial_days_left'] . ' days left',
                'href' => url('admin/billing'),
                'tone' => 'warn',
                'icon' => 'finance',
                'when' => 'Today',
            ];
        }
        if (!empty($billing['open_invoice'])) {
            $items[] = [
                'title' => 'Invoice ' . $billing['open_invoice']['number'] . ' is open',
                'detail' => platform_money($billing['open_invoice']['amount']),
                'href' => url('admin/billing'),
                'tone' => 'warn',
                'icon' => 'finance',
                'when' => 'Today',
            ];
        }
        foreach (DiscountService::endingSoon(24) as $discount) {
            $items[] = [
                'title' => $discount['name'] . ' ends soon',
                'detail' => 'Flash sale ends ' . $discount['ends_at'],
                'href' => url('admin/discounts'),
                'tone' => 'info',
                'icon' => 'discounts',
                'when' => self::when((string) ($discount['ends_at'] ?? '')),
            ];
        }
        return $items;
    }

    /** @return list<array{title:string, detail:string, href:string, tone:string, icon:string, when:string}> */
    public static function platform(): array
    {
        $items = [];
        $disabled = (int) Shop::central()->query("SELECT COUNT(*) FROM shops WHERE status = 'disabled'")->fetchColumn();
        if ($disabled > 0) {
            $items[] = [
                'title' => $disabled . ' shop' . ($disabled === 1 ? '' : 's') . ' suspended',
                'detail' => 'Review shop status',
                'href' => url('superadmin/shops?status=disabled'),
                'tone' => 'warn',
                'icon' => 'shops',
                'when' => 'Now',
            ];
        }
        BillingService::refreshAll();
        $pastDue = BillingService::pastDueCount();
        if ($pastDue > 0) {
            $items[] = [
                'title' => $pastDue . ' shop' . ($pastDue === 1 ? '' : 's') . ' past due',
                'detail' => 'Review open invoices',
                'href' => url('superadmin/billing?status=open'),
                'tone' => 'warn',
                'icon' => 'finance',
                'when' => 'Today',
            ];
        }
        $openInvoices = BillingService::openInvoiceCount();
        if ($openInvoices > 0) {
            $items[] = [
                'title' => $openInvoices . ' open invoice' . ($openInvoices === 1 ? '' : 's'),
                'detail' => 'Waiting for payment',
                'href' => url('superadmin/billing?status=open'),
                'tone' => 'info',
                'icon' => 'finance',
                'when' => 'Today',
            ];
        }
        $recent = Shop::central()->query(
            "SELECT name, slug, created_at FROM shops WHERE created_at >= datetime('now', '-7 days') ORDER BY created_at DESC LIMIT 5"
        )->fetchAll();
        foreach ($recent as $shop) {
            $items[] = [
                'title' => $shop['name'] . ' joined this week',
                'detail' => $shop['slug'],
                'href' => url('superadmin/shops'),
                'tone' => 'info',
                'icon' => 'shops',
                'when' => self::when((string) ($shop['created_at'] ?? '')),
            ];
        }
        return $items;
    }

    private static function when(string $stamp): string
    {
        $time = strtotime($stamp);
        if ($time === false) {
            return 'Now';
        }
        $delta = time() - $time;
        if ($delta < 90) {
            return 'Now';
        }
        if ($delta < 3600) {
            return (int) floor($delta / 60) . 'm ago';
        }
        if ($delta < 86400) {
            return (int) floor($delta / 3600) . 'h ago';
        }
        if ($delta < 172800) {
            return 'Yesterday';
        }
        if ($delta < 0) {
            $ahead = abs($delta);
            if ($ahead < 3600) {
                return 'in ' . max(1, (int) floor($ahead / 60)) . 'm';
            }
            if ($ahead < 86400) {
                return 'in ' . (int) floor($ahead / 3600) . 'h';
            }
        }
        return date('j M', $time);
    }
}
