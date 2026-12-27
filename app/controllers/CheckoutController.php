<?php

declare(strict_types=1);

final class CheckoutController
{
    public function __construct()
    {
        Storefront::prime();
    }

    public function show(): void
    {
        $cart = $this->cart();
        if ($cart['items'] === []) {
            flash('error', 'Your cart is empty.');
            redirect('cart');
        }

        layout('store', 'store/checkout', [
            'title' => 'Checkout',
            'items' => $cart['items'],
            'total' => $cart['total'],
            'zones' => feature('shipping') ? ShippingService::zones(true) : [],
        ]);
    }

    public function place(): void
    {
        Csrf::verify();

        $cart = $this->cart();
        if ($cart['items'] === []) {
            flash('error', 'Your cart is empty.');
            redirect('cart');
        }

        $customer = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'city' => trim((string) ($_POST['city'] ?? '')),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
            'shipping_zone_id' => (int) ($_POST['shipping_zone_id'] ?? 0),
        ];

        $errors = [];
        if ($customer['name'] === '') {
            $errors[] = 'Name is required.';
        }
        if ($customer['phone'] === '') {
            $errors[] = 'Phone number is required.';
        }
        if ($customer['address'] === '') {
            $errors[] = 'Delivery address is required.';
        }
        if (feature('shipping') && ShippingService::zones(true) && (int) $customer['shipping_zone_id'] < 1) {
            $errors[] = 'Choose a delivery zone.';
        }
        if ($customer['email'] !== '' && !filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if ($errors) {
            remember_old($customer);
            flash('error', implode(' ', $errors));
            redirect('checkout');
        }

        $lines = [];
        foreach ($cart['items'] as $item) {
            $lines[] = [
                'product_id' => (int) ($item['product']['id'] ?? 0),
                'variant_id' => $item['variant']['id'] ?? null,
                'qty' => (int) ($item['qty'] ?? 1),
            ];
        }

        $result = ApiClient::post('/api/orders', $customer + ['items' => $lines]);
        if ($result['status'] >= 400) {
            remember_old($customer);
            flash('error', (string) ($result['data']['error'] ?? 'The order could not be placed.'));
            redirect('checkout');
        }

        clear_old();
        $payUrl = (string) ($result['data']['payment_url'] ?? '');
        header('Location: ' . $payUrl, true, 302);
        exit;
    }

    public function sandbox(string $token): void
    {
        $result = ApiClient::get('/api/orders/' . rawurlencode($token));
        if ($result['status'] === 404) {
            http_response_code(404);
            layout('store', 'store/404', ['title' => 'Payment not found']);
            return;
        }

        layout('store', 'payments/sandbox', [
            'title' => 'Pay for order',
            'order' => $result['data']['order'] ?? [],
            'items' => $result['data']['items'] ?? [],
        ]);
    }

    public function sandboxReturn(): void
    {
        Csrf::verify();
        $result = ApiClient::post('/api/payments/sandbox', [
            'token' => (string) ($_POST['token'] ?? ''),
            'result' => (string) ($_POST['result'] ?? ''),
        ]);
        $order = $result['data']['order'] ?? [];
        if (!empty($result['data']['ok'])) {
            flash('success', 'Payment received. Thank you.');
        } else {
            flash('error', (string) ($result['data']['error'] ?? 'Payment was not completed. You can try again from this page.'));
        }
        redirect('order/' . ($order['token'] ?? ''));
    }

    public function paychanguReturn(): void
    {
        try {
            $result = payment_gateway()->handleReturn();
            $order = $result['order'] ?? [];
            if (!empty($result['ok'])) {
                flash('success', 'Payment received. Thank you.');
            } else {
                flash('error', 'Payment was not completed. You can try again from this page.');
            }
            redirect('order/' . ($order['token'] ?? ''));
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('cart');
        }
    }

    public function confirmation(string $token): void
    {
        $result = ApiClient::get('/api/orders/' . rawurlencode($token));
        if ($result['status'] === 404) {
            http_response_code(404);
            layout('store', 'store/404', ['title' => 'Order not found']);
            return;
        }

        $order = $result['data']['order'] ?? [];
        layout('store', 'store/order', [
            'title' => 'Order ' . ($order['token'] ?? ''),
            'order' => $order,
            'items' => $result['data']['items'] ?? [],
        ]);
    }

    /** @return array{items:list<array<string, mixed>>, total:int} */
    private function cart(): array
    {
        $result = ApiClient::get('/api/cart');
        return [
            'items' => is_array($result['data']['items'] ?? null) ? $result['data']['items'] : [],
            'total' => (int) ($result['data']['total'] ?? 0),
        ];
    }
}
