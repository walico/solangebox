<?php

declare(strict_types=1);

final class AdminOrderController
{
    public function index(): void
    {
        Auth::requirePermission('orders.manage');
        if (!Auth::requireFeature('orders')) {
            return;
        }
        $tab = (string) ($_GET['tab'] ?? 'all');
        if (!in_array($tab, ['all', 'returns', 'parked'], true)) {
            $tab = 'all';
        }
        $range = (string) ($_GET['range'] ?? '7d');
        if (!in_array($range, ['today', '7d', '30d'], true)) {
            $range = '7d';
        }
        $tender = (string) ($_GET['tender'] ?? '');
        if (!in_array($tender, ['card', 'cash', 'gift', 'split', 'refunded', 'mobile'], true)) {
            $tender = '';
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        $limit = max(30, min(300, (int) ($_GET['limit'] ?? 30)));
        [$from, $to] = CashService::rangeBounds($range);

        $returns = db()->query(
            "SELECT r.*, o.customer_name, o.total, o.payment_method
             FROM order_returns r
             JOIN orders o ON o.id = r.order_id
             ORDER BY CASE r.status WHEN 'pending' THEN 0 ELSE 1 END, r.id DESC"
        )->fetchAll();
        $pendingReturns = 0;
        foreach ($returns as $row) {
            if (($row['status'] ?? '') === 'pending') {
                $pendingReturns++;
            }
        }
        $parked = PosService::parkedTickets();

        $receipts = [];
        $tenderCounts = ['all' => 0, 'card' => 0, 'cash' => 0, 'gift' => 0, 'split' => 0, 'refunded' => 0];
        $totalMatching = 0;
        $receiptSummary = ['total' => 0, 'refunded' => 0, 'paid_count' => 0];
        if ($tab === 'all') {
            $where = ['o.created_at >= :from', 'o.created_at <= :to'];
            $params = ['from' => $from, 'to' => $to];
            if ($q !== '') {
                $where[] = '(o.customer_name LIKE :q OR o.customer_phone LIKE :q OR CAST(o.id AS TEXT) LIKE :q OR EXISTS (
                    SELECT 1 FROM order_items oi WHERE oi.order_id = o.id AND oi.name LIKE :q
                ))';
                $params['q'] = '%' . $q . '%';
            }
            $countStmt = db()->prepare('SELECT o.payment_method, IFNULL(o.refunded_amount, 0) AS refunded_amount FROM orders o WHERE ' . implode(' AND ', $where));
            $countStmt->execute($params);
            foreach ($countStmt->fetchAll() as $row) {
                $tenderCounts['all']++;
                $method = (string) ($row['payment_method'] ?? '');
                if (isset($tenderCounts[$method])) {
                    $tenderCounts[$method]++;
                }
                if ((int) $row['refunded_amount'] > 0) {
                    $tenderCounts['refunded']++;
                }
            }
            if ($tender === 'refunded') {
                $where[] = 'IFNULL(o.refunded_amount, 0) > 0';
            } elseif ($tender !== '') {
                $where[] = 'o.payment_method = :tender';
                $params['tender'] = $tender;
            }
            $sqlWhere = implode(' AND ', $where);
            $totalStmt = db()->prepare('SELECT COUNT(*) FROM orders o WHERE ' . $sqlWhere);
            $totalStmt->execute($params);
            $totalMatching = (int) $totalStmt->fetchColumn();
            $summaryStmt = db()->prepare(
                "SELECT COALESCE(SUM(CASE WHEN o.payment_status = 'paid' AND o.status <> 'cancelled' THEN o.total ELSE 0 END), 0) AS total,
                        COALESCE(SUM(CASE WHEN o.payment_status = 'paid' AND o.status <> 'cancelled' THEN IFNULL(o.refunded_amount, 0) ELSE 0 END), 0) AS refunded,
                        COALESCE(SUM(CASE WHEN o.payment_status = 'paid' AND o.status <> 'cancelled' THEN 1 ELSE 0 END), 0) AS paid_count
                 FROM orders o WHERE " . $sqlWhere
            );
            $summaryStmt->execute($params);
            $receiptSummary = $summaryStmt->fetch() ?: $receiptSummary;
            $stmt = db()->prepare(
                'SELECT o.*, u.full_name AS staff_name, u.username AS staff_username
                 FROM orders o
                 LEFT JOIN admin_users u ON u.id = o.cashier_id
                 WHERE ' . $sqlWhere . '
                 ORDER BY o.created_at DESC, o.id DESC
                 LIMIT ' . $limit
            );
            $stmt->execute($params);
            $receipts = $stmt->fetchAll();
            foreach ($receipts as &$receipt) {
                $items = Order::items((int) $receipt['id']);
                $thumbs = [];
                foreach ($items as $item) {
                    if (empty($item['product_id'])) {
                        continue;
                    }
                    $images = ProductService::images((int) $item['product_id']);
                    if (!empty($images[0]['path'])) {
                        $thumbs[] = $images[0]['path'];
                    }
                    if (count($thumbs) >= 3) {
                        break;
                    }
                }
                $receipt['items'] = $items;
                $receipt['thumbs'] = $thumbs;
                $receipt['item_count'] = array_sum(array_map(static fn ($item) => (int) $item['qty'], $items));
            }
            unset($receipt);
        }

