<?php

declare(strict_types=1);

final class AdminPayrollController
{
    public function index(): void
    {
        Auth::requireLogin();
        if ((Auth::user()['role'] ?? '') !== 'owner' && Auth::can('users.manage')) {
            Permissions::groupLegacyEmployees();
            $employees = array_map(static function (array $employee): array {
                unset($employee['salary'], $employee['pay_method']);
                return $employee;
            }, PayrollService::employees());
            layout('admin', 'admin/payroll/index', [
                'title' => 'Staff',
                'hide_page_title' => true,
                'tab' => 'employees',
                'employees' => $employees,
            ]);
            return;
        }
        $this->guard();
        Permissions::groupLegacyEmployees();
        $tab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'employees';
        if (!in_array($tab, ['runs', 'employees', 'components'], true)) {
            $tab = 'employees';
        }
        $editEmployee = null;
        $editId = (int) ($_GET['employee'] ?? 0);
        if ($tab === 'employees' && $editId > 0) {
            $editEmployee = PayrollService::employee($editId);
            if ($editEmployee) {
                redirect('admin/users/' . $editId . '?from=payroll');
            }
        }
        $editComponent = null;
        $componentId = (int) ($_GET['component'] ?? 0);
        if ($tab === 'components' && $componentId > 0) {
            foreach (PayrollService::components() as $component) {
                if ((int) $component['id'] === $componentId) {
                    $editComponent = $component;
                    break;
                }
            }
        }
        $runs = PayrollService::runs();
        $latest = $runs[0] ?? null;
        layout('admin', 'admin/payroll/index', [
            'title' => 'Staff',
            'hide_page_title' => true,
            'tab' => $tab,
            'runs' => $runs,
            'latest' => $latest,
            'employees' => PayrollService::employees(),
            'components' => PayrollService::components(),
            'staff' => PayrollService::importableStaff(),
            'edit_employee' => $editEmployee,
            'edit_component' => $editComponent,
        ]);
    }

    public function show(string $id): void
    {
        $this->guard();
        $run = PayrollService::run((int) $id);
        if (!$run) {
            flash('error', 'Payroll run not found.');
            redirect('admin/payroll?tab=runs');
        }
        $items = PayrollService::items((int) $run['id']);
        $unpaid = 0;
        $unpaidNet = 0;
        foreach ($items as $item) {
            if (empty($item['paid_at'])) {
                $unpaid++;
                $unpaidNet += (int) $item['net'];
            }
        }
        layout('admin', 'admin/payroll/run', [
            'title' => 'Payroll · ' . PayrollService::periodLabel((string) $run['period']),
            'hide_page_title' => true,
            'run' => $run,
            'items' => $items,
            'unpaid' => $unpaid,
            'unpaid_net' => $unpaidNet,
        ]);
    }

    public function payslip(string $id, string $item): void
    {
        $this->guard();
        $run = PayrollService::run((int) $id);
        $entry = $run ? PayrollService::item((int) $run['id'], (int) $item) : null;
        if (!$run || !$entry) {
            flash('error', 'Payslip not found.');
            redirect('admin/payroll?tab=runs');
        }
        layout('admin', 'admin/payroll/payslip', [
            'title' => 'Payslip · ' . $entry['employee_name'],
            'hide_page_title' => true,
            'run' => $run,
            'item' => $entry,
        ]);
    }

