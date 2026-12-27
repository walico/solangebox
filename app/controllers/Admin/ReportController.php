<?php

declare(strict_types=1);

final class AdminReportController
{
    public function index(): void
    {
        Auth::requirePermission('reports.view');
        $tab = (string) ($_GET['tab'] ?? 'sales');
        if (!in_array($tab, ['sales', 'products', 'hours'], true)) {
            $tab = 'sales';
        }
        $range = (string) ($_GET['range'] ?? '7d');
        if (!in_array($range, ['7d', '30d', '6w'], true)) {
            $range = '7d';
        }
        $insight = ReportService::insights($range);
        layout('admin', 'admin/reports/index', [
            'title' => 'Insights',
            'hide_page_title' => true,
            'tab' => $tab,
            'range' => $range,
            'insight' => $insight,
            'sort' => (string) ($_GET['sort'] ?? 'revenue'),
            'q' => trim((string) ($_GET['q'] ?? '')),
            'advanced' => feature('reports_advanced'),
            'unlock_plan' => Plan::lowestWithFeature('reports_advanced'),
        ]);
    }

    public function export(): void
    {
        Auth::requirePermission('reports.view');
        [$from, $to] = $this->range();
        $type = (string) ($_GET['type'] ?? 'revenue');
        $rows = ReportService::exportRows($type, $from, $to);
        ExportService::recordExisting('Insights · ' . $type, $type, 'csv', $from . ' – ' . $to, $rows);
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
        $range = (string) ($_GET['range'] ?? '');
        if (in_array($range, ['7d', '30d', '6w'], true)) {
            $insight = ReportService::insights($range);
            return [$insight['from'], $insight['to']];
        }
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
