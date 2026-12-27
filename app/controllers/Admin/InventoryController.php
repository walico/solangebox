<?php

declare(strict_types=1);

final class AdminInventoryController
{
    public function index(): void
    {
        Auth::requirePermission('inventory.manage');
        $stock = $this->stockFilter((string) ($_GET['stock'] ?? ''));
        $query = 'admin/products?tab=stock';
        if ($stock === 'low' || $stock === 'watch') {
            $query .= '&stock=low';
        } elseif ($stock === 'out') {
            $query .= '&stock=out';
        }
        redirect($query);
    }

    public function update(): void
    {
        Auth::requirePermission('inventory.manage');
        Csrf::verify();
        $stocks = $_POST['stock'] ?? [];
        $variantStocks = $_POST['variant_stock'] ?? [];
        ProductService::saveInventory(is_array($stocks) ? $stocks : [], is_array($variantStocks) ? $variantStocks : []);
        flash('success', 'Stock levels saved.');
        redirect('admin/products?tab=stock');
    }

    private function stockFilter(string $stock): string
    {
        return in_array($stock, ['low', 'out', 'watch'], true) ? $stock : '';
    }
}
