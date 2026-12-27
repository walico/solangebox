<?php

declare(strict_types=1);

final class PayChanguWebhookController
{
    public function order(): void
    {
        $this->handle('order');
    }

    public function billing(): void
    {
        $this->handle('billing');
    }

    private function handle(string $kind): void
    {
        $raw = (string) file_get_contents('php://input');
        $signature = (string) ($_SERVER['HTTP_SIGNATURE'] ?? $_SERVER['HTTP_X_PAYCHANGU_SIGNATURE'] ?? '');
        if (!PayChanguGateway::verifyWebhook($raw, $signature)) {
            json_response(['error' => 'Invalid signature'], 401);
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            json_response(['error' => 'Invalid payload'], 422);
        }

        $txRef = (string) ($payload['tx_ref'] ?? $payload['data']['tx_ref'] ?? '');
        $status = strtolower((string) ($payload['status'] ?? $payload['data']['status'] ?? ''));
        $paid = in_array($status, ['success', 'successful', 'paid'], true);

        if ($kind === 'billing' && $paid && $txRef !== '') {
            $stmt = Shop::central()->prepare('SELECT id FROM invoices WHERE payment_token = :token OR number = :token LIMIT 1');
            $stmt->execute(['token' => $txRef]);
            $invoiceId = (int) $stmt->fetchColumn();
            if ($invoiceId > 0) {
                BillingService::markPaid($invoiceId, 'paychangu', $txRef);
            }
        }

        if ($kind === 'order' && $paid && $txRef !== '' && isset($GLOBALS['shop'])) {
            $stmt = db()->prepare('SELECT id FROM orders WHERE payment_ref = :ref LIMIT 1');
            $stmt->execute(['ref' => $txRef]);
            $orderId = (int) $stmt->fetchColumn();
            if ($orderId > 0) {
                Order::markPaid($orderId, $txRef);
            }
        }

        json_response(['ok' => true]);
    }
}
