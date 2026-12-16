<?php

declare(strict_types=1);

final class AdminDashboardController
{
    public function index(): void
    {
        Auth::requireLogin();
        $threshold = low_stock_threshold();
        $low = ProductService::needingStock($threshold, 1);
        $spotlight = $low ? ProductService::find((int) $low[0]['id']) : null;
        if (!$spotlight) {
            $latest = ProductService::latest(1);
            $spotlight = $latest[0] ?? null;
        }
        if ($spotlight && empty($spotlight['images'])) {
            $spotlight['images'] = ProductService::images((int) $spotlight['id']);
        }
        layout('admin', 'admin/dashboard', [
            'title' => 'Dashboard',
            'counts' => Order::counts(),
            'revenue' => Order::revenue(),
            'failed_payments' => Order::countPayment('failed'),
            'customer_count' => Customer::count(),
            'active_count' => ProductService::count(['status' => 'active']),
            'hidden_count' => ProductService::count(['status' => 'hidden']),
            'watch_count' => ProductService::count(['stock' => 'watch', 'low_threshold' => $threshold]),
            'category_count' => count(ProductService::categories()),
            'recent_orders' => Order::all(['limit' => 5]),
            'spotlight' => $spotlight,
        ]);
    }
}
