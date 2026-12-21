<?php

declare(strict_types=1);

final class SuperDashboardController
{
    public function index(): void
    {
        SuperAuth::requireLogin();
        layout('superadmin', 'superadmin/dashboard', [
            'title' => 'Dashboard',
            'dash' => PlatformReportService::dashboard(),
        ]);
    }

    public function analytics(): void
    {
        SuperAuth::requireLogin();
        layout('superadmin', 'superadmin/dashboard', [
            'title' => 'Analytics',
            'dash' => PlatformReportService::dashboard(),
        ]);
    }
}
