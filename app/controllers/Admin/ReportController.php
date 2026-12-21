<?php

declare(strict_types=1);

final class AdminReportController
{
    public function index(): void
    {
        Auth::requirePermission('reports.view');
        [$from, $to] = $this->range();
        layout('admin', 'admin/reports/index', [
            'title' => 'Reports',
            'report' => ReportService::reports($from, $to),
        ]);
    }

    public function export(): void
    {
        Auth::requirePermission('reports.view');
        [$from, $to] = $this->range();
        $type = (string) ($_GET['type'] ?? 'revenue');
        $rows = ReportService::exportRows($type, $from, $to);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="report-' . $type . '.csv"');
        $out = fopen('php://output', 'w');
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }

    /** @return array{0:string,1:string} */
    private function range(): array
    {
        $from = (string) ($_GET['from'] ?? date('Y-m-d', strtotime('-29 days')));
        $to = (string) ($_GET['to'] ?? date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = date('Y-m-d', strtotime('-29 days'));
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = date('Y-m-d');
        }
        return [$from, $to];
    }
}
