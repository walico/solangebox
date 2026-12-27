<?php
$tab = $tab ?? 'employees';
$staffOwner = (Auth::user()['role'] ?? '') === 'owner';
$staffPlan = Shop::plan();
$staffLimit = (int) ($staffPlan['max_users'] ?? -1);
$staffUsed = AdminUser::countActive();
$runs = $runs ?? [];
$employees = $employees ?? [];
$components = $components ?? [];
$staff = $staff ?? [];
$latest = $latest ?? null;
$editEmployee = $edit_employee ?? null;
$editComponent = $edit_component ?? null;
$activeEmployees = count(array_filter($employees, static fn ($row) => (int) $row['is_active'] === 1));
$methodOptions = ['cash' => 'Cash', 'mobile' => 'Mobile money', 'bank' => 'Bank', 'card' => 'Card'];
$statusLabel = static fn (string $status): string => match ($status) {
    'finalized' => 'Finalized',
    'paid' => 'Paid',
    default => 'Draft',
};
?>
<div class="board-page rd-page payroll-page">
    <header class="board-hero">
        <div>
            <h1>Staff</h1>
            <p><?= $staffOwner ? 'Manage your employees, monthly salaries, allowances, deductions, and payslips.' : 'Manage your employees and their access.' ?></p>
        </div>
        <div class="board-hero-actions">
            <?php if ($tab !== 'employees'): ?>
                <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/payroll?tab=employees')) ?>">Employees</a>
            <?php endif; ?>
            <?php if ($tab === 'runs'): ?>
                <a class="btn btn-terracotta board-export" href="#payroll-new">New payroll</a>
            <?php endif; ?>
        </div>
    </header>

    <nav class="board-tabs" aria-label="Staff sections">
        <a href="<?= e(url('admin/payroll?tab=employees')) ?>" class="<?= $tab === 'employees' ? 'is-active' : '' ?>">Employees <b><?= count($employees) ?></b></a>
        <?php if ($staffOwner): ?><a href="<?= e(url('admin/payroll?tab=runs')) ?>" class="<?= $tab === 'runs' ? 'is-active' : '' ?>">Payroll runs <b><?= count($runs) ?></b></a><?php endif; ?>
        <?php if ($staffOwner): ?><a href="<?= e(url('admin/payroll?tab=components')) ?>" class="<?= $tab === 'components' ? 'is-active' : '' ?>">Allowances &amp; deductions <b><?= count($components) ?></b></a><?php endif; ?>
    </nav>

    <?php if ($tab === 'runs'): ?>
        <section class="rd-stats" aria-label="Latest payroll summary">
            <article class="rd-stat rd-stat-primary"><span>Gross pay</span><strong><?= e(money((int) ($latest['gross'] ?? 0))) ?></strong><small><?= $latest ? e(PayrollService::periodLabel((string) $latest['period'])) : 'No payroll yet' ?></small></article>
            <article class="rd-stat"><span>Deductions</span><strong><?= e(money((int) ($latest['deductions'] ?? 0))) ?></strong><small><?= $latest ? e($statusLabel((string) $latest['status'])) : 'Create a monthly run' ?></small></article>
            <article class="rd-stat"><span>Net pay</span><strong><?= e(money((int) ($latest['net'] ?? 0))) ?></strong><small><?= $latest ? (int) $latest['employee_count'] . ' employee' . ((int) $latest['employee_count'] === 1 ? '' : 's') : $activeEmployees . ' active employee' . ($activeEmployees === 1 ? '' : 's') ?></small></article>
            <article class="rd-stat"><span>Unpaid</span><strong><?= e(money((int) ($latest['unpaid_net'] ?? 0))) ?></strong><small><?= $latest ? (int) $latest['unpaid_count'] . ' still unpaid' : 'Nothing outstanding' ?></small></article>
        </section>

        <section class="rd-card" id="payroll-new">
            <div class="rd-card-head">
                <div>
                    <h2>New payroll</h2>
                    <p class="muted">Creates a draft for active employees who started on or before that month.</p>
                </div>
            </div>
            <form class="payroll-form" method="post" action="<?= e(url('admin/payroll/runs')) ?>">
                <?= Csrf::field() ?>
                <label>Month <input type="month" name="period" value="<?= e(date('Y-m')) ?>" required></label>
                <button class="btn btn-ink" type="submit">Create draft</button>
            </form>
        </section>

        <section class="rd-table-card">
            <div class="rd-table-wrap">
                <table class="insight-table">
                    <thead><tr><th>Month</th><th>Status</th><th class="num">Employees</th><th class="num">Gross</th><th class="num">Deductions</th><th class="num">Net</th><th class="num">Unpaid</th><th></th></tr></thead>
                    <tbody>
                        <?php if (!$runs): ?><tr><td colspan="8" class="empty">No payroll runs yet. Add employees, then create a draft for this month.</td></tr><?php endif; ?>
                        <?php foreach ($runs as $run): ?>
                            <tr>
                                <td><a class="rd-link" href="<?= e(url('admin/payroll/runs/' . $run['id'])) ?>"><?= e(PayrollService::periodLabel((string) $run['period'])) ?></a></td>
                                <td><span class="rd-badge<?= $run['status'] === 'paid' ? ' is-good' : ($run['status'] === 'draft' ? ' is-pending' : ' rd-badge-primary') ?>"><?= e($statusLabel((string) $run['status'])) ?></span></td>
                                <td class="num"><?= (int) $run['employee_count'] ?></td>
                                <td class="num"><?= e(money((int) $run['gross'])) ?></td>
                                <td class="num"><?= e(money((int) $run['deductions'])) ?></td>
                                <td class="num"><?= e(money((int) $run['net'])) ?></td>
                                <td class="num"><?= e(money((int) $run['unpaid_net'])) ?></td>
                                <td><a class="rd-link" href="<?= e(url('admin/payroll/runs/' . $run['id'])) ?>">Open</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php elseif ($tab === 'employees'): ?>
        <div class="security-page payroll-staff">
        <article class="board-card security-card">
            <div class="security-card-head">
                <div>
                    <h2>The team</h2>
                    <p><?= $staffOwner ? 'Manage your team and their PINs. Active employees are included in new payroll runs.' : 'Manage your team and their PINs.' ?>
                        <?= (int) $staffUsed ?> of <?= $staffLimit < 0 ? 'unlimited' : (int) $staffLimit ?> login seats used.</p>
                </div>
                <a class="security-add" href="<?= e(url('admin/users/new?from=payroll')) ?>"><?= admin_icon('plus') ?> Add person</a>
            </div>
            <div class="security-tools">
                <div class="security-filters" role="group" aria-label="Filter staff">
                    <button type="button" class="is-active" data-staff-filter="" aria-pressed="true">All staff <b><?= count($employees) ?></b></button>
                    <?php foreach (Permissions::presets() as $key => $preset): ?>
                        <?php $count = count(array_filter($employees, static fn ($person) => (string) $person['role'] === (string) $key)); ?>
                        <?php if ($count > 0): ?>
                            <button type="button" data-staff-filter="<?= e((string) $key) ?>" aria-pressed="false"><?= e($preset['label']) ?> <b><?= $count ?></b></button>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php
                    $payrollPresets = Permissions::presets();
                    $legacyRoles = array_count_values(array_map(static fn ($person) => (string) $person['role'], $employees));
                    foreach ($legacyRoles as $legacyKey => $legacyCount):
                        if (isset($payrollPresets[$legacyKey])) continue;
                    ?>
                        <button type="button" data-staff-filter="<?= e((string) $legacyKey) ?>" aria-pressed="false"><?= e(ucfirst((string) $legacyKey)) ?> <b><?= (int) $legacyCount ?></b></button>
                    <?php endforeach; ?>
                </div>
                <form class="security-search" method="get" action="<?= e(url('admin/payroll')) ?>" role="search">
                    <input type="hidden" name="tab" value="employees">
                    <?= admin_icon('search') ?>
                    <input type="search" name="q" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>" placeholder="Find a person or role" aria-label="Find a person or role" autocomplete="off">
                </form>
            </div>
            <?php $staff_table_payroll = true; require ROOT_PATH . '/app/views/admin/users/staff-table.php'; ?>
        </article>
        </div>
        <div class="security-toast" data-security-toast role="status" aria-live="polite" hidden></div>
        <?php require ROOT_PATH . '/app/views/admin/users/pin-modal.php'; ?>
    <?php else: ?>
        <section class="rd-card">
            <div class="rd-card-head"><h2><?= $editComponent ? 'Edit rule' : 'Add allowance or deduction' ?></h2></div>
            <form class="payroll-form" method="post" action="<?= e(url('admin/payroll/components')) ?>">
                <?= Csrf::field() ?>
                <?php if ($editComponent): ?><input type="hidden" name="id" value="<?= (int) $editComponent['id'] ?>"><?php endif; ?>
                <label>Name <input type="text" name="name" value="<?= e((string) ($editComponent['name'] ?? '')) ?>" required></label>
                <label>Type
                    <select name="kind">
                        <option value="allowance" <?= (($editComponent['kind'] ?? '') === 'allowance') ? 'selected' : '' ?>>Allowance</option>
                        <option value="deduction" <?= (($editComponent['kind'] ?? 'deduction') === 'deduction') ? 'selected' : '' ?>>Deduction</option>
                    </select>
                </label>
                <label>Calculation
                    <select name="calc">
                        <option value="fixed" <?= (($editComponent['calc'] ?? 'fixed') === 'fixed') ? 'selected' : '' ?>>Fixed amount</option>
                        <option value="percent" <?= (($editComponent['calc'] ?? '') === 'percent') ? 'selected' : '' ?>>Percent of salary</option>
                    </select>
                </label>
                <label>Amount or percent <input type="number" name="amount" min="0" step="1" value="<?= e((string) ($editComponent['amount'] ?? '')) ?>" required></label>
                <label>Applies to
                    <select name="employee_id">
                        <option value="">All employees</option>
                        <?php foreach ($employees as $employee): ?>
                            <option value="<?= (int) $employee['id'] ?>" <?= ((int) ($editComponent['employee_id'] ?? 0) === (int) $employee['id']) ? 'selected' : '' ?>><?= e($employee['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="btn btn-ink" type="submit"><?= $editComponent ? 'Save rule' : 'Add rule' ?></button>
                <?php if ($editComponent): ?><a class="btn btn-ghost" href="<?= e(url('admin/payroll?tab=components')) ?>">Cancel</a><?php endif; ?>
            </form>
        </section>
        <section class="rd-table-card">
            <div class="rd-table-wrap">
                <table class="insight-table">
                    <thead><tr><th>Name</th><th>Type</th><th>Calculation</th><th class="num">Amount</th><th>Applies to</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <?php if (!$components): ?><tr><td colspan="7" class="empty">No allowances or deductions yet. Add transport, tax, or another shop rule.</td></tr><?php endif; ?>
                        <?php foreach ($components as $component): ?>
                            <tr>
                                <td><strong><?= e($component['name']) ?></strong></td>
                                <td><?= e(ucfirst((string) $component['kind'])) ?></td>
                                <td><?= $component['calc'] === 'percent' ? 'Percent of salary' : 'Fixed amount' ?></td>
                                <td class="num"><?= $component['calc'] === 'percent' ? (int) $component['amount'] . '%' : e(money((int) $component['amount'])) ?></td>
                                <td><?= e((string) ($component['employee_name'] ?: 'All employees')) ?></td>
                                <td><span class="rd-badge<?= (int) $component['is_active'] === 1 ? ' is-good' : '' ?>"><?= (int) $component['is_active'] === 1 ? 'Active' : 'Disabled' ?></span></td>
                                <td class="payroll-row-actions">
                                    <a class="table-icon-action" href="<?= e(url('admin/payroll?tab=components&component=' . $component['id'])) ?>" aria-label="Edit" title="Edit"><?= admin_icon('edit') ?></a>
                                    <form method="post" action="<?= e(url('admin/payroll/components/' . $component['id'] . '/status')) ?>">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="active" value="<?= (int) $component['is_active'] === 1 ? '0' : '1' ?>">
                                        <button class="rd-link payroll-text-btn" type="submit"><?= (int) $component['is_active'] === 1 ? 'Disable' : 'Enable' ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>
