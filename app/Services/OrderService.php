<?php

declare(strict_types=1);

final class OrderService
{
    /**
     * Prices and stock come from the shop database. Client prices are ignored.
     *
     * @param array<string, mixed> $customer
     * @param list<array<string, mixed>> $lines
     */
    public static function place(array $customer, array $lines): array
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

        $order = Order::createFromCart($customer, $items, $total);
        $order['items'] = Order::items((int) $order['id']);
        return $order;
    }
}
