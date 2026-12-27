<?php

declare(strict_types=1);

final class PayrollService
{
    public const METHODS = ['cash', 'mobile', 'bank', 'card'];

    /** @return list<array<string, mixed>> */
    public static function employees(bool $activeOnly = false): array
    {
        $sql = 'SELECT ' . self::EMPLOYEE_COLUMNS . ' FROM admin_users e';
        if ($activeOnly) {
            $sql .= ' WHERE e.is_active = 1';
        }
        $sql .= " ORDER BY e.is_active DESC, COALESCE(NULLIF(e.full_name, ''), e.username) COLLATE NOCASE";
        return db()->query($sql)->fetchAll();
    }

    private const EMPLOYEE_COLUMNS = "e.id, COALESCE(NULLIF(e.full_name, ''), e.username) AS full_name,
        e.username, e.email, e.phone, e.job_title,
        COALESCE(NULLIF(e.start_date, ''), date(e.created_at), date('now')) AS start_date,
        e.salary, e.pay_method, e.is_active, e.role, e.login_enabled, e.created_at,
        CASE WHEN e.login_enabled = 1 THEN e.username ELSE NULL END AS linked_username";

    public static function employee(int $id): ?array
    {
        $stmt = db()->prepare('SELECT ' . self::EMPLOYEE_COLUMNS . ' FROM admin_users e WHERE e.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return list<array<string, mixed>> */
    public static function importableStaff(): array
    {
        return [];
    }

    /** Validate employment fields submitted with the shared staff form. */
    public static function employmentData(array $data, ?array $existing = null, bool $canEditPay = true): array
    {
        $value = static function (string $key, mixed $fallback) use ($data): mixed {
            return array_key_exists($key, $data) ? $data[$key] : $fallback;
        };
        $text = static function (mixed $input): string {
            if ($input !== null && !is_scalar($input)) {
                throw new InvalidArgumentException('Check the employment details and try again.');
            }
            return trim((string) $input);
        };
        $start = $text($value('start_date', ($existing['start_date'] ?? '') ?: date('Y-m-d')));
        $result = [
            'phone' => $text($value('phone', $existing['phone'] ?? '')) ?: null,
            'job_title' => $text($value('job_title', $existing['job_title'] ?? '')) ?: null,
            'start_date' => self::date($start, 'Enter a valid start date.'),
        ];
        if ($canEditPay) {
            $salary = $value('salary', $existing['salary'] ?? 0);
            if ($salary === '' || $salary === null) {
                $salary = 0;
            }
            $result['salary'] = self::money($salary, 'Enter a monthly salary of zero or more.');
            $result['pay_method'] = self::method($text($value('pay_method', $existing['pay_method'] ?? 'cash')));
        }
        return $result;
    }

    public static function saveEmployment(int $id, array $employment): void
    {
        $previous = self::employee($id);
        if (!$previous) {
            throw new InvalidArgumentException('Employee not found.');
        }
        $sets = [];
        $params = ['id' => $id];
        foreach (['phone', 'job_title', 'start_date', 'salary', 'pay_method'] as $field) {
            if (array_key_exists($field, $employment)) {
                $sets[] = $field . ' = :' . $field;
                $params[$field] = $employment[$field];
            }
        }
        if ($sets) {
            db()->prepare('UPDATE admin_users SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($params);
        }
        $salary = (int) ($employment['salary'] ?? $previous['salary']);
        if ((int) $previous['salary'] !== $salary) {
            $drafts = db()->prepare(
                "SELECT i.* FROM payroll_items i JOIN payroll_runs r ON r.id = i.run_id
                 WHERE i.employee_id = :id AND r.status = 'draft'"
            );
            $drafts->execute(['id' => $id]);
            foreach ($drafts->fetchAll() as $draftItem) {
                if ((int) $draftItem['salary'] === (int) $previous['salary']) {
                    self::updateItem((int) $draftItem['run_id'], (int) $draftItem['id'], [
                        'salary' => $salary,
                        'bonus' => $draftItem['bonus'],
                        'extra_deduction' => $draftItem['extra_deduction'],
                    ]);
                }
            }
        }
        self::refreshDraftsForEmployee($id);
    }

    public static function saveEmployee(?int $id, array $data): int
    {
        $name = trim((string) ($data['full_name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('Enter the employee name.');
        }
        $salary = self::money($data['salary'] ?? 0, 'Enter a monthly salary of zero or more.');
        $start = self::date((string) ($data['start_date'] ?? ''), 'Enter a valid start date.');
        $method = self::method((string) ($data['pay_method'] ?? 'cash'));
        $employment = [
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'job_title' => trim((string) ($data['job_title'] ?? '')) ?: null,
            'start_date' => $start,
            'salary' => $salary,
            'pay_method' => $method,
        ];
        $email = trim((string) ($data['email'] ?? '')) ?: null;
        if ($id) {
            if (!self::employee($id)) {
                throw new InvalidArgumentException('Employee not found.');
            }
        } else {
            $id = AdminUser::create([
                'username' => AdminUser::internalUsername(),
                'password_hash' => '!' . bin2hex(random_bytes(32)),
                'full_name' => $name,
                'email' => $email,
                'role' => 'custom',
                'permissions_json' => '[]',
                'is_active' => 1,
                'created_by' => Auth::id(),
            ]);
            db()->prepare('UPDATE admin_users SET login_enabled = 0 WHERE id = ?')->execute([$id]);
            self::saveEmployment($id, $employment);
            ShopActivity::log('staff', 'Added payroll employee ' . $name, ['type' => 'user', 'id' => $id]);
            return $id;
        }
        db()->prepare('UPDATE admin_users SET full_name = :name, email = :email WHERE id = :id')
            ->execute(['name' => $name, 'email' => $email, 'id' => $id]);
        self::saveEmployment($id, $employment);
        ShopActivity::log('staff', 'Updated payroll employee ' . $name, ['type' => 'user', 'id' => $id]);
        return $id;
    }

    public static function importStaff(int $userId, array $data): int
    {
        $user = self::employee($userId);
        if (!$user || (int) ($user['is_active'] ?? 1) !== 1) {
            throw new InvalidArgumentException('Choose an active staff account.');
        }
        $data['full_name'] = trim((string) ($data['full_name'] ?? '')) ?: (string) $user['full_name'];
        $data['email'] = trim((string) ($data['email'] ?? '')) ?: (string) ($user['email'] ?? '');
        $data += ['phone' => $user['phone'], 'job_title' => $user['job_title'], 'pay_method' => $user['pay_method']];
        return self::saveEmployee($userId, $data);
    }

    public static function setEmployeeActive(int $id, bool $active): void
    {
        $employee = self::employee($id);
        if (!$employee) {
            throw new InvalidArgumentException('Employee not found.');
        }
        if (!$active && (($employee['role'] ?? '') === 'owner' || $id === (int) Auth::id())) {
            throw new InvalidArgumentException('This account cannot be deactivated.');
        }
        if ($active && (int) $employee['is_active'] !== 1 && (int) $employee['login_enabled'] === 1 && !Shop::seatsAvailable()) {
            throw new InvalidArgumentException('This package has no seats left. Upgrade the package or deactivate a user.');
        }
        db()->prepare('UPDATE admin_users SET is_active = :active WHERE id = :id')
            ->execute(['active' => $active ? 1 : 0, 'id' => $id]);
        ShopActivity::log(
            'staff',
            ($active ? 'Reactivated' : 'Deactivated') . ' payroll employee ' . $employee['full_name'],
            ['type' => 'user', 'id' => $id]
        );
    }

    /** @return list<array<string, mixed>> */
    public static function components(): array
    {
        return db()->query(
            "SELECT c.*, CASE WHEN e.id IS NOT NULL THEN COALESCE(NULLIF(e.full_name, ''), e.username) END AS employee_name
             FROM payroll_components c
             LEFT JOIN admin_users e ON e.id = c.employee_id
             ORDER BY c.is_active DESC, c.kind, c.name COLLATE NOCASE"
        )->fetchAll();
    }

    public static function saveComponent(?int $id, array $data): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('Enter a name for the allowance or deduction.');
        }
        $kind = (string) ($data['kind'] ?? '');
        if (!in_array($kind, ['allowance', 'deduction'], true)) {
            throw new InvalidArgumentException('Choose allowance or deduction.');
        }
        $calc = (string) ($data['calc'] ?? '');
        if (!in_array($calc, ['fixed', 'percent'], true)) {
            throw new InvalidArgumentException('Choose a fixed amount or a percentage.');
        }
        $amount = self::money($data['amount'] ?? 0, 'Enter an amount of zero or more.');
        if ($calc === 'percent' && ($amount < 1 || $amount > 100)) {
            throw new InvalidArgumentException('Enter a percentage from 1 to 100.');
        }
        $employeeId = (int) ($data['employee_id'] ?? 0);
        if ($employeeId > 0 && !self::employee($employeeId)) {
            throw new InvalidArgumentException('Choose an employee from this shop.');
        }
        $payload = [
            'name' => $name,
            'kind' => $kind,
            'calc' => $calc,
            'amount' => $amount,
            'employee_id' => $employeeId > 0 ? $employeeId : null,
        ];
        if ($id) {
            $existing = self::component($id);
            if (!$existing) {
                throw new InvalidArgumentException('Allowance or deduction not found.');
            }
            $payload['id'] = $id;
            db()->prepare(
                'UPDATE payroll_components SET name = :name, kind = :kind, calc = :calc, amount = :amount, employee_id = :employee_id WHERE id = :id'
            )->execute($payload);
            self::refreshOpenDrafts();
            ShopActivity::log('settings', 'Updated payroll rule ' . $name, ['type' => 'payroll_component', 'id' => $id]);
            return $id;
        }
        db()->prepare(
            'INSERT INTO payroll_components (name, kind, calc, amount, employee_id)
             VALUES (:name, :kind, :calc, :amount, :employee_id)'
        )->execute($payload);
        $newId = (int) db()->lastInsertId();
        self::refreshOpenDrafts();
        ShopActivity::log('settings', 'Added payroll rule ' . $name, ['type' => 'payroll_component', 'id' => $newId]);
        return $newId;
    }

    public static function setComponentActive(int $id, bool $active): void
    {
        $component = self::component($id);
        if (!$component) {
            throw new InvalidArgumentException('Allowance or deduction not found.');
        }
        db()->prepare('UPDATE payroll_components SET is_active = :active WHERE id = :id')
            ->execute(['active' => $active ? 1 : 0, 'id' => $id]);
        self::refreshOpenDrafts();
        ShopActivity::log(
            'settings',
            ($active ? 'Enabled' : 'Disabled') . ' payroll rule ' . $component['name'],
            ['type' => 'payroll_component', 'id' => $id]
        );
    }

    /** @return list<array<string, mixed>> */
    public static function runs(): array
    {
        return db()->query(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM payroll_items i WHERE i.run_id = r.id) AS employee_count,
                    (SELECT COUNT(*) FROM payroll_items i WHERE i.run_id = r.id AND i.paid_at IS NULL) AS unpaid_count,
                    (SELECT COALESCE(SUM(i.net), 0) FROM payroll_items i WHERE i.run_id = r.id AND i.paid_at IS NULL) AS unpaid_net
             FROM payroll_runs r
             ORDER BY r.period DESC'
        )->fetchAll();
    }

    public static function run(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM payroll_runs WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return list<array<string, mixed>> */
    public static function items(int $runId): array
    {
        $stmt = db()->prepare('SELECT * FROM payroll_items WHERE run_id = :id ORDER BY employee_name COLLATE NOCASE');
        $stmt->execute(['id' => $runId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['allowances'] = self::decodeLines($row['allowances_json'] ?? '[]');
            $row['deductions'] = self::decodeLines($row['deductions_json'] ?? '[]');
        }
        unset($row);
        return $rows;
    }

    public static function item(int $runId, int $itemId): ?array
    {
        $stmt = db()->prepare('SELECT * FROM payroll_items WHERE id = :id AND run_id = :run');
        $stmt->execute(['id' => $itemId, 'run' => $runId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['allowances'] = self::decodeLines($row['allowances_json'] ?? '[]');
        $row['deductions'] = self::decodeLines($row['deductions_json'] ?? '[]');
        return $row;
    }

    public static function createRun(string $period, ?int $userId = null): int
    {
        $period = self::period($period);
        $exists = db()->prepare('SELECT id FROM payroll_runs WHERE period = :period');
        $exists->execute(['period' => $period]);
        if ($exists->fetchColumn()) {
            throw new InvalidArgumentException('A payroll run already exists for ' . self::periodLabel($period) . '.');
        }
        $employees = self::eligibleEmployees($period);
        if (!$employees) {
            throw new InvalidArgumentException('No active employees started on or before ' . self::periodLabel($period) . '.');
        }
        db()->beginTransaction();
        try {
            db()->prepare('INSERT INTO payroll_runs (period, created_by) VALUES (:period, :user)')
                ->execute(['period' => $period, 'user' => $userId]);
            $runId = (int) db()->lastInsertId();
            foreach ($employees as $employee) {
                self::insertItem($runId, $employee);
            }
            self::refreshRunTotals($runId);
            db()->commit();
        } catch (Throwable $e) {
            db()->rollBack();
            throw $e;
        }
        ShopActivity::log('settings', 'Created payroll for ' . self::periodLabel($period), ['type' => 'payroll_run', 'id' => $runId]);
        return $runId;
    }

    public static function updateItem(int $runId, int $itemId, array $data): void
    {
        $run = self::requireDraft($runId);
        $item = self::item($runId, $itemId);
        if (!$item) {
            throw new InvalidArgumentException('Payroll entry not found.');
        }
        $salary = self::money($data['salary'] ?? $item['salary'], 'Enter a salary of zero or more.');
        $bonus = self::money($data['bonus'] ?? 0, 'Enter a bonus of zero or more.');
        $extra = self::money($data['extra_deduction'] ?? 0, 'Enter a deduction of zero or more.');
        $employee = $item['employee_id'] ? self::employee((int) $item['employee_id']) : null;
        $lines = $employee
            ? self::linesFor($employee, $salary)
            : ['allowances' => $item['allowances'], 'deductions' => $item['deductions']];
        $totals = self::totals($salary, $lines['allowances'], $lines['deductions'], $bonus, $extra);
        db()->prepare(
            'UPDATE payroll_items SET
                salary = :salary, bonus = :bonus, extra_deduction = :extra,
                allowances_json = :allowances, deductions_json = :deductions,
                gross = :gross, deduction_total = :deduction_total, net = :net
             WHERE id = :id AND run_id = :run'
        )->execute([
            'salary' => $salary,
            'bonus' => $bonus,
            'extra' => $extra,
            'allowances' => json_encode($lines['allowances'], JSON_UNESCAPED_UNICODE) ?: '[]',
            'deductions' => json_encode($lines['deductions'], JSON_UNESCAPED_UNICODE) ?: '[]',
            'gross' => $totals['gross'],
            'deduction_total' => $totals['deductions'],
            'net' => $totals['net'],
            'id' => $itemId,
            'run' => $runId,
        ]);
        self::refreshRunTotals($runId);
        ShopActivity::log('settings', 'Updated a payroll entry for ' . self::periodLabel((string) $run['period']), ['type' => 'payroll_run', 'id' => $runId]);
    }

    public static function removeItem(int $runId, int $itemId): void
    {
        $run = self::requireDraft($runId);
        $item = self::item($runId, $itemId);
        if (!$item) {
            throw new InvalidArgumentException('Payroll entry not found.');
        }
        db()->prepare('DELETE FROM payroll_items WHERE id = :id AND run_id = :run')->execute(['id' => $itemId, 'run' => $runId]);
        self::refreshRunTotals($runId);
        ShopActivity::log('settings', 'Removed an employee from payroll for ' . self::periodLabel((string) $run['period']), ['type' => 'payroll_run', 'id' => $runId]);
    }

    public static function syncRun(int $runId): int
    {
        $run = self::requireDraft($runId);
        $present = [];
        foreach (self::items($runId) as $item) {
            if (!empty($item['employee_id'])) {
                $present[(int) $item['employee_id']] = true;
            }
        }
        $added = 0;
        foreach (self::eligibleEmployees((string) $run['period']) as $employee) {
            if (isset($present[(int) $employee['id']])) {
                continue;
            }
            self::insertItem($runId, $employee);
            $added++;
        }
        if ($added > 0) {
            self::refreshRunTotals($runId);
            ShopActivity::log('settings', 'Added employees to payroll for ' . self::periodLabel((string) $run['period']), ['type' => 'payroll_run', 'id' => $runId]);
        }
        return $added;
    }

    public static function finalize(int $runId): void
    {
        $run = self::requireDraft($runId);
        $items = self::items($runId);
        if (!$items) {
            throw new InvalidArgumentException('Add at least one employee before finalizing payroll.');
        }
        foreach ($items as $item) {
            if ((int) $item['net'] < 0) {
                throw new InvalidArgumentException('Net pay cannot be negative for ' . $item['employee_name'] . '.');
            }
        }
        db()->prepare("UPDATE payroll_runs SET status = 'finalized', finalized_at = datetime('now') WHERE id = :id")
            ->execute(['id' => $runId]);
        ShopActivity::log('settings', 'Finalized payroll for ' . self::periodLabel((string) $run['period']), ['type' => 'payroll_run', 'id' => $runId]);
    }

    public static function recordPayment(int $runId, ?int $itemId, array $data): int
    {
        db()->exec('BEGIN IMMEDIATE');
        try {
            $count = self::writePayment($runId, $itemId, $data);
            db()->exec('COMMIT');
        } catch (Throwable $e) {
            db()->exec('ROLLBACK');
            throw $e;
        }
        $run = self::run($runId);
        ShopActivity::log('cash', 'Recorded payroll payment for ' . self::periodLabel((string) $run['period']), ['type' => 'payroll_run', 'id' => $runId]);
        return $count;
    }

    private static function writePayment(int $runId, ?int $itemId, array $data): int
    {
        $run = self::run($runId);
        if (!$run) {
            throw new InvalidArgumentException('Payroll run not found.');
        }
        if (($run['status'] ?? '') === 'draft') {
            throw new InvalidArgumentException('Finalize payroll before recording payments.');
        }
        $paidOn = self::date((string) ($data['paid_on'] ?? date('Y-m-d')), 'Enter a valid payment date.');
        $preferred = $itemId === null && ($data['pay_method'] ?? '') === 'preferred';
        $method = $preferred ? 'cash' : self::method((string) ($data['pay_method'] ?? 'cash'));
        $reference = trim((string) ($data['pay_reference'] ?? '')) ?: null;
        $methodSql = $preferred
            ? "COALESCE((SELECT e.pay_method FROM admin_users e WHERE e.id = payroll_items.employee_id), 'cash')"
            : ':method';
        $sql = 'UPDATE payroll_items SET paid_at = :paid, pay_method = ' . $methodSql . ', pay_reference = :reference
                WHERE run_id = :run AND paid_at IS NULL';
        $params = [
            'paid' => $paidOn,
            'method' => $method,
            'reference' => $reference,
            'run' => $runId,
        ];
        if ($preferred) {
            unset($params['method']);
        }
        if ($itemId) {
            $item = self::item($runId, $itemId);
            if (!$item) {
                throw new InvalidArgumentException('Payroll entry not found.');
            }
            if (!empty($item['paid_at'])) {
                throw new InvalidArgumentException('This employee is already marked as paid.');
            }
            $sql .= ' AND id = :id';
            $params['id'] = $itemId;
        }
        $before = db()->prepare('SELECT COUNT(*) FROM payroll_items WHERE run_id = :run AND paid_at IS NULL' . ($itemId ? ' AND id = :id' : ''));
        $countParams = ['run' => $runId];
        if ($itemId) {
            $countParams['id'] = $itemId;
        }
        $before->execute($countParams);
        $count = (int) $before->fetchColumn();
        if ($count < 1) {
            throw new InvalidArgumentException('There are no unpaid employees on this payroll.');
        }
        db()->prepare($sql)->execute($params);
        $unpaid = (int) db()->query('SELECT COUNT(*) FROM payroll_items WHERE run_id = ' . (int) $runId . ' AND paid_at IS NULL')->fetchColumn();
        if ($unpaid === 0) {
            db()->prepare("UPDATE payroll_runs SET status = 'paid', paid_at = datetime('now') WHERE id = :id")->execute(['id' => $runId]);
        }
        return $count;
    }

    /** @return list<list<string|int>> */
    public static function exportRows(int $runId): array
    {
        $run = self::run($runId);
        if (!$run) {
            throw new InvalidArgumentException('Payroll run not found.');
        }
        $rows = [['Employee', 'Job title', 'Salary', 'Allowances', 'Bonus', 'Gross', 'Deductions', 'Net', 'Paid on', 'Method', 'Reference']];
        foreach (self::items($runId) as $item) {
            $rows[] = [
                $item['employee_name'],
                $item['job_title'] ?? '',
                (int) $item['salary'],
                self::sumLines($item['allowances']),
                (int) $item['bonus'],
                (int) $item['gross'],
                (int) $item['deduction_total'],
                (int) $item['net'],
                $item['paid_at'] ?? '',
                $item['pay_method'] ?? '',
                $item['pay_reference'] ?? '',
            ];
        }
        return $rows;
    }

    public static function periodLabel(string $period): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m', $period);
        return $date ? $date->format('F Y') : $period;
    }

    public static function methodLabel(string $method): string
    {
        return match ($method) {
            'mobile' => 'Mobile money',
            'bank' => 'Bank',
            'card' => 'Card',
            default => 'Cash',
        };
    }

    public static function componentValue(array $component, int $salary): int
    {
        $amount = max(0, (int) ($component['amount'] ?? 0));
        if (($component['calc'] ?? '') === 'percent') {
            return (int) round($salary * $amount / 100);
        }
        return $amount;
    }

    /** @param list<array<string, mixed>> $allowances @param list<array<string, mixed>> $deductions */
    public static function totals(int $salary, array $allowances, array $deductions, int $bonus, int $extra): array
    {
        $gross = $salary + self::sumLines($allowances) + $bonus;
        $deductionTotal = self::sumLines($deductions) + $extra;
        return [
            'gross' => $gross,
            'deductions' => $deductionTotal,
            'net' => $gross - $deductionTotal,
        ];
    }

    private static function component(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM payroll_components WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return list<array<string, mixed>> */
    private static function eligibleEmployees(string $period): array
    {
        $end = self::periodEnd($period);
        $stmt = db()->prepare(
            "SELECT " . self::EMPLOYEE_COLUMNS . " FROM admin_users e
             WHERE e.is_active = 1
               AND COALESCE(NULLIF(e.start_date, ''), date(e.created_at), date('now')) <= :end
             ORDER BY COALESCE(NULLIF(e.full_name, ''), e.username) COLLATE NOCASE"
        );
        $stmt->execute(['end' => $end]);
        return $stmt->fetchAll();
    }

    private static function insertItem(int $runId, array $employee): void
    {
        $salary = (int) $employee['salary'];
        $lines = self::linesFor($employee, $salary);
        $totals = self::totals($salary, $lines['allowances'], $lines['deductions'], 0, 0);
        db()->prepare(
            'INSERT INTO payroll_items
                (run_id, employee_id, employee_name, job_title, salary, allowances_json, deductions_json, gross, deduction_total, net)
             VALUES
                (:run_id, :employee_id, :employee_name, :job_title, :salary, :allowances, :deductions, :gross, :deduction_total, :net)'
        )->execute([
            'run_id' => $runId,
            'employee_id' => (int) $employee['id'],
            'employee_name' => $employee['full_name'],
            'job_title' => $employee['job_title'],
            'salary' => $salary,
            'allowances' => json_encode($lines['allowances'], JSON_UNESCAPED_UNICODE) ?: '[]',
            'deductions' => json_encode($lines['deductions'], JSON_UNESCAPED_UNICODE) ?: '[]',
            'gross' => $totals['gross'],
            'deduction_total' => $totals['deductions'],
            'net' => $totals['net'],
        ]);
    }

    /** @return array{allowances:list<array<string,mixed>>, deductions:list<array<string,mixed>>} */
    private static function linesFor(array $employee, int $salary): array
    {
        $stmt = db()->prepare(
            'SELECT * FROM payroll_components
             WHERE is_active = 1 AND (employee_id IS NULL OR employee_id = :id)
             ORDER BY kind, name COLLATE NOCASE'
        );
        $stmt->execute(['id' => (int) $employee['id']]);
        $allowances = [];
        $deductions = [];
        foreach ($stmt->fetchAll() as $component) {
            $line = [
                'name' => $component['name'],
                'calc' => $component['calc'],
                'amount' => (int) $component['amount'],
                'value' => self::componentValue($component, $salary),
            ];
            if ($component['kind'] === 'deduction') {
                $deductions[] = $line;
            } else {
                $allowances[] = $line;
            }
        }
        return ['allowances' => $allowances, 'deductions' => $deductions];
    }

    private static function refreshDraftsForEmployee(int $employeeId): void
    {
        $employee = self::employee($employeeId);
        if (!$employee) {
            return;
        }
        $stmt = db()->prepare(
            "SELECT i.id, i.run_id, i.salary, i.bonus, i.extra_deduction
             FROM payroll_items i
             JOIN payroll_runs r ON r.id = i.run_id
             WHERE i.employee_id = :id AND r.status = 'draft'"
        );
        $stmt->execute(['id' => $employeeId]);
        foreach ($stmt->fetchAll() as $item) {
            db()->prepare('UPDATE payroll_items SET employee_name = :name, job_title = :title WHERE id = :id')
                ->execute(['name' => $employee['full_name'], 'title' => $employee['job_title'], 'id' => $item['id']]);
            self::updateItem((int) $item['run_id'], (int) $item['id'], [
                'salary' => $item['salary'],
                'bonus' => $item['bonus'],
                'extra_deduction' => $item['extra_deduction'],
            ]);
        }
    }

    private static function refreshOpenDrafts(): void
    {
        foreach (db()->query("SELECT id FROM payroll_runs WHERE status = 'draft'")->fetchAll() as $run) {
            foreach (self::items((int) $run['id']) as $item) {
                self::updateItem((int) $run['id'], (int) $item['id'], [
                    'salary' => $item['salary'],
                    'bonus' => $item['bonus'],
                    'extra_deduction' => $item['extra_deduction'],
                ]);
            }
        }
    }

    private static function refreshRunTotals(int $runId): void
    {
        $stmt = db()->prepare(
            'SELECT COALESCE(SUM(gross), 0), COALESCE(SUM(deduction_total), 0), COALESCE(SUM(net), 0)
             FROM payroll_items WHERE run_id = :id'
        );
        $stmt->execute(['id' => $runId]);
        [$gross, $deductions, $net] = $stmt->fetch(PDO::FETCH_NUM) ?: [0, 0, 0];
        db()->prepare('UPDATE payroll_runs SET gross = :gross, deductions = :deductions, net = :net WHERE id = :id')
            ->execute(['gross' => (int) $gross, 'deductions' => (int) $deductions, 'net' => (int) $net, 'id' => $runId]);
    }

    private static function requireDraft(int $runId): array
    {
        $run = self::run($runId);
        if (!$run) {
            throw new InvalidArgumentException('Payroll run not found.');
        }
        if (($run['status'] ?? '') !== 'draft') {
            throw new InvalidArgumentException('This payroll is locked.');
        }
        return $run;
    }

    private static function money(mixed $value, string $message): int
    {
        if (is_string($value)) {
            $value = str_replace([',', ' '], '', $value);
        }
        if (!is_numeric($value) || (int) $value != $value || (int) $value < 0) {
            throw new InvalidArgumentException($message);
        }
        return (int) $value;
    }

    private static function date(string $value, string $message): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException($message);
        }
        return $value;
    }

    private static function period(string $value): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m', $value);
        if (!$date || $date->format('Y-m') !== $value) {
            throw new InvalidArgumentException('Choose a payroll month.');
        }
        return $value;
    }

    private static function periodEnd(string $period): string
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m', $period);
        if (!$date) {
            throw new InvalidArgumentException('Choose a payroll month.');
        }
        return $date->modify('last day of this month')->format('Y-m-d');
    }

    private static function method(string $method): string
    {
        if (!in_array($method, self::METHODS, true)) {
            throw new InvalidArgumentException('Choose a payment method.');
        }
        return $method;
    }

    /** @return list<array<string, mixed>> */
    private static function decodeLines(mixed $json): array
    {
        $decoded = json_decode((string) $json, true);
        return is_array($decoded) ? array_values($decoded) : [];
    }

    /** @param list<array<string, mixed>> $lines */
    private static function sumLines(array $lines): int
    {
        $total = 0;
        foreach ($lines as $line) {
            $total += (int) ($line['value'] ?? 0);
        }
        return $total;
    }
}
