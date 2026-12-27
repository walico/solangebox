<?php

declare(strict_types=1);

final class AdminPosController
{
    public function index(): void
    {
        if (($_GET['tab'] ?? '') === 'discounts') {
            (new AdminDiscountController())->index();
            return;
        }
        Auth::requirePermission('pos.use');
        if (!Auth::requireFeature('pos')) {
            return;
        }
        $session = PosService::openSession();
        $resume = null;
        $resumeId = (int) ($_GET['resume'] ?? 0);
        if ($resumeId > 0 && $session) {
            $resume = PosService::takeParked($resumeId);
        } elseif ($resumeId > 0) {
            flash('error', 'Open the till before resuming a parked ticket.');
        }
        layout('admin', 'admin/pos', [
            'title' => 'Register',
            'session' => $session,
            'categories' => ProductService::categoryRoots(),
            'products' => PosService::catalog(),
            'discounts' => DiscountService::activeNow(),
            'sold' => PosService::soldCounts(),
            'cash_sales' => $session ? PosService::cashSales((int) $session['id']) : 0,
            'till_summary' => $session ? PosService::sessionSummary((int) $session['id']) : ['sales' => 0, 'amount' => 0, 'last_at' => null],
            'members' => Auth::can('customers.view') ? array_slice(Customer::all(), 0, 80) : [],
            'parked' => PosService::parkedTickets(),
            'resume' => $resume,
        ]);
    }

    public function parkedList(): void
    {
        $this->guard();
        json_response(['ok' => true, 'tickets' => PosService::parkedTickets()]);
    }

    public function park(): void
    {
        $this->guard();
        Csrf::verify();
        $payload = json_decode((string) ($_POST['payload'] ?? '{}'), true);
        if (!is_array($payload)) {
            $payload = [];
        }
        $row = PosService::parkTicket($payload, (string) ($_POST['ticket_no'] ?? ''), trim((string) ($_POST['note'] ?? '')));
        json_response(['ok' => true, 'ticket' => $row]);
    }

    public function resumeParked(string $id): void
    {
        $this->guard();
        Csrf::verify();
        $row = PosService::takeParked((int) $id);
        if (!$row) {
            json_response(['ok' => false, 'error' => 'That ticket is gone.'], 404);
        }
        json_response(['ok' => true, 'ticket' => $row]);
    }

    public function unlockTill(): void
    {
        Auth::requireLogin();
        Csrf::verify();
        $pin = is_string($_POST['pin'] ?? null) ? $_POST['pin'] : '';
        $result = PinService::verify((int) Auth::id(), $pin);
        if (!$result['ok']) {
            if (!empty($result['locked'])) {
                flash('error', $result['error']);
                json_response(['ok' => false, 'locked' => true, 'error' => $result['error'], 'redirect' => url('admin/login')], 423);
            }
            json_response(['ok' => false, 'error' => $result['error']], 422);
        }
        if (!empty($result['legacy'])) {
            json_response(['ok' => true, 'redirect' => url('admin/account/pin')]);
        }
        json_response(['ok' => true]);
    }

    public function openTill(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            $user = Auth::user() ?: [];
            PosService::startSession(
                (int) ($user['id'] ?? 0),
                (string) ($user['full_name'] ?: ($user['username'] ?? 'Cashier')),
                (int) ($_POST['opening_float'] ?? 0)
            );
            flash('success', 'Till opened.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/pos');
    }

    public function closeTill(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            $closed = PosService::closeSession((int) ($_POST['closing_cash'] ?? 0), trim((string) ($_POST['notes'] ?? '')));
            $diff = (int) $closed['closing_cash'] - (int) $closed['expected_cash'];
            flash('success', 'Till closed. Counted ' . money((int) $closed['closing_cash']) . ', expected ' . money((int) $closed['expected_cash']) . ' (' . ($diff >= 0 ? '+' : '') . money($diff) . ').');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/pos');
    }

