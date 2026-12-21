<?php
$range = $dash['range'] ?? '30d';
$series = $dash['series'] ?? ['current' => [], 'previous' => [], 'current_total' => 0, 'previous_total' => 0];
?>
<div class="dash-grid">
    <section class="kpi-row">
        <?php foreach ($dash['kpis'] as $kpi): ?>
            <?php admin_partial('kpi-card', ['kpi' => $kpi]); ?>
        <?php endforeach; ?>
    </section>

    <section class="dash-row-2">
        <article class="dash-card">
            <div class="dash-card-head">
                <h2>Revenue</h2>
                <nav class="range-tabs">
                    <?php foreach (['7d' => '7 days', '30d' => '30 days', '12m' => '12 months'] as $key => $label): ?>
                        <a class="<?= $range === $key ? 'is-active' : '' ?>" href="<?= e(url('admin?range=' . $key)) ?>"><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <div class="chart-legend">
                <span><i style="background:#7b7ff6"></i> Current <?= e(money($series['current_total'])) ?></span>
                <span><i style="background:#3ecf8e"></i> Previous <?= e(money($series['previous_total'])) ?></span>
            </div>
            <?php admin_partial('chart-line', ['series' => $series]); ?>
        </article>
        <article class="dash-card">
            <div class="dash-card-head"><h2>Sales By Location</h2></div>
            <?php admin_partial('bar-list', ['bars' => $dash['locations'], 'bar_format' => 'money']); ?>
        </article>
        <article class="dash-card">
            <div class="dash-card-head"><h2>Total Sales</h2></div>
            <?php admin_partial('chart-donut', [
                'slices' => $dash['categories'],
                'donut_center' => ($dash['categories'][0]['pct'] ?? 0) . '%',
            ]); ?>
        </article>
    </section>

    <section class="dash-row-3">
        <article class="dash-card">
            <div class="dash-card-head">
                <h2>Top Selling Products</h2>
                <div class="admin-toolbar" style="margin:0">
                    <form method="get" action="<?= e(url('admin')) ?>">
                        <input type="hidden" name="range" value="<?= e($range) ?>">
                        <select name="category_id" onchange="this.form.submit()">
                            <option value="">Filter</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>" <?= (int) ($dash['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <?php if (Auth::can('reports.view')): ?>
                        <a class="btn btn-ghost" href="<?= e(url('admin/reports')) ?>">See All</a>
                    <?php endif; ?>
                </div>
            </div>
            <table class="data">
                <thead>
                    <tr><th>Product Name</th><th>Price</th><th>Category</th><th>Quantity</th><th>Amount</th><th></th></tr>
                </thead>
                <tbody>
                    <?php if (!$dash['top_products']): ?>
                        <tr><td colspan="6"><?php admin_partial('empty-state', ['empty_text' => 'No paid sales in this period.']); ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($dash['top_products'] as $product): ?>
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <?php if (!empty($product['image'])): ?>
                                        <img src="<?= e(uploaded($product['image'])) ?>" alt="">
                                    <?php else: ?>
                                        <span class="product-fallback"></span>
                                    <?php endif; ?>
                                    <span><?= e($product['name']) ?></span>
                                </div>
                            </td>
                            <td><?= e(money($product['price'] ?? 0)) ?></td>
                            <td><?= e($product['category_name'] ?: '—') ?></td>
                            <td><?= (int) $product['qty'] ?></td>
                            <td><?= e(money($product['amount'])) ?></td>
                            <td>
                                <?php if (!empty($product['id']) && Auth::can('products.manage')): ?>
                                    <a href="<?= e(url('admin/products/' . $product['id'] . '/edit')) ?>">Edit</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </article>
        <article class="dash-card">
            <div class="dash-card-head">
                <h2>Monthly Target</h2>
                <?php admin_partial('card-menu', ['menu_items' => Auth::can('settings.manage') ? [['Set target', url('admin/settings')]] : []]); ?>
            </div>
            <p class="muted">Target you've set for each month</p>
            <?php admin_partial('chart-gauge', ['gauge' => $dash['target']]); ?>
        </article>
    </section>

    <section class="dash-row-4">
        <article class="dash-card">
            <div class="dash-card-head"><h2>Low stock</h2></div>
            <?php if (!$dash['low_stock']): ?>
                <?php admin_partial('empty-state', ['empty_text' => 'Stock levels look healthy.']); ?>
            <?php else: ?>
                <table class="data">
                    <tbody>
                        <?php foreach ($dash['low_stock'] as $row): ?>
                            <tr>
                                <td><?= e($row['name']) ?></td>
                                <td class="<?= e(stock_class((int) $row['stock'])) ?>"><?= (int) $row['stock'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </article>
        <article class="dash-card">
            <div class="dash-card-head"><h2>Recent orders</h2></div>
            <?php if (!$dash['recent_orders']): ?>
                <?php admin_partial('empty-state', ['empty_text' => 'No orders yet.']); ?>
            <?php else: ?>
                <table class="data">
                    <tbody>
                        <?php foreach ($dash['recent_orders'] as $order): ?>
                            <tr>
                                <td><a href="<?= e(url('admin/orders/' . $order['id'])) ?>">#<?= (int) $order['id'] ?></a></td>
                                <td><?= e($order['customer_name']) ?></td>
                                <td><?= e(money($order['total'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </article>
    </section>
</div>
