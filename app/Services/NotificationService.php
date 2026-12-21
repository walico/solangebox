<?php

declare(strict_types=1);

final class NotificationService
{
    /** @return list<array{title:string, detail:string, href:string, tone:string}> */
    public static function shop(): array
    {
        $items = [];
        $threshold = low_stock_threshold();
        foreach (ProductService::needingStock($threshold, 5) as $product) {
            $items[] = [
                'title' => $product['name'] . ' is low on stock',
                'detail' => (int) $product['stock'] . ' left',
                'href' => url('admin/inventory?stock=watch'),
                'tone' => 'warn',
            ];
        }
        $pending = Order::counts()['pending'] ?? 0;
        if ($pending > 0) {
            $items[] = [
                'title' => $pending . ' order' . ($pending === 1 ? '' : 's') . ' awaiting payment',
                'detail' => 'Review pending checkouts',
                'href' => url('admin/orders?status=pending'),
                'tone' => 'info',
            ];
        }
        $failed = Order::countPayment('failed');
        if ($failed > 0) {
            $items[] = [
                'title' => $failed . ' failed payment' . ($failed === 1 ? '' : 's'),
                'detail' => 'Follow up with the customer',
                'href' => url('admin/orders?payment=failed'),
                'tone' => 'bad',
            ];
        }
        foreach (DiscountService::endingSoon(24) as $discount) {
            $items[] = [
                'title' => $discount['name'] . ' ends soon',
                'detail' => 'Flash sale ends ' . $discount['ends_at'],
                'href' => url('admin/discounts'),
                'tone' => 'info',
            ];
        }
        return $items;
    }

    /** @return list<array{title:string, detail:string, href:string, tone:string}> */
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
            ];
        }
        $recent = Shop::central()->query(
            "SELECT name, slug FROM shops WHERE created_at >= datetime('now', '-7 days') ORDER BY created_at DESC LIMIT 5"
        )->fetchAll();
        foreach ($recent as $shop) {
            $items[] = [
                'title' => $shop['name'] . ' joined this week',
                'detail' => $shop['slug'],
                'href' => url('superadmin/shops'),
                'tone' => 'info',
            ];
        }
        return $items;
    }
}
