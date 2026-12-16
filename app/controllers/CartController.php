<?php

declare(strict_types=1);

final class CartController
{
    public function __construct()
    {
        Storefront::prime();
    }

    public function show(): void
    {
        $cart = $this->cart();
        layout('store', 'store/cart', [
            'title' => 'Cart',
            'items' => $cart['items'],
            'total' => $cart['total'],
        ]);
    }

    public function add(): void
    {
        Csrf::verify();
        $productId = (int) ($_POST['product_id'] ?? 0);
        $variantId = ($_POST['variant_id'] ?? '') !== '' ? (int) $_POST['variant_id'] : null;
        $qty = max(1, (int) ($_POST['qty'] ?? 1));

        $result = ApiClient::post('/api/cart', [
            'product_id' => $productId,
            'variant_id' => $variantId,
            'qty' => $qty,
        ]);
        if ($result['status'] === 422 && !empty($result['data']['slug'])) {
            flash('error', (string) ($result['data']['error'] ?? 'Please choose an option.'));
            redirect('product/' . $result['data']['slug']);
        }
        if ($result['status'] >= 400) {
            flash('error', (string) ($result['data']['error'] ?? 'That product is no longer available.'));
            redirect('cart');
        }

        $name = 'Item';
        foreach ($result['data']['items'] ?? [] as $item) {
            if ((int) ($item['product']['id'] ?? 0) === $productId) {
                $name = (string) $item['product']['name'];
                break;
            }
        }
        flash('success', $name . ' has been added to your cart.');
        redirect('cart');
    }

    public function update(): void
    {
        Csrf::verify();
        $qtys = $_POST['qty'] ?? [];
        ApiClient::post('/api/cart/update', [
            'qty' => is_array($qtys) ? $qtys : [],
        ]);
        flash('success', 'Cart updated.');
        redirect('cart');
    }

    public function remove(): void
    {
        Csrf::verify();
        ApiClient::post('/api/cart/remove', [
            'key' => (string) ($_POST['key'] ?? ''),
        ]);
        flash('success', 'Item removed.');
        redirect('cart');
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
