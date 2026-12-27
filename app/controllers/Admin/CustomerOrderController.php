<?php

declare(strict_types=1);

final class AdminCustomerOrderController
{
    public static function canOrders(): bool
    {
        return Auth::can('orders.manage') && feature('orders');
    }

    public static function canShipping(): bool
    {
        return Auth::can('shipping.manage') && feature('shipping');
    }

    public function index(): void
    {
        Auth::requireLogin();
        $canOrders = self::canOrders();
        $canShipping = self::canShipping();
        if (!$canOrders && !$canShipping) {
            $permission = Auth::can('shipping.manage') && !Auth::can('orders.manage') ? 'shipping.manage' : 'orders.manage';
            Auth::requirePermission($permission);
            Auth::requireFeature($permission === 'shipping.manage' ? 'shipping' : 'orders');
            return;
        }

        $shippingTabs = ['pending' => 'To pack', 'ready' => 'Ready to ship', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
        $tabs = $canOrders ? ['all' => 'All orders', 'unpaid' => 'Awaiting payment'] : [];
        if ($canOrders || $canShipping) {
            $tabs += $shippingTabs;
        }
        if ($canOrders) {
            $tabs['cancelled'] = 'Cancelled';
        }
        if ($canShipping) {
            $tabs['zones'] = 'Shipping zones';
        }

        $default = $canOrders ? 'all' : 'pending';
        $tab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : $default;
        if (!isset($tabs[$tab])) {
            if ($tab === 'zones') {
                Auth::requirePermission('shipping.manage');
                if (!Auth::requireFeature('shipping')) {
                    return;
                }
            }
            $tab = $default;
        }

        $q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $channel = is_string($_GET['channel'] ?? null) ? $_GET['channel'] : 'online';
        if (!in_array($channel, ['online', 'pos', 'all'], true)) {
            $channel = 'online';
        }

        $base = "o.channel != 'pos'";
        $conditions = [
            'all' => '1=1',
            'unpaid' => "o.status = 'pending'",
            'pending' => "$base AND o.payment_status = 'paid' AND o.status = 'paid' AND (o.courier IS NULL OR o.courier = '')",
            'ready' => "$base AND o.payment_status = 'paid' AND o.status = 'paid' AND o.courier IS NOT NULL AND o.courier != ''",
            'shipped' => "$base AND o.status = 'shipped'",
            'delivered' => "$base AND o.status = 'delivered'",
            'cancelled' => "o.status = 'cancelled'",
        ];

        $channelSql = match ($channel) {
            'pos' => "o.channel = 'pos'",
            'all' => '1=1',
            default => $base,
        };
        $whereFor = static function (string $key) use ($conditions, $channelSql): string {
            $sql = '(' . $conditions[$key] . ')';
            if (in_array($key, ['all', 'unpaid', 'cancelled'], true)) {
                $sql .= ' AND ' . $channelSql;
            }
            return $sql;
        };

        $counts = [];
        foreach (array_keys($tabs) as $key) {
            if (isset($conditions[$key])) {
                $counts[$key] = (int) db()->query('SELECT COUNT(*) FROM orders o WHERE ' . $whereFor($key))->fetchColumn();
            }
        }

        $orders = [];
        $total = 0;
        $perPage = 30;
        $page = max(1, (int) (is_scalar($_GET['page'] ?? null) ? $_GET['page'] : 1));
        if ($tab !== 'zones') {
            $where = $whereFor($tab);
            $params = [];
            if ($q !== '') {
                $search = ltrim($q, '#');
                $where .= " AND (o.customer_name LIKE :q OR o.customer_phone LIKE :q OR IFNULL(o.customer_email, '') LIKE :q
                    OR IFNULL(o.customer_city, '') LIKE :q OR CAST(o.id AS TEXT) LIKE :q
                    OR IFNULL(o.tracking_number, '') LIKE :q OR IFNULL(o.courier, '') LIKE :q
                    OR EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id = o.id AND oi.name LIKE :q))";
                $params['q'] = '%' . $search . '%';
            }
            $stmt = db()->prepare('SELECT COUNT(*) FROM orders o WHERE ' . $where);
            $stmt->execute($params);
            $total = (int) $stmt->fetchColumn();
            $pages = max(1, (int) ceil($total / $perPage));
            $page = min($page, $pages);
            $offset = ($page - 1) * $perPage;
            $stmt = db()->prepare(
                "SELECT o.*, (SELECT COALESCE(SUM(oi.qty), 0) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
                 FROM orders o WHERE $where
                 ORDER BY o.created_at DESC, o.id DESC
                 LIMIT $perPage OFFSET $offset"
            );
            $stmt->execute($params);
            $orders = $stmt->fetchAll();
        }

        layout('admin', 'admin/customer-orders', [
            'title' => 'Orders',
            'hide_page_title' => true,
            'tab' => $tab,
            'tabs' => $tabs,
            'counts' => $counts,
            'orders' => $orders,
            'q' => $q,
            'channel' => $channel,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
            'total' => $total,
            'can_orders' => $canOrders,
            'can_shipping' => $canShipping,
            'zones' => $tab === 'zones' ? ShippingService::zones() : [],
            'edit_zone' => $tab === 'zones' && !empty($_GET['zone']) && is_scalar($_GET['zone'])
                ? ShippingService::findZone((int) $_GET['zone']) : null,
        ]);
    }
}
