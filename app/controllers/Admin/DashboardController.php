<?php

declare(strict_types=1);

final class AdminDashboardController
{
    public function index(): void
    {
        Auth::requirePermission('dashboard.view');
        layout('admin', 'admin/dashboard', [
            'title' => 'Today',
            'dash' => ReportService::todayBoard(),
        ]);
    }
}
