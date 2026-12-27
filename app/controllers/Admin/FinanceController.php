<?php

declare(strict_types=1);

final class AdminFinanceController
{
    public function index(): void
    {
        Auth::requirePermission('finance.view');
        if (!Auth::requireFeature('finance')) {
            return;
        }
        [$from, $to] = $this->range();
        redirect('admin/payouts?tab=overview&from=' . urlencode($from) . '&to=' . urlencode($to));
    }

    public function saveExpense(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            $id = (int) ($_POST['id'] ?? 0);
            FinanceService::saveExpense($id > 0 ? $id : null, [
                'spent_on' => (string) ($_POST['spent_on'] ?? ''),
                'category_id' => (int) ($_POST['category_id'] ?? 0),
                'amount' => (int) ($_POST['amount'] ?? 0),
                'note' => (string) ($_POST['note'] ?? ''),
                'method' => (string) ($_POST['method'] ?? 'cash'),
            ]);
            flash('success', 'Expense saved.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect($this->expensesUrl());
    }

    public function deleteExpense(): void
    {
        $this->guard();
        Csrf::verify();
        FinanceService::deleteExpense((int) ($_POST['id'] ?? 0));
        flash('success', 'Expense deleted.');
        redirect($this->expensesUrl());
    }

    public function export(): void
    {
        $this->guard();
        [$from, $to] = $this->range();
        $rows = FinanceService::exportRows($from, $to);
        ExportService::recordExisting('Expenses · ' . $from . ' to ' . $to, 'expenses', 'csv', $from . ' – ' . $to, $rows);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="expenses.csv"');
        $out = fopen('php://output', 'w');
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }

    private function guard(): void
    {
        Auth::requirePermission('finance.view');
        if (!Auth::requireFeature('finance')) {
            exit;
        }
    }

    private function expensesUrl(): string
    {
        $from = (string) ($_POST['from'] ?? $_GET['from'] ?? '');
        $to = (string) ($_POST['to'] ?? $_GET['to'] ?? '');
        $qs = ['tab' => 'movements'];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $qs['from'] = $from;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $qs['to'] = $to;
        }
        return 'admin/payouts?' . http_build_query($qs);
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
