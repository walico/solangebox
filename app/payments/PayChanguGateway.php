<?php

declare(strict_types=1);

final class PayChanguGateway implements PaymentGateway
{
    public function createCheckout(array $order): string
    {
        $keys = self::keys();
        if ($keys['secret_key'] === '') {
            throw new RuntimeException('PayChangu is not configured yet. Add the secret key in settings.');
        }

        $txRef = 'pc_' . unique_token(10);
        Order::setPaymentRef((int) $order['id'], $txRef);

        $payload = [
            'amount' => (int) ($order['total'] ?? 0),
            'currency' => 'MWK',
            'email' => (string) ($order['email'] ?? ''),
            'first_name' => (string) ($order['customer_name'] ?? 'Customer'),
            'tx_ref' => $txRef,
            'callback_url' => $keys['callback_url'] !== '' ? $keys['callback_url'] : url('pay/paychangu'),
            'return_url' => url('pay/paychangu?token=' . rawurlencode((string) ($order['token'] ?? ''))),
            'customization' => [
                'title' => (string) setting('shop_name', 'ShopPane'),
                'description' => 'Order payment',
            ],
        ];

        $response = self::request('POST', 'https://api.paychangu.com/payment', $keys['secret_key'], $payload);
        $checkout = (string) ($response['data']['checkout_url'] ?? $response['data']['data']['checkout_url'] ?? '');
        if ($checkout === '') {
            throw new RuntimeException('PayChangu did not return a checkout URL.');
        }
        return $checkout;
    }

    public function handleReturn(): array
    {
        $token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
        $txRef = (string) ($_GET['tx_ref'] ?? $_POST['tx_ref'] ?? '');
        $order = $token !== '' ? Order::findByToken($token) : null;
        if (!$order && $txRef !== '') {
            $order = self::orderByRef($txRef);
        }
        if (!$order) {
            throw new RuntimeException('Order not found.');
        }

        $verified = self::verifyPayment((string) ($order['payment_ref'] ?: $txRef));
        if ($verified) {
            Order::markPaid((int) $order['id'], (string) ($order['payment_ref'] ?: $txRef));
            return ['ok' => true, 'order' => Order::find((int) $order['id'])];
        }

        Order::markFailed((int) $order['id'], $order['payment_ref'] ?? null);
        return ['ok' => false, 'order' => Order::find((int) $order['id'])];
    }

    public static function verifyWebhook(string $rawBody, string $signature): bool
    {
        $secret = self::keys()['webhook_secret'];
        if ($secret === '' || $signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, $signature);
    }

    public static function verifyPayment(string $txRef): bool
    {
        if ($txRef === '') {
            return false;
        }
        $keys = self::keys();
        if ($keys['secret_key'] === '') {
            return false;
        }
        $response = self::request(
            'GET',
            'https://api.paychangu.com/verify-payment/' . rawurlencode($txRef),
            $keys['secret_key']
        );
        $status = strtolower((string) ($response['data']['status'] ?? $response['status'] ?? ''));
        return in_array($status, ['success', 'successful', 'paid'], true);
    }

    /** @return array{public_key:string,secret_key:string,webhook_secret:string,callback_url:string} */
    public static function keys(): array
    {
        $shopSecret = '';
        $shopPublic = '';
        if (isset($GLOBALS['shop'])) {
            $shopSecret = trim((string) setting('paychangu_secret_key', ''));
            $shopPublic = trim((string) setting('paychangu_public_key', ''));
        }
        return [
            'public_key' => $shopPublic !== '' ? $shopPublic : (string) config('paychangu.public_key', ''),
            'secret_key' => $shopSecret !== '' ? $shopSecret : (string) config('paychangu.secret_key', ''),
            'webhook_secret' => (string) config('paychangu.webhook_secret', ''),
            'callback_url' => (string) config('paychangu.callback_url', ''),
        ];
    }

    /** @param array<string, mixed>|null $payload @return array<string, mixed> */
    private static function request(string $method, string $url, string $secret, ?array $payload = null): array
    {
        $headers = [
            'Accept: application/json',
            'Authorization: Bearer ' . $secret,
        ];
        $opts = [
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'timeout' => 20,
                'ignore_errors' => true,
            ],
        ];
        if ($payload !== null) {
            $opts['http']['header'] .= "\r\nContent-Type: application/json";
            $opts['http']['content'] = json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}';
        }
        $raw = @file_get_contents($url, false, stream_context_create($opts));
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }

    private static function orderByRef(string $ref): ?array
    {
        $stmt = db()->prepare('SELECT * FROM orders WHERE payment_ref = :ref LIMIT 1');
        $stmt->execute(['ref' => $ref]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
