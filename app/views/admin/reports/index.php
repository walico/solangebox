<div class="admin-toolbar">
    <form method="get" action="<?= e(url('admin/reports')) ?>">
        <input type="date" name="from" value="<?= e($report['from']) ?>">
        <input type="date" name="to" value="<?= e($report['to']) ?>">
        <button class="btn btn-ghost" type="submit">Apply</button>
    </form>
    <a class="btn btn-gold" href="<?= e(url('admin/reports/export?from=' . urlencode($report['from']) . '&to=' . urlencode($report['to']))) ?>">Export CSV</a>
</div>
<section class="kpi-row" style="margin-bottom:16px">
    <?php
    $cards = [
        ['Revenue', money($report['revenue'])],
        ['Orders', (string) $report['orders']],
        ['Units sold', (string) $report['units']],
        ['Gross profit', money($report['profit'])],
    ];
    foreach ($cards as [$label, $value]):
    ?>
        <article class="dash-card kpi-card">
            <span class="kpi-label"><?= e($label) ?></span>
            <strong class="kpi-value"><?= e($value) ?></strong>
        </article>
    <?php endforeach; ?>
</section>
<div class="dash-row-2">
    <article class="dash-card">
        <div class="dash-card-head"><h2>Revenue over time</h2></div>
        <?php admin_partial('chart-line', ['series' => ['current' => $report['series'], 'previous' => []]]); ?>
    </article>
    <article class="dash-card">
        <div class="dash-card-head"><h2>Sales by city</h2></div>
        <?php admin_partial('bar-list', ['bars' => $report['by_city'], 'bar_format' => 'money']); ?>
    </article>
    <article class="dash-card">
        <div class="dash-card-head"><h2>Sales by category</h2></div>
        <?php admin_partial('chart-donut', ['slices' => $report['by_category'], 'donut_center' => ($report['by_category'][0]['pct'] ?? 0) . '%']); ?>
    </article>
</div>
<div class="dash-row-2" style="margin-top:16px">
    <article class="dash-card">
        <div class="dash-card-head"><h2>Orders by status</h2></div>
        <table class="data">
            <thead><tr><th>Status</th><th>Orders</th></tr></thead>
            <tbody>
                <?php if (empty($report['by_status'])): ?>
                    <tr><td colspan="2"><?php admin_partial('empty-state', ['empty_text' => 'No orders in this range.']); ?></td></tr>
                <?php endif; ?>
                <?php foreach ($report['by_status'] as $row): ?>
                    <tr><td><?= e($row['status']) ?></td><td><?= (int) $row['count'] ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </article>
    <article class="dash-card">
        <div class="dash-card-head">
            <h2>By brand</h2>
            <a href="<?= e(url('admin/reports/export?type=brand&from=' . urlencode($report['from']) . '&to=' . urlencode($report['to']))) ?>">CSV</a>
        </div>
        <table class="data">
            <thead><tr><th>Brand</th><th>Qty</th><th>Amount</th></tr></thead>
            <tbody>
                <?php foreach ($report['by_brand'] as $row): ?>
                    <tr><td><?= e($row['name']) ?></td><td><?= (int) $row['qty'] ?></td><td><?= e(money($row['amount'])) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </article>
    <article class="dash-card">
        <div class="dash-card-head">
            <h2>By product</h2>
            <a href="<?= e(url('admin/reports/export?type=product&from=' . urlencode($report['from']) . '&to=' . urlencode($report['to']))) ?>">CSV</a>
        </div>
        <table class="data">
            <thead><tr><th>Product</th><th>Qty</th><th>Amount</th></tr></thead>
            <tbody>
                <?php foreach ($report['by_product'] as $row): ?>
                    <tr><td><?= e($row['name']) ?></td><td><?= (int) $row['qty'] ?></td><td><?= e(money($row['amount'])) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </article>
</div>
