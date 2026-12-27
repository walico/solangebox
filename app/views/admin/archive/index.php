<?php
$tab = $tab ?? 'days';
$month = $month ?? date('Y-m');
$query = static function (array $overrides) use ($tab, $month, $off, $q, $format): string {
    $params = array_filter([
        'tab' => $tab !== 'days' ? $tab : '',
        'month' => $month,
        'drawer' => !empty($off) ? 'off' : '',
        'q' => $q ?? '',
        'format' => $format ?? '',
    ], static fn ($v) => $v !== '' && $v !== null);
    foreach ($overrides as $key => $value) {
        if ($value === '' || $value === null) {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }
    $qs = http_build_query($params);
    return 'admin/archive' . ($qs !== '' ? '?' . $qs : '');
};
?>
<div class="board-page archive-page">
    <header class="board-hero">
        <div>
            <h1>Archive</h1>
            <p>Closed days, Z-reports and files you can download again.</p>
        </div>
        <div class="board-hero-actions">
            <?php if (Auth::can('settings.manage')): ?>
                <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/settings')) ?>">Back to Settings</a>
            <?php endif; ?>
            <?php if (!empty($preview)): ?>
                <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/pos')) ?>">Preview today's report</a>
            <?php endif; ?>
            <?php if ($tab === 'exports'): ?>
                <button class="btn btn-terracotta board-export" type="button" data-export-open>New export</button>
            <?php endif; ?>
        </div>
    </header>
    <nav class="board-tabs" aria-label="Archive sections">
        <a href="<?= e(url('admin/archive?tab=days')) ?>" class="<?= $tab === 'days' ? 'is-active' : '' ?>">Closed days</a>
        <a href="<?= e(url('admin/archive?tab=exports')) ?>" class="<?= $tab === 'exports' ? 'is-active' : '' ?>">Exports</a>
    </nav>

    <?php if ($tab === 'days'): ?>
        <div class="insight-kpis">
            <article class="insight-kpi tone-peach"><span>Days in view</span><strong><?= (int) $kpis['days'] ?></strong><small><?= e($month) ?></small></article>
            <article class="insight-kpi tone-sage"><span>Net sales</span><strong><?= e(money((int) $kpis['net'])) ?></strong><small>Closed tills</small></article>
            <article class="insight-kpi tone-cream"><span>Drawer balanced</span><strong><?= (int) $kpis['balanced'] ?>%</strong><small>Zero variance</small></article>
            <article class="insight-kpi tone-sky"><span>Drawer variance</span><strong><?= e(money((int) $kpis['variance'])) ?></strong><small>Counted minus expected</small></article>
        </div>
        <?php if (!empty($preview)): ?>
            <article class="board-card">
                <div class="board-card-head"><div><h2>Today is still open</h2><p>Till #<?= (int) $preview['session']['id'] ?> · <?= (int) $preview['summary']['sales'] ?> sales · <?= e(money((int) $preview['summary']['amount'])) ?></p></div></div>
                <p>Expected cash <?= e(money((int) $preview['expected'])) ?> · cash sales <?= e(money((int) $preview['cash'])) ?></p>
            </article>
        <?php endif; ?>
        <div class="board-range receipts-tools">
            <div class="range-pills">
                <?php foreach ($months as $row): ?>
                    <a href="<?= e(url($query(['month' => $row['month']]))) ?>" class="<?= $month === $row['month'] ? 'is-active' : '' ?>"><?= e(date('M Y', strtotime($row['month'] . '-01'))) ?></a>
                <?php endforeach; ?>
                <?php if (!$months): ?>
                    <a href="<?= e(url($query(['month' => date('Y-m')]))) ?>" class="is-active"><?= e(date('M Y')) ?></a>
                <?php endif; ?>
            </div>
            <div class="receipts-tools-right">
                <a class="btn btn-ghost" href="<?= e(url($query(['drawer' => !empty($off) ? '' : 'off']))) ?>"><?= !empty($off) ? 'All drawers' : 'Drawer off' ?></a>
                <form class="board-search" method="get" action="<?= e(url('admin/archive')) ?>">
                    <input type="hidden" name="month" value="<?= e($month) ?>">
                    <?= admin_icon('search') ?>
                    <input type="search" name="q" value="<?= e($q ?? '') ?>" placeholder="Z-number, day or cashier">
                </form>
            </div>
        </div>
        <article class="board-card">
            <table class="insight-table">
                <thead>
                    <tr><th>Day / Z</th><th class="num">Net</th><th class="num">Sales</th><th class="num">Cash</th><th class="num">Card</th><th class="num">Refunds</th><th class="num">Drawer</th><th>Closed by</th></tr>
                </thead>
                <tbody>
                    <?php if (!$days): ?><tr><td colspan="8" class="empty">No closed days in this view.</td></tr><?php endif; ?>
                    <?php foreach ($days as $row): ?>
                        <tr class="is-clickable" onclick="window.location='<?= e(url('admin/archive/z/' . $row['id'])) ?>'">
                            <td><?= e(date('D j M', strtotime((string) $row['day']))) ?><br><span class="muted">Z-<?= (int) $row['z_number'] ?></span></td>
                            <td class="num"><?= e(money((int) $row['net'])) ?></td>
                            <td class="num"><?= (int) $row['sales_count'] ?></td>
                            <td class="num"><?= e(money((int) $row['cash'])) ?></td>
                            <td class="num"><?= e(money((int) $row['card'])) ?></td>
                            <td class="num"><?= e(money((int) $row['refunds'])) ?></td>
                            <td class="num"><span class="list-stock-pill <?= (int) $row['variance'] === 0 ? 'is-ok' : 'is-low' ?>"><?= (int) $row['variance'] === 0 ? 'Balanced' : money((int) $row['variance']) ?></span></td>
                            <td><?= e($row['closed_by'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </article>
    <?php else: ?>
        <div class="range-pills">
            <a href="<?= e(url('admin/archive?tab=exports')) ?>" class="<?= ($format ?? '') === '' ? 'is-active' : '' ?>">All</a>
            <a href="<?= e(url('admin/archive?tab=exports&format=csv')) ?>" class="<?= ($format ?? '') === 'csv' ? 'is-active' : '' ?>">CSV</a>
            <a href="<?= e(url('admin/archive?tab=exports&format=pdf')) ?>" class="<?= ($format ?? '') === 'pdf' ? 'is-active' : '' ?>">PDF</a>
        </div>
        <article class="board-card">
            <table class="insight-table">
                <thead><tr><th>Export</th><th>Type</th><th>Range</th><th class="num">Rows</th><th></th></tr></thead>
                <tbody>
                    <?php if (!$exports): ?><tr><td colspan="5" class="empty">No exports yet.</td></tr><?php endif; ?>
                    <?php foreach ($exports as $row): ?>
                        <tr>
                            <td><?= e($row['name']) ?><br><span class="list-stock-pill is-ok">Ready</span></td>
                            <td><?= e(strtoupper((string) $row['format'])) ?></td>
                            <td><?= e($row['range_label'] ?: '—') ?></td>
                            <td class="num"><?= (int) $row['rows'] ?></td>
                            <td class="row-actions">
                                <a class="btn btn-ghost" href="<?= e(url('admin/archive/exports/' . $row['id'])) ?>">Download</a>
                                <form method="post" action="<?= e(url('admin/archive/exports/' . $row['id'] . '/delete')) ?>">
                                    <?= Csrf::field() ?>
                                    <button class="table-icon-action is-delete" type="submit" aria-label="Delete" title="Delete"><?= admin_icon('delete') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </article>
    <?php endif; ?>
</div>
<div class="board-page managed-page admin-form-page" id="export-modal" hidden>
    <div class="pay-card shortcuts-card">
        <div class="pay-head">
            <h2>New export</h2>
            <button type="button" class="icon-btn" data-export-close aria-label="Close">×</button>
        </div>
        <form class="stack-form" method="post" action="<?= e(url('admin/archive/exports')) ?>">
            <?= Csrf::field() ?>
            <label>Type
                <select name="type">
                    <option value="receipts">Receipts</option>
                    <option value="members">Customers</option>
                    <option value="tenders">Tenders</option>
                    <option value="zreports">Z-reports</option>
                    <option value="products">Products</option>
                    <option value="everything">Everything</option>
                </select>
            </label>
            <label>Range
                <select name="range">
                    <option value="today">Today</option>
                    <option value="7d">Last 7 days</option>
                    <option value="30d">Last 30 days</option>
                    <option value="month">This month</option>
                </select>
            </label>
            <label>Format
                <select name="format">
                    <option value="csv">CSV</option>
                    <option value="pdf">PDF</option>
                </select>
            </label>
            <button class="btn btn-ink" type="submit">Create export</button>
        </form>
    </div>
</div>
