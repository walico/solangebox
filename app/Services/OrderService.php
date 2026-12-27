<?php

declare(strict_types=1);

final class OrderService
{
    /**
     * Prices and stock come from the shop database. Client prices are ignored.
     *
     * @param array<string, mixed> $customer
     * @param list<array<string, mixed>> $lines
     * @param array<string, mixed> $options
     */
    public static function place(array $customer, array $lines, array $options = []): array
    {
        $grouped = [];
        foreach ($lines as $line) {
            if (!is_array($line)) {
                continue;
            }
            $productId = (int) ($line['product_id'] ?? 0);
            $variantId = ($line['variant_id'] ?? '') !== '' && $line['variant_id'] !== null
                ? (int) $line['variant_id']
                : 0;
            $qty = max(1, (int) ($line['qty'] ?? 1));
            if ($productId < 1) {
                continue;
            }
            $key = $productId . ':' . $variantId;
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'qty' => 0,
                ];
            }
            $grouped[$key]['qty'] += $qty;
        }

        if ($grouped === []) {
            throw new RuntimeException('Add at least one product.');
        }

        $items = [];
        foreach ($grouped as $line) {
            $product = ProductService::find((int) $line['product_id']);
            if (!$product || $product['status'] !== 'active') {
                throw new RuntimeException('A product in this order is not available.');
            }

            $variant = null;
            if ((int) $line['variant_id'] > 0) {
                $variant = ProductService::findVariant((int) $line['variant_id']);
                if (!$variant || (int) $variant['product_id'] !== (int) $product['id']) {
                    throw new RuntimeException('A product option in this order is not available.');
                }
            }

            $stock = $variant ? (int) $variant['stock'] : (int) $product['stock'];
            if ((int) $line['qty'] > $stock) {
                throw new RuntimeException($product['name'] . ' does not have enough stock.');
            }

            $unit = product_price($product, $variant);
            $qty = (int) $line['qty'];
            $items[] = [
                'product' => $product,
                'variant' => $variant,
                'qty' => $qty,
                'unit_price' => $unit,
                'line_total' => $unit * $qty,
                'label' => variant_label($variant, $product),
            ];
        }

        $total = 0;
        foreach ($items as $item) {
            $total += $item['line_total'];
        }

        $discountAmount = 0;
        $code = trim((string) ($options['discount_code'] ?? ''));
        if ($code !== '') {
            $discountAmount = self::discountAmountForCode($code, $total);
        }

        $shippingFee = 0;
        $zoneId = (int) ($options['shipping_zone_id'] ?? $customer['shipping_zone_id'] ?? 0);
        if ($zoneId > 0 && feature('shipping')) {
            $quote = ShippingService::feeFor($zoneId, max(0, $total - $discountAmount));
            $shippingFee = (int) $quote['fee'];
        }

        $extra = $options + [
            'shipping_zone_id' => $zoneId > 0 ? $zoneId : null,
            'shipping_fee' => $shippingFee,
            'discount_amount' => $discountAmount,
        ];

        $order = Order::createFromCart($customer, $items, $total, $extra);
        if (!empty($options['decrement_stock'])) {
            foreach ($items as $item) {
                ProductService::decrementStock(
                    (int) $item['product']['id'],
                    isset($item['variant']['id']) ? (int) $item['variant']['id'] : null,
                    (int) $item['qty']
                );
            }
        }
        $order['items'] = Order::items((int) $order['id']);
        $email = trim((string) ($customer['email'] ?? ''));
        if ($email !== '' && ($options['channel'] ?? 'online') !== 'pos') {
            $linesText = [];
            foreach ($order['items'] as $item) {
                $linesText[] = ($item['name'] ?? 'Item') . ' x' . (int) ($item['qty'] ?? 1);
            }
            Mailer::send(
                $email,
                'Your ' . setting('shop_name', 'shop') . ' order',
                "Thank you for your order.\n\n" . implode("\n", $linesText) . "\n\nTotal: " . money((int) $order['total'])
            );
        }
        return $order;
    }

    public static function discountAmountForCode(string $code, int $subtotal): int
    {
        $needle = strtolower(trim($code));
        foreach (DiscountService::activeNow() as $discount) {
            if (strtolower((string) $discount['name']) !== $needle) {
                continue;
            }
            if (($discount['type'] ?? '') === 'fixed') {
                return min($subtotal, max(0, (int) $discount['value']));
            }
            $pct = max(0, min(100, (int) $discount['value']));
            return (int) round($subtotal * $pct / 100);
        }
        throw new RuntimeException('That discount code is not active.');
    }
}
