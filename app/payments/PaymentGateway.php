<?php

declare(strict_types=1);

interface PaymentGateway
{
    public function createCheckout(array $order): string;

    public function handleReturn(): array;
}

function payment_gateway(): PaymentGateway
{
    $provider = 'sandbox';
    if (isset($GLOBALS['shop'])) {
        $provider = (string) setting('payment_mode', config('payment.provider', 'sandbox'));
    } else {
        $provider = (string) config('payment.provider', 'sandbox');
    }
    return match ($provider) {
        'paychangu' => new PayChanguGateway(),
        default => new SandboxGateway(),
    };
}
