<?php

declare(strict_types=1);

final class AdminInventoryController
{
    public function index(): void
    {
        Auth::requirePermission('inventory.manage');
        $stock = $this->stockFilter((string) ($_GET['stock'] ?? ''));
        $threshold = low_stock_threshold();
        $filters = ['sort' => $stock !== '' ? 'stock' : 'name'];
        if ($stock !== '') {
            $filters['stock'] = $stock;
            $filters['low_threshold'] = $threshold;
        }

        $products = ProductService::catalog($filters);
        foreach ($products as &$product) {
            $product['variants'] = ProductService::variants((int) $product['id']);
        }
        unset($product);

        layout('admin', 'admin/inventory/index', [
            'title' => 'Inventory',
            'products' => $products,
            'stock' => $stock,
            'threshold' => $threshold,
            'counts' => [
                'all' => ProductService::count(),
                'low' => ProductService::count(['stock' => 'low', 'low_threshold' => $threshold]),
                'out' => ProductService::count(['stock' => 'out']),
                'watch' => ProductService::count(['stock' => 'watch', 'low_threshold' => $threshold]),
            ],
        ]);
    }

    public function update(): void
    {
        Auth::requirePermission('inventory.manage');
        Csrf::verify();
        $stocks = $_POST['stock'] ?? [];
        $variantStocks = $_POST['variant_stock'] ?? [];
        ProductService::saveInventory(is_array($stocks) ? $stocks : [], is_array($variantStocks) ? $variantStocks : []);
        flash('success', 'Stock levels saved.');
        $stock = $this->stockFilter((string) ($_POST['return_stock'] ?? ''));
        redirect('admin/inventory' . ($stock !== '' ? '?stock=' . $stock : ''));
    }

    private function stockFilter(string $stock): string
    {
        return in_array($stock, ['low', 'out', 'watch'], true) ? $stock : '';
    }
}
