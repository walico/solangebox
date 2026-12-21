<?php

declare(strict_types=1);

final class AdminDashboardController
{
    public function index(): void
    {
        Auth::requirePermission('dashboard.view');
        $range = (string) ($_GET['range'] ?? '30d');
        $categoryId = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int) $_GET['category_id'] : null;
        $data = ReportService::dashboard($range, $categoryId);
        layout('admin', 'admin/dashboard', [
            'title' => 'Dashboard',
            'dash' => $data,
            'categories' => ProductService::categoryRoots(),
        ]);
    }
}
