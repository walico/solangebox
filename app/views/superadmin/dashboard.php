<?php $series = $dash['series']; ?>
<div class="dash-grid">
    <section class="kpi-row">
        <?php foreach ($dash['kpis'] as $kpi): ?>
            <?php admin_partial('kpi-card', ['kpi' => $kpi]); ?>
        <?php endforeach; ?>
    </section>
    <section class="dash-row-2">
        <article class="dash-card">
            <div class="dash-card-head"><h2>New shops</h2></div>
            <div class="chart-legend">
                <span><i style="background:#7b7ff6"></i> This year</span>
                <span><i style="background:#3ecf8e"></i> Previous year</span>
            </div>
            <?php admin_partial('chart-line', ['series' => $series]); ?>
        </article>
        <article class="dash-card">
            <div class="dash-card-head"><h2>Shops by status</h2></div>
            <?php admin_partial('bar-list', ['bars' => $dash['locations'], 'bar_format' => 'count', 'empty_text' => 'No shops yet.']); ?>
        </article>
        <article class="dash-card">
            <div class="dash-card-head"><h2>Shops by package</h2></div>
            <?php admin_partial('chart-donut', [
                'slices' => $dash['packages'],
                'donut_center' => ($dash['packages'][0]['pct'] ?? 0) . '%',
            ]); ?>
        </article>
    </section>
    <section class="dash-row-3">
        <article class="dash-card">
            <div class="dash-card-head">
                <h2>Top Shops</h2>
                <a class="btn btn-ghost" href="<?= e(url('superadmin/shops')) ?>">See All</a>
            </div>
            <table class="data">
                <thead>
                    <tr><th>Shop</th><th>Domain</th><th>Plan</th><th class="num">Seats</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($dash['top_shops'] as $shop): ?>
                        <tr>
                            <td><?= e($shop['name']) ?></td>
                            <td><?= e($shop['host'] ?? '—') ?></td>
                            <td><?= e($shop['plan_name'] ?? '—') ?></td>
                            <td class="num"><?= (int) $shop['user_count'] ?> / <?= ((int) ($shop['max_users'] ?? 0) < 0) ? '∞' : (int) ($shop['max_users'] ?? 0) ?></td>
                            <td><span class="badge badge-<?= e($shop['status']) ?>"><?= e($shop['status']) ?></span></td>
                            <td><a href="<?= e(url('superadmin/shops/' . $shop['id'])) ?>">Open</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </article>
        <article class="dash-card">
            <div class="dash-card-head"><h2>Platform Target</h2></div>
            <p class="muted">Active shops against the growth target</p>
            <?php admin_partial('chart-gauge', ['gauge' => $dash['target']]); ?>
        </article>
    </section>
</div>
