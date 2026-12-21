<?php

declare(strict_types=1);

final class AdminSearchController
{
    public function index(): void
    {
        Auth::requireLogin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $products = [];
        $orders = [];
        $customers = [];
        if ($q !== '') {
            if (Auth::can('products.manage')) {
                $products = ProductService::catalog(['q' => $q, 'sort' => 'name']);
            }
            if (Auth::can('orders.manage')) {
                $orders = Order::all(['q' => $q, 'limit' => 20]);
            }
            if (Auth::can('customers.view')) {
                $customers = Customer::all($q);
            }
        }
        layout('admin', 'admin/search', [
            'title' => 'Search',
            'q' => $q,
            'products' => array_slice($products, 0, 20),
            'orders' => $orders,
            'customers' => array_slice($customers, 0, 20),
        ]);
    }

    public function notifications(): void
    {
        Auth::requireLogin();
        json_response(['items' => NotificationService::shop()]);
    }
}