        layout('admin', 'admin/orders/index', [
            'title' => 'Receipts',
            'hide_page_title' => true,
            'tab' => $tab,
            'range' => $range,
            'tender' => $tender,
            'q' => $q,
            'limit' => $limit,
            'receipts' => $receipts,
            'total_matching' => $totalMatching,
            'receipt_summary' => $receiptSummary,
            'tender_counts' => $tenderCounts,
            'returns' => $returns,
            'pending_returns' => $pendingReturns,
            'parked' => $parked,
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('orders.manage');
        if (!Auth::requireFeature('orders')) {
            return;
        }
        $order = Order::find((int) $id);
        if (!$order) {
            http_response_code(404);
            layout('admin', 'admin/404', ['title' => 'Not found']);
            return;
        }
        $returns = db()->prepare('SELECT * FROM order_returns WHERE order_id = :id ORDER BY id DESC');
        $returns->execute(['id' => (int) $order['id']]);
        layout('admin', 'admin/orders/show', [
            'title' => (($_GET['from'] ?? '') === 'customer-orders' ? 'Order #' : 'Receipt #') . $order['id'],
            'hide_page_title' => true,
            'order' => $order,
            'items' => Order::items((int) $order['id']),
            'shipment' => class_exists('ShippingService') ? ShippingService::forOrder((int) $order['id']) : null,
            'returns' => $returns->fetchAll(),
        ]);
    }

    public function requestReturn(string $id): void
    {
        Auth::requirePermission('orders.manage');
        if (!Auth::requireFeature('orders')) {
            return;
        }
        Csrf::verify();
        $order = Order::find((int) $id);
        if (!$order) {
            redirect('admin/orders');
        }
        $items = Order::items((int) $order['id']);
        $picked = [];
        $amount = 0;
        $posted = $_POST['qty'] ?? [];
        foreach ($items as $item) {
            $qty = max(0, min((int) $item['qty'], (int) ($posted[$item['id']] ?? 0)));
            if ($qty < 1) {
                continue;
            }
            $line = (int) round(((int) $item['line_total'] / max(1, (int) $item['qty'])) * $qty);
            $picked[] = [
                'item_id' => (int) $item['id'],
                'product_id' => (int) ($item['product_id'] ?? 0),
                'variant_id' => (int) ($item['variant_id'] ?? 0),
                'name' => (string) $item['name'],
                'qty' => $qty,
                'amount' => $line,
            ];
            $amount += $line;
        }
        if (!$picked) {
            flash('error', 'Pick at least one item to return.');
            redirect('admin/orders/' . $id);
        }
        db()->prepare(
            'INSERT INTO order_returns (order_id, items_json, amount, reason, status, requested_by)
             VALUES (:order_id, :items_json, :amount, :reason, \'pending\', :requested_by)'
        )->execute([
            'order_id' => (int) $order['id'],
            'items_json' => json_encode($picked, JSON_UNESCAPED_UNICODE),
            'amount' => $amount,
            'reason' => trim((string) ($_POST['reason'] ?? '')) ?: null,
            'requested_by' => Auth::id(),
        ]);
        ShopActivity::log('refund', 'Return requested for receipt #' . $order['id'] . ' · ' . money($amount), [
            'type' => 'order',
            'id' => (int) $order['id'],
        ]);
        flash('success', 'Return requested.');
        redirect('admin/orders?tab=returns');
    }

    public function resolveReturn(string $id): void
    {
        Auth::requirePermission('orders.manage');
        if (!Auth::requireFeature('orders')) {
            return;
        }
        Csrf::verify();
        $stmt = db()->prepare('SELECT * FROM order_returns WHERE id = :id');
        $stmt->execute(['id' => (int) $id]);
        $row = $stmt->fetch();
        if (!$row || ($row['status'] ?? '') !== 'pending') {
            flash('error', 'That return is already settled.');
            redirect('admin/orders?tab=returns');
        }
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'decline') {
            db()->prepare(
                "UPDATE order_returns SET status = 'declined', approved_by = :user, resolved_at = datetime('now') WHERE id = :id"
            )->execute(['user' => Auth::id(), 'id' => (int) $id]);
            ShopActivity::log('refund', 'Declined return #' . $id, ['type' => 'order_return', 'id' => (int) $id]);
            flash('success', 'Return declined.');
            redirect('admin/orders?tab=returns');
        }
        $items = json_decode((string) $row['items_json'], true);
        if (!is_array($items)) {
            $items = [];
        }
        foreach ($items as $item) {
            if (!empty($item['product_id'])) {
                ProductService::incrementStock(
                    (int) $item['product_id'],
                    !empty($item['variant_id']) ? (int) $item['variant_id'] : null,
                    (int) ($item['qty'] ?? 1)
                );
            }
        }
        $order = Order::find((int) $row['order_id']);
        $amount = (int) $row['amount'];
        db()->prepare('UPDATE orders SET refunded_amount = IFNULL(refunded_amount, 0) + :amount WHERE id = :id')
            ->execute(['amount' => $amount, 'id' => (int) $row['order_id']]);
        db()->prepare(
            "UPDATE order_returns SET status = 'approved', approved_by = :user, resolved_at = datetime('now') WHERE id = :id"
        )->execute(['user' => Auth::id(), 'id' => (int) $id]);
        if ($order && !empty($order['customer_id'])) {
            MemberService::revoke((int) $order['customer_id'], $amount);
        }
        ShopActivity::log('refund', 'Approved return #' . $id . ' · ' . money($amount), [
            'type' => 'order_return',
            'id' => (int) $id,
        ]);
        flash('success', 'Return approved and stock restored.');
        redirect('admin/orders?tab=returns');
    }

    public function updateStatus(string $id): void
    {
        Auth::requirePermission('orders.manage');
        if (!Auth::requireFeature('orders')) {
            return;
        }
        Csrf::verify();
        try {
            Order::setStatus((int) $id, (string) ($_POST['status'] ?? ''));
            flash('success', 'Order status updated.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/orders/' . $id . (($_POST['from'] ?? '') === 'customer-orders' ? '?from=customer-orders' : ''));
    }

    public function updateContact(string $id): void
    {
        Auth::requirePermission('orders.manage');
        if (!Auth::requireFeature('orders')) {
            return;
        }
        Csrf::verify();
        $order = Order::find((int) $id);
        if (!$order) {
            redirect('admin/orders');
        }

        $data = [
            'name' => trim((string) ($_POST['customer_name'] ?? '')),
            'email' => trim((string) ($_POST['customer_email'] ?? '')),
            'phone' => trim((string) ($_POST['customer_phone'] ?? '')),
            'address' => trim((string) ($_POST['customer_address'] ?? '')),
            'city' => trim((string) ($_POST['customer_city'] ?? '')),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
        ];
        if ($data['name'] === '' || $data['phone'] === '' || $data['address'] === '') {
            flash('error', 'Name, phone, and delivery address are required.');
            redirect('admin/orders/' . $id . (($_POST['from'] ?? '') === 'customer-orders' ? '?from=customer-orders' : ''));
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Please enter a valid email address.');
            redirect('admin/orders/' . $id . (($_POST['from'] ?? '') === 'customer-orders' ? '?from=customer-orders' : ''));
        }

        Order::updateContact((int) $id, $data);
        flash('success', 'Delivery details saved.');
        redirect('admin/orders/' . $id . (($_POST['from'] ?? '') === 'customer-orders' ? '?from=customer-orders' : ''));
    }
}
