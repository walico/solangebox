<?php
$run = $run ?? [];
$item = $item ?? [];
$period = PayrollService::periodLabel((string) ($run['period'] ?? ''));
?>
<div class="board-page rd-page payroll-page">
    <header class="board-hero payroll-print-hide">
        <div>
            <a class="rd-back" href="<?= e(url('admin/payroll/runs/' . $run['id'])) ?>">← <?= e($period) ?></a>
            <h1>Payslip</h1>
            <p><?= e($item['employee_name']) ?> · <?= e($period) ?></p>
        </div>
        <div class="board-hero-actions">
            <button class="btn btn-terracotta board-export" type="button" onclick="window.print()"><?= admin_icon('print') ?> Print payslip</button>
        </div>
    </header>

    <article class="rd-card payroll-payslip">
        <div class="payroll-payslip-head">
            <div>
                <p class="rd-eyebrow"><?= e((string) setting('shop_name', 'Shop')) ?></p>
                <h2><?= e($item['employee_name']) ?></h2>
                <p class="muted"><?= e((string) ($item['job_title'] ?: 'Employee')) ?> · <?= e($period) ?></p>
            </div>
            <span class="rd-badge<?= !empty($item['paid_at']) ? ' is-good' : ' is-pending' ?>"><?= !empty($item['paid_at']) ? 'Paid' : (($run['status'] ?? '') === 'draft' ? 'Draft' : 'Unpaid') ?></span>
        </div>
        <dl class="rd-meta">
            <div><dt>Basic salary</dt><dd><?= e(money((int) $item['salary'])) ?></dd></div>
            <div><dt>Gross pay</dt><dd><?= e(money((int) $item['gross'])) ?></dd></div>
            <div><dt>Deductions</dt><dd><?= e(money((int) $item['deduction_total'])) ?></dd></div>
            <div><dt>Net pay</dt><dd><?= e(money((int) $item['net'])) ?></dd></div>
        </dl>
        <div class="rd-table-wrap">
            <table class="insight-table">
                <thead><tr><th>Description</th><th class="num">Amount</th></tr></thead>
                <tbody>
                    <tr><td>Basic salary</td><td class="num"><?= e(money((int) $item['salary'])) ?></td></tr>
                    <?php foreach ($item['allowances'] as $line): ?>
                        <tr><td><?= e((string) $line['name']) ?><?= ($line['calc'] ?? '') === 'percent' ? ' · ' . (int) $line['amount'] . '%' : '' ?></td><td class="num"><?= e(money((int) $line['value'])) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if ((int) $item['bonus'] > 0): ?><tr><td>One-time bonus</td><td class="num"><?= e(money((int) $item['bonus'])) ?></td></tr><?php endif; ?>
                    <?php foreach ($item['deductions'] as $line): ?>
                        <tr><td><?= e((string) $line['name']) ?><?= ($line['calc'] ?? '') === 'percent' ? ' · ' . (int) $line['amount'] . '%' : '' ?></td><td class="num">− <?= e(money((int) $line['value'])) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if ((int) $item['extra_deduction'] > 0): ?><tr><td>One-time deduction</td><td class="num">− <?= e(money((int) $item['extra_deduction'])) ?></td></tr><?php endif; ?>
                    <tr><td><strong>Net pay</strong></td><td class="num"><strong><?= e(money((int) $item['net'])) ?></strong></td></tr>
                </tbody>
            </table>
        </div>
        <?php if (!empty($item['paid_at'])): ?>
            <p class="muted">Paid on <?= e((string) $item['paid_at']) ?> by <?= e(PayrollService::methodLabel((string) $item['pay_method'])) ?><?= !empty($item['pay_reference']) ? ' · ' . e((string) $item['pay_reference']) : '' ?>.</p>
        <?php endif; ?>
    </article>
</div>
