<?php

declare(strict_types=1);

final class AdminArchiveController
{
    public function index(): void
    {
        Auth::requirePermission('reports.view');
        $tab = (string) ($_GET['tab'] ?? 'days');
        if (!in_array($tab, ['days', 'exports'], true)) {
            $tab = 'days';
        }
        $month = (string) ($_GET['month'] ?? date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }
        $off = (string) ($_GET['drawer'] ?? '') === 'off';
        $q = trim((string) ($_GET['q'] ?? ''));
        $format = (string) ($_GET['format'] ?? '');
        if (!in_array($format, ['csv', 'pdf'], true)) {
            $format = '';
        }

        $sql = 'SELECT * FROM z_reports WHERE day LIKE :month';
        $params = ['month' => $month . '%'];
        if ($off) {
            $sql .= ' AND variance != 0';
        }
        if ($q !== '') {
            $sql .= ' AND (CAST(z_number AS TEXT) LIKE :q OR day LIKE :q OR IFNULL(closed_by, \'\') LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        $sql .= ' ORDER BY day DESC, z_number DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $days = $stmt->fetchAll();
        $net = 0;
        $balanced = 0;
        $variance = 0;
        foreach ($days as $row) {
            $net += (int) $row['net'];
            $variance += (int) $row['variance'];
            if ((int) $row['variance'] === 0) {
                $balanced++;
            }
        }
        $months = db()->query("SELECT DISTINCT substr(day, 1, 7) AS month FROM z_reports ORDER BY month DESC")->fetchAll();
        $open = PosService::openSession();
        $preview = null;
        if ($open) {
            $preview = [
                'session' => $open,
                'summary' => PosService::sessionSummary((int) $open['id']),
                'expected' => CashService::expectedCash($open),
                'cash' => PosService::cashSales((int) $open['id']),
            ];
        }

        layout('admin', 'admin/archive/index', [
            'title' => 'Archive',
            'hide_page_title' => true,
            'tab' => $tab,
            'month' => $month,
            'off' => $off,
            'q' => $q,
            'format' => $format,
            'days' => $days,
            'months' => $months,
            'kpis' => [
                'days' => count($days),
                'net' => $net,
                'balanced' => count($days) ? (int) round(($balanced / count($days)) * 100) : 0,
                'variance' => $variance,
            ],
            'preview' => $preview,
            'exports' => ExportService::all($format),
        ]);
    }

    public function zreport(string $id): void
    {
        Auth::requirePermission('reports.view');
        $stmt = db()->prepare('SELECT * FROM z_reports WHERE id = :id');
        $stmt->execute(['id' => (int) $id]);
        $report = $stmt->fetch();
        if (!$report) {
            redirect('admin/archive');
        }
        layout('admin', 'admin/archive/zreport', [
            'title' => 'Z-report ' . $report['z_number'],
            'hide_page_title' => true,
            'report' => $report,
        ]);
    }

    public function createExport(): void
    {
        Auth::requirePermission('reports.view');
        Csrf::verify();
        try {
            ExportService::create(
                (string) ($_POST['type'] ?? 'receipts'),
                (string) ($_POST['format'] ?? 'csv'),
                (string) ($_POST['range'] ?? '7d')
            );
            flash('success', 'Export ready.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/archive?tab=exports');
    }

    public function downloadExport(string $id): void
    {
        Auth::requirePermission('reports.view');
        ExportService::download((int) $id);
    }

    public function deleteExport(string $id): void
    {
        Auth::requirePermission('reports.view');
        Csrf::verify();
        ExportService::delete((int) $id);
        flash('success', 'Export deleted.');
        redirect('admin/archive?tab=exports');
    }
}