    public function export(string $id): void
    {
        $this->guard();
        $run = PayrollService::run((int) $id);
        if (!$run) {
            flash('error', 'Payroll run not found.');
            redirect('admin/payroll?tab=runs');
        }
        $rows = PayrollService::exportRows((int) $run['id']);
        $label = PayrollService::periodLabel((string) $run['period']);
        ShopActivity::log('settings', 'Exported payroll for ' . $label, ['type' => 'payroll_run', 'id' => (int) $run['id']]);
        header('Content-Type: text/csv; charset=utf-8');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: attachment; filename="payroll-' . $run['period'] . '.csv"');
        $out = fopen('php://output', 'w');
        foreach ($rows as $row) {
            foreach ($row as $key => $value) {
                if (is_string($value) && preg_match('/^[\s]*[=+\-@]/', $value)) {
                    $row[$key] = "'" . $value;
                }
            }
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }

    public function saveEmployee(): void
    {
        $this->guard();
        Csrf::verify();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            PayrollService::saveEmployee($id > 0 ? $id : null, $_POST);
            flash('success', $id > 0 ? 'Employee updated.' : 'Employee added.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payroll?tab=employees');
    }

    public function importStaff(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            PayrollService::importStaff((int) ($_POST['admin_user_id'] ?? 0), $_POST);
            flash('success', 'Staff account added to payroll.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payroll?tab=employees');
    }

    public function employeeStatus(string $id): void
    {
        $this->guard();
        Csrf::verify();
        try {
            PayrollService::setEmployeeActive((int) $id, (string) ($_POST['active'] ?? '') === '1');
            flash('success', (string) ($_POST['active'] ?? '') === '1' ? 'Employee reactivated.' : 'Employee deactivated.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payroll?tab=employees');
    }

    public function saveComponent(): void
    {
        $this->guard();
        Csrf::verify();
        $id = (int) ($_POST['id'] ?? 0);
        try {
            PayrollService::saveComponent($id > 0 ? $id : null, $_POST);
            flash('success', $id > 0 ? 'Allowance or deduction updated.' : 'Allowance or deduction saved.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payroll?tab=components');
    }

    public function componentStatus(string $id): void
    {
        $this->guard();
        Csrf::verify();
        try {
            PayrollService::setComponentActive((int) $id, (string) ($_POST['active'] ?? '') === '1');
            flash('success', (string) ($_POST['active'] ?? '') === '1' ? 'Rule enabled.' : 'Rule disabled.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payroll?tab=components');
    }

    public function createRun(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            $runId = PayrollService::createRun((string) ($_POST['period'] ?? ''), Auth::id());
            flash('success', 'Payroll draft created.');
            redirect('admin/payroll/runs/' . $runId);
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('admin/payroll?tab=runs');
        }
    }

    public function updateItem(string $id, string $item): void
    {
        $this->guard();
        Csrf::verify();
        try {
            PayrollService::updateItem((int) $id, (int) $item, $_POST);
            flash('success', 'Payroll entry updated.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payroll/runs/' . (int) $id);
    }

    public function removeItem(string $id, string $item): void
    {
        $this->guard();
        Csrf::verify();
        try {
            PayrollService::removeItem((int) $id, (int) $item);
            flash('success', 'Employee removed from this payroll.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payroll/runs/' . (int) $id);
    }

    public function sync(string $id): void
    {
        $this->guard();
        Csrf::verify();
        try {
            $added = PayrollService::syncRun((int) $id);
            flash('success', $added > 0 ? 'Added ' . $added . ' employee' . ($added === 1 ? '' : 's') . ' to this payroll.' : 'No new employees to add.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payroll/runs/' . (int) $id);
    }

    public function finalize(string $id): void
    {
        $this->guard();
        Csrf::verify();
        try {
            PayrollService::finalize((int) $id);
            flash('success', 'Payroll finalized. Record payments when salaries are paid.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payroll/runs/' . (int) $id);
    }

    public function pay(string $id): void
    {
        $this->guard();
        Csrf::verify();
        $itemId = (int) ($_POST['item_id'] ?? 0);
        try {
            $count = PayrollService::recordPayment((int) $id, $itemId > 0 ? $itemId : null, $_POST);
            flash('success', $count === 1 ? 'Payment recorded.' : 'Recorded payment for ' . $count . ' employees.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/payroll/runs/' . (int) $id);
    }

    private function guard(): void
    {
        Auth::requireLogin();
        if ((Auth::user()['role'] ?? '') !== 'owner') {
            flash('error', 'Only the shop owner can open payroll.');
            redirect('admin');
        }
    }
}
