<?php
$run = $run ?? [];
$items = $items ?? [];
$draft = ($run['status'] ?? '') === 'draft';
$period = PayrollService::periodLabel((string) ($run['period'] ?? ''));
$statusLabel = match ((string) ($run['status'] ?? '')) {
    'finalized' => 'Finalized',
    'paid' => 'Paid',
    default => 'Draft',
};
?>
<div class="board-page rd-page payroll-page">
    <header class="board-hero">
        <div>
            <a class="rd-back" href="<?= e(url('admin/payroll?tab=runs')) ?>">← All payroll runs</a>
            <h1><?= e($period) ?></h1>
            <p>Review salaries, finalize the run, then record payments.</p>
        </div>
        <div class="board-hero-actions">
            <span class="rd-badge<?= ($run['status'] ?? '') === 'paid' ? ' is-good' : (($run['status'] ?? '') === 'draft' ? ' is-pending' : ' rd-badge-primary') ?>"><?= e($statusLabel) ?></span>
            <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/payroll/runs/' . $run['id'] . '/export')) ?>">Export CSV</a>
            <?php if ($draft): ?>
                <form method="post" action="<?= e(url('admin/payroll/runs/' . $run['id'] . '/sync')) ?>">
                    <?= Csrf::field() ?>
                    <button class="btn btn-ghost board-ghost" type="submit">Add new employees</button>
                </form>
                <form method="post" action="<?= e(url('admin/payroll/runs/' . $run['id'] . '/finalize')) ?>">
                    <?= Csrf::field() ?>
                    <button class="btn btn-terracotta board-export" type="submit">Finalize payroll</button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <section class="rd-stats" aria-label="Payroll totals">
        <article class="rd-stat rd-stat-primary"><span>Gross pay</span><strong><?= e(money((int) $run['gross'])) ?></strong><small><?= count($items) ?> employee<?= count($items) === 1 ? '' : 's' ?></small></article>
        <article class="rd-stat"><span>Deductions</span><strong><?= e(money((int) $run['deductions'])) ?></strong><small>Allowances are included in gross pay</small></article>
        <article class="rd-stat"><span>Net pay</span><strong><?= e(money((int) $run['net'])) ?></strong><small>Amount due to employees</small></article>
        <article class="rd-stat"><span>Unpaid</span><strong><?= e(money((int) $unpaid_net)) ?></strong><small><?= (int) $unpaid ?> still unpaid</small></article>
    </section>

    <?php if (!$draft && (int) $unpaid > 0): ?>
        <section class="rd-card">
            <div class="rd-card-head"><h2>Record remaining payments</h2></div>
            <form class="payroll-form" method="post" action="<?= e(url('admin/payroll/runs/' . $run['id'] . '/pay')) ?>">
                <?= Csrf::field() ?>
                <label>Paid on <input type="date" name="paid_on" value="<?= e(date('Y-m-d')) ?>" required></label>
                <label>Method
                    <select name="pay_method">
                        <option value="preferred">Each employee's preferred method</option>
                        <option value="cash">Cash</option>
                        <option value="mobile">Mobile money</option>
                        <option value="bank">Bank</option>
                        <option value="card">Card</option>
                    </select>
                </label>
                <label>Reference <input type="text" name="pay_reference" placeholder="Optional"></label>
                <button class="btn btn-ink" type="submit">Mark all unpaid as paid</button>
            </form>
        </section>
    <?php endif; ?>

    <section class="rd-table-card">
        <div class="rd-table-wrap">
            <table class="insight-table payroll-run-table">
                <thead><tr><th>Employee</th><th class="num">Salary</th><th class="num">Allowances</th><th class="num">Bonus</th><th class="num">Deductions</th><th class="num">Net</th><th>Payment</th><th></th></tr></thead>
                <tbody>
                    <?php if (!$items): ?><tr><td colspan="8" class="empty">No employees on this payroll.</td></tr><?php endif; ?>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $allowanceTotal = 0;
                        foreach ($item['allowances'] as $line) {
                            $allowanceTotal += (int) ($line['value'] ?? 0);
                        }
                        ?>
                        <tr>
                            <td>
                                <strong><?= e($item['employee_name']) ?></strong>
                                <?php if (!empty($item['job_title'])): ?><br><span class="muted"><?= e($item['job_title']) ?></span><?php endif; ?>
                                <?php if ((int) $item['net'] < 0): ?><br><span class="muted">Net pay is negative</span><?php endif; ?>
                            </td>
                            <td class="num"><?= e(money((int) $item['salary'])) ?></td>
                            <td class="num"><?= e(money($allowanceTotal)) ?></td>
                            <td class="num"><?= e(money((int) $item['bonus'])) ?></td>
                            <td class="num"><?= e(money((int) $item['deduction_total'])) ?></td>
                            <td class="num"><?= e(money((int) $item['net'])) ?></td>
                            <td><?= !empty($item['paid_at']) ? e($item['paid_at'] . ' · ' . PayrollService::methodLabel((string) $item['pay_method'])) : 'Unpaid' ?></td>
                            <td class="payroll-row-actions">
                                <a class="rd-link" href="<?= e(url('admin/payroll/runs/' . $run['id'] . '/payslips/' . $item['id'])) ?>">Payslip</a>
                                <?php if ($draft): ?>
                                    <form method="post" action="<?= e(url('admin/payroll/runs/' . $run['id'] . '/items/' . $item['id'] . '/remove')) ?>">
                                        <?= Csrf::field() ?>
                                        <button class="table-icon-action is-delete" type="submit" aria-label="Remove" title="Remove"><?= admin_icon('delete') ?></button>
                                    </form>
                                <?php elseif (empty($item['paid_at'])): ?>
                                    <details class="payroll-pay-one">
                                        <summary class="rd-link">Record payment</summary>
                                        <?php $preferred = !empty($item['employee_id']) ? (PayrollService::employee((int) $item['employee_id'])['pay_method'] ?? 'cash') : 'cash'; ?>
                                        <form class="payroll-form stack" method="post" action="<?= e(url('admin/payroll/runs/' . $run['id'] . '/pay')) ?>">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                            <label>Paid on <input type="date" name="paid_on" value="<?= e(date('Y-m-d')) ?>" required></label>
                                            <label>Method
                                                <select name="pay_method">
                                                    <?php foreach (PayrollService::METHODS as $method): ?>
                                                        <option value="<?= e($method) ?>" <?= $preferred === $method ? 'selected' : '' ?>><?= e(PayrollService::methodLabel($method)) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </label>
                                            <label>Reference <input type="text" name="pay_reference" placeholder="Optional"></label>
                                            <button class="btn btn-ink" type="submit">Mark paid</button>
                                        </form>
                                    </details>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if ($draft): ?>
                            <tr class="payroll-edit-row">
                                <td colspan="8">
                                    <form class="payroll-form" method="post" action="<?= e(url('admin/payroll/runs/' . $run['id'] . '/items/' . $item['id'])) ?>">
                                        <?= Csrf::field() ?>
                                        <label>Salary <input type="number" name="salary" min="0" step="1" value="<?= (int) $item['salary'] ?>" required></label>
                                        <label>One-time bonus <input type="number" name="bonus" min="0" step="1" value="<?= (int) $item['bonus'] ?>"></label>
                                        <label>One-time deduction <input type="number" name="extra_deduction" min="0" step="1" value="<?= (int) $item['extra_deduction'] ?>"></label>
                                        <button class="btn btn-ghost" type="submit">Update <?= e($item['employee_name']) ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
