<?php

declare(strict_types=1);

final class SuperDashboardController
{
    public function index(): void
    {
        SuperAuth::requireArea('dashboard');
        layout('superadmin', 'superadmin/dashboard', [
            'title' => 'Dashboard',
            'dash' => PlatformReportService::dashboard(),
        ]);
    }

    public function analytics(): void
    {
        SuperAuth::requireArea('analytics');
        layout('superadmin', 'superadmin/analytics', [
            'title' => 'Analytics',
            'analytics' => PlatformReportService::analytics(),
        ]);
    }
}
