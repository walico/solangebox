<?php

declare(strict_types=1);

final class SuperAuditController
{
    public function index(): void
    {
        SuperAuth::requireArea('audit');
        layout('superadmin', 'superadmin/audit', [
            'title' => 'Audit log',
            'rows' => AuditLog::recent(100),
        ]);
    }
}