    public function sale(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            $items = json_decode((string) ($_POST['items'] ?? '[]'), true);
            $order = PosService::sale([
                'items' => is_array($items) ? $items : [],
                'payment_method' => (string) ($_POST['payment_method'] ?? 'cash'),
                'customer_id' => (int) ($_POST['customer_id'] ?? 0),
                'customer_name' => (string) ($_POST['customer_name'] ?? ''),
                'customer_phone' => (string) ($_POST['customer_phone'] ?? ''),
                'customer_email' => (string) ($_POST['customer_email'] ?? ''),
                'discount_code' => (string) ($_POST['discount_code'] ?? ''),
                'tendered' => (int) ($_POST['tendered'] ?? 0),
                'notes' => (string) ($_POST['notes'] ?? ''),
            ], Auth::user() ?: []);
            $ajax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
                || (string) ($_POST['ajax'] ?? '') === '1';
            if ($ajax) {
                json_response([
                    'ok' => true,
                    'order' => [
                        'id' => (int) $order['id'],
                        'total' => (int) $order['total'],
                        'tendered' => (int) ($order['tendered'] ?? $order['total']),
                        'change' => (int) ($order['change'] ?? 0),
                        'customer_name' => (string) $order['customer_name'],
                        'payment_method' => (string) ($order['payment_method'] ?? 'cash'),
                        'created_at' => (string) $order['created_at'],
                        'discount_amount' => (int) ($order['discount_amount'] ?? 0),
                        'items' => $order['items'] ?? [],
                    ],
                    'receipt_url' => url('admin/pos/receipt/' . $order['id']),
                ]);
            }
            flash('success', 'Sale #' . $order['id'] . ' recorded.');
            redirect('admin/pos/receipt/' . $order['id']);
        } catch (Throwable $e) {
            $ajax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
                || (string) ($_POST['ajax'] ?? '') === '1';
            if ($ajax) {
                json_response(['ok' => false, 'error' => $e->getMessage()], 422);
            }
            flash('error', $e->getMessage());
            redirect('admin/pos');
        }
    }

    public function receipt(string $id): void
    {
        $this->guard();
        $order = Order::find((int) $id);
        if (!$order || ($order['channel'] ?? '') !== 'pos') {
            redirect('admin/pos');
        }
        layout('admin', 'admin/pos-receipt', [
            'title' => 'Receipt #' . $order['id'],
            'order' => $order,
            'items' => Order::items((int) $order['id']),
        ]);
    }

    public function emailReceipt(string $id): void
    {
        $this->guard();
        Csrf::verify();
        $order = Order::find((int) $id);
        $ajax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || (string) ($_POST['ajax'] ?? '') === '1';
        if (!$order || ($order['channel'] ?? '') !== 'pos') {
            if ($ajax) {
                json_response(['ok' => false, 'error' => 'Receipt not found.'], 404);
            }
            redirect('admin/pos');
        }
        $email = trim((string) ($_POST['email'] ?? $order['customer_email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ($ajax) {
                json_response(['ok' => false, 'error' => 'Enter a valid email address.'], 422);
            }
            flash('error', 'Enter a valid email address.');
            redirect('admin/pos/receipt/' . $order['id']);
        }
        $items = Order::items((int) $order['id']);
        $lines = [];
        foreach ($items as $item) {
            $lines[] = ($item['name'] ?? 'Item') . ' x' . (int) ($item['qty'] ?? 1) . '  ' . money((int) ($item['line_total'] ?? 0));
        }
        $sent = Mailer::send(
            $email,
            'Receipt #' . $order['id'] . ' · ' . setting('shop_name', 'shop'),
            "Thank you for shopping with us.\n\n" . implode("\n", $lines) . "\n\nTotal: " . money((int) $order['total'])
        );
        if ($ajax) {
            json_response($sent ? ['ok' => true] : ['ok' => false, 'error' => 'Could not send the receipt.'], $sent ? 200 : 422);
        }
        flash($sent ? 'success' : 'error', $sent ? 'Receipt emailed.' : 'Could not send the receipt.');
        redirect('admin/pos/receipt/' . $order['id']);
    }

    private function guard(): void
    {
        Auth::requirePermission('pos.use');
        if (!Auth::requireFeature('pos')) {
            exit;
        }
    }
}
