<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run this script from the command line.\n");
    exit(1);
}

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

$sessionDir = dirname(__DIR__) . '/storage/sessions';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0775, true);
}
session_save_path($sessionDir);

require dirname(__DIR__) . '/app/bootstrap.php';

$failed = 0;
$passed = 0;
$assert = static function (bool $ok, string $label) use (&$failed, &$passed): void {
    if ($ok) {
        $passed++;
        echo "PASS  {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL  {$label}\n";
};

$slug = 'pay-' . bin2hex(random_bytes(3));
$otherSlug = 'payb-' . bin2hex(random_bytes(3));
$username = 'pay' . bin2hex(random_bytes(3));
$password = 'PayrollTest-' . bin2hex(random_bytes(4));
$shopId = 0;
$otherId = 0;

try {
    $created = TenantService::create([
        'shop_name' => 'Payroll Shop',
        'slug' => $slug,
        'username' => $username,
        'password' => $password,
        'password_confirm' => $password,
        'admin_name' => 'Payroll Owner',
        'phone' => '0999000333',
        'email' => $username . '@example.test',
        'plan' => 'starter',
        'currency' => 'MWK',
    ]);
    $shopId = (int) $created['shop']['id'];
    $shop = BillingService::shopRow($shopId);
    $GLOBALS['shop'] = $shop + ['db_file' => $shop['db_file']];
    $pdo = db();
    $assert((int) $pdo->query('PRAGMA user_version')->fetchColumn() >= 8, 'new shop database includes payroll migration');
    $assert(!sqlite_has_table($pdo, 'payroll_employees'), 'employees use the shared staff table');
    $assert((bool) $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'payroll_runs'")->fetchColumn(), 'payroll tables exist');

    $ownerId = (int) $pdo->query('SELECT id FROM admin_users WHERE username = ' . $pdo->quote($username))->fetchColumn();
    $staffId = AdminUser::create([
        'username' => $username . '-staff',
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'full_name' => 'Payroll Staff',
        'email' => $username . '-staff@example.test',
        'role' => 'staff',
        'permissions_json' => Permissions::encode(['dashboard.view']),
        'is_active' => 1,
        'created_by' => $ownerId,
    ]);

    $employeeId = PayrollService::saveEmployee(null, [
        'full_name' => 'Amina Banda',
        'job_title' => 'Cashier',
        'start_date' => '2026-01-15',
        'salary' => 100000,
        'pay_method' => 'mobile',
        'email' => 'amina@example.test',
    ]);
    $assert($employeeId > 0, 'employee can be added without a login');

    $imported = PayrollService::importStaff($staffId, [
        'salary' => 80000,
        'start_date' => '2026-02-01',
        'job_title' => 'Assistant',
    ]);
    $assert($imported === $staffId, 'staff account and payroll employee are the same record');

    $lateId = PayrollService::saveEmployee(null, [
        'full_name' => 'Late Starter',
        'start_date' => '2026-04-02',
        'salary' => 50000,
        'pay_method' => 'cash',
    ]);

    PayrollService::saveComponent(null, [
        'name' => 'Transport',
        'kind' => 'allowance',
        'calc' => 'fixed',
        'amount' => 10000,
    ]);
    PayrollService::saveComponent(null, [
        'name' => 'Pension',
        'kind' => 'deduction',
        'calc' => 'percent',
        'amount' => 5,
    ]);
    PayrollService::saveComponent(null, [
        'name' => 'Advance',
        'kind' => 'deduction',
        'calc' => 'fixed',
        'amount' => 2000,
        'employee_id' => $employeeId,
    ]);

    $assert(PayrollService::componentValue(['calc' => 'percent', 'amount' => 5], 100000) === 5000, 'percentage deduction uses basic salary');
    $totals = PayrollService::totals(100000, [['value' => 10000]], [['value' => 5000], ['value' => 2000]], 3000, 1000);
    $assert($totals === ['gross' => 113000, 'deductions' => 8000, 'net' => 105000], 'gross and net pay follow the payroll formula');

    $rejected = false;
    try {
        PayrollService::saveEmployee(null, ['full_name' => 'Bad', 'start_date' => '2026-01-01', 'salary' => -1]);
    } catch (InvalidArgumentException $e) {
        $rejected = true;
    }
    $assert($rejected, 'negative salary is rejected');

    $runId = PayrollService::createRun('2026-03', $ownerId);
    $items = PayrollService::items($runId);
    $assert(count($items) === 2, 'March payroll includes employees who started by that month');
    $amina = null;
    foreach ($items as $item) {
        if ((int) $item['employee_id'] === $employeeId) {
            $amina = $item;
        }
        $assert((int) $item['employee_id'] !== $lateId, 'employee starting after the month is left out');
    }
    $assert($amina !== null && (int) $amina['gross'] === 110000 && (int) $amina['deduction_total'] === 7000 && (int) $amina['net'] === 103000, 'draft calculates allowances and deductions');

    $duplicate = false;
    try {
        PayrollService::createRun('2026-03', $ownerId);
    } catch (InvalidArgumentException $e) {
        $duplicate = true;
    }
    $assert($duplicate, 'duplicate payroll month is rejected');

    PayrollService::updateItem($runId, (int) $amina['id'], [
        'salary' => 100000,
        'bonus' => 5000,
        'extra_deduction' => 1000,
    ]);
    $amina = PayrollService::item($runId, (int) $amina['id']);
    $assert((int) $amina['net'] === 107000, 'one-time bonus and deduction update net pay');

    PayrollService::updateItem($runId, (int) $amina['id'], [
        'salary' => 1000,
        'bonus' => 0,
        'extra_deduction' => 20000,
    ]);
    $blocked = false;
    try {
        PayrollService::finalize($runId);
    } catch (InvalidArgumentException $e) {
        $blocked = str_contains($e->getMessage(), 'negative');
    }
    $assert($blocked, 'finalize is blocked when net pay is negative');

    PayrollService::updateItem($runId, (int) $amina['id'], [
        'salary' => 100000,
        'bonus' => 5000,
        'extra_deduction' => 1000,
    ]);
    PayrollService::finalize($runId);
    $run = PayrollService::run($runId);
    $assert(($run['status'] ?? '') === 'finalized', 'payroll can be finalized');

    $locked = false;
    try {
        PayrollService::updateItem($runId, (int) $amina['id'], ['salary' => 1, 'bonus' => 0, 'extra_deduction' => 0]);
    } catch (InvalidArgumentException $e) {
        $locked = true;
    }
    $assert($locked, 'finalized payroll cannot be edited');

    $savedNet = (int) PayrollService::item($runId, (int) $amina['id'])['net'];
    PayrollService::saveEmployee($employeeId, [
        'full_name' => 'Amina Banda',
        'job_title' => 'Supervisor',
        'start_date' => '2026-01-15',
        'salary' => 150000,
        'pay_method' => 'bank',
    ]);
    $assert((int) PayrollService::item($runId, (int) $amina['id'])['net'] === $savedNet, 'finalized payslip keeps saved amounts');

    PayrollService::recordPayment($runId, (int) $amina['id'], [
        'paid_on' => '2026-03-31',
        'pay_method' => 'mobile',
        'pay_reference' => 'MM-1',
    ]);
    $assert(!empty(PayrollService::item($runId, (int) $amina['id'])['paid_at']), 'individual payment is recorded');
    PayrollService::recordPayment($runId, null, [
        'paid_on' => '2026-03-31',
        'pay_method' => 'cash',
    ]);
    $assert((PayrollService::run($runId)['status'] ?? '') === 'paid', 'run is marked paid when every employee is paid');

    $rows = PayrollService::exportRows($runId);
    $assert(count($rows) === 3 && $rows[0][0] === 'Employee', 'payroll CSV includes a header and each employee');

    PayrollService::setEmployeeActive($lateId, false);
    $assert((int) PayrollService::employee($lateId)['is_active'] === 0, 'employee can be deactivated');

    $other = TenantService::create([
        'shop_name' => 'Other Payroll Shop',
        'slug' => $otherSlug,
        'username' => $username . 'b',
        'password' => $password,
        'password_confirm' => $password,
        'admin_name' => 'Other Owner',
        'phone' => '0999000444',
        'email' => $username . 'b@example.test',
        'plan' => 'starter',
        'currency' => 'MWK',
    ]);
    $otherId = (int) $other['shop']['id'];
    $otherShop = BillingService::shopRow($otherId);
    $otherPdo = Shop::openDatabaseFile((string) $otherShop['db_file']);
    $assert($otherPdo !== null && (int) $otherPdo->query('SELECT COUNT(*) FROM admin_users WHERE login_enabled = 0')->fetchColumn() === 0, 'another shop does not see this payroll');
    $assert((int) $pdo->query('SELECT COUNT(*) FROM admin_users WHERE login_enabled = 0')->fetchColumn() === 2, 'payroll stays in the original shop database');
} catch (Throwable $e) {
    $failed++;
    echo 'FAIL  payroll run: ' . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
}

foreach ([$shopId => $slug, $otherId => $otherSlug] as $id => $shopSlug) {
    if ($id > 0) {
        try {
            ShopAdminService::delete($id, $shopSlug);
            echo "CLEAN removed {$shopSlug}\n";
        } catch (Throwable $e) {
            echo 'WARN  could not delete ' . $shopSlug . ': ' . $e->getMessage() . "\n";
        }
    }
}

echo "{$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
