<?php
$kpis = $dash['kpis'] ?? [];
$hours = $dash['hours'] ?? [];
$yesterdayHours = $dash['hours_yesterday'] ?? [];
$hourMax = 1;
foreach (array_merge($hours, $yesterdayHours) as $point) {
    $hourMax = max($hourMax, (int) ($point['value'] ?? 0));
}
$till = $dash['till'] ?? null;
$spark = static function (array $values): string {
    $values = array_values($values);
    if (!$values) {
        return '';
    }
    $max = max(1, ...$values);
    $count = count($values);
    $points = [];
    foreach ($values as $i => $value) {
        $x = $count === 1 ? 0 : ($i / ($count - 1)) * 72;
        $y = 22 - (((int) $value / $max) * 18);
        $points[] = round($x, 1) . ',' . round($y, 1);
    }
    return implode(' ', $points);
};
$user = Auth::user() ?: [];
$firstName = trim((string) (($user['full_name'] ?? '') ?: ($user['username'] ?? 'there')));
$firstName = explode(' ', $firstName)[0];
$hour = (int) date('G');
$hello = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
?>
<div class="today-page">
    <header class="today-hero">
        <div>
            <h1>Today</h1>
            <p><?= e($hello) ?>, <?= e($firstName) ?>. <?= e((string) ($dash['date_label'] ?? date('l, F j'))) ?>. Here is how the shop is doing.</p>
        </div>
        <div class="today-hero-actions">
            <?php if (Auth::can('reports.view')): ?>
                <a class="btn btn-ghost" href="<?= e(url('admin/reports')) ?>">Insights</a>
            <?php endif; ?>
            <?php if (Auth::can('pos.use') && feature('pos')): ?>
                <a class="btn btn-ink" href="<?= e(url('admin/pos')) ?>">Open register</a>
            <?php endif; ?>
        </div>
    </header>

    <?php $persistent_banner_types = ['stock', 'payment']; require ROOT_PATH . '/app/views/admin/partials/persistent-banners.php'; ?>

    <section class="today-kpis">
        <?php $kpiIcons = ['Net sales' => 'trend', 'Sales' => 'orders', 'Average basket' => 'bag', 'Items sold' => 'products']; ?>
        <?php foreach ($kpis as $kpi): ?>
            <?php $delta = $kpi['delta'] ?? ['up' => true, 'label' => '0%']; ?>
            <article class="today-kpi tone-<?= e((string) ($kpi['tone'] ?? 'peach')) ?>">
                <span class="kpi-label"><?= admin_icon($kpiIcons[$kpi['label']] ?? 'reports') ?><?= e((string) $kpi['label']) ?></span>
                <strong><?= e((string) $kpi['value']) ?></strong>
                <div class="today-kpi-foot">
                    <div class="kpi-delta-row">
                        <small class="kpi-delta-pill <?= !empty($delta['up']) ? 'is-up' : 'is-down' ?>"><?= !empty($delta['up']) ? '↑' : '↓' ?> <?= e(ltrim((string) $delta['label'], '+-')) ?></small>
                        <em>vs yesterday</em>
                    </div>
                    <svg viewBox="0 0 72 24" aria-hidden="true"><polyline points="<?= e($spark($kpi['spark'] ?? [])) ?>" /></svg>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="today-main">
        <article class="dash-card today-chart" data-today-chart>
            <div class="dash-card-head">
                <div>
                    <h2>Sales by hour</h2>
                    <p class="muted">Today against yesterday · now <?= e(date('g:i A')) ?></p>
                </div>
                <div class="today-chart-toggle" role="group" aria-label="Chart metric">
                    <button type="button" data-hour-metric="takings" aria-pressed="true">Takings</button>
                    <button type="button" data-hour-metric="sales" aria-pressed="false">Sales</button>
                </div>
            </div>
            <?php foreach (['takings' => 'value', 'sales' => 'count'] as $metric => $field): ?>
                <?php
                $metricMax = 0;
                foreach (array_merge($hours, $yesterdayHours) as $point) {
                    $metricMax = max($metricMax, (int) ($point[$field] ?? 0));
                }
                $rawStep = max(1, $metricMax / 4);
                $power = 10 ** floor(log10($rawStep));
                $axisStep = (int) ceil(10 * $power);
                foreach ([1, 2, 2.5, 5, 10] as $factor) {
                    if ($factor * $power >= $rawStep) {
                        $axisStep = (int) ceil($factor * $power);
                        break;
                    }
                }
                $axisMax = $axisStep * 4;
                ?>
                <div class="today-hour-panel" data-hour-panel="<?= e($metric) ?>" <?= $metric !== 'takings' ? 'hidden' : '' ?>>
                    <div class="today-hour-plot">
                        <div class="today-hour-axis">
                            <?php for ($tick = 4; $tick >= 0; $tick--): ?>
                                <div class="today-hour-tick" style="bottom:<?= $tick * 25 ?>%">
                                    <span><?= e($metric === 'takings' ? money($tick * $axisStep) : number_format($tick * $axisStep)) ?></span>
                                    <i></i>
                                </div>
                            <?php endfor; ?>
                        </div>
                        <div class="hour-chart" style="--hour-count:<?= max(1, count($hours)) ?>">
                            <?php foreach ($hours as $i => $point): ?>
                                <?php
                                $todayVal = (int) ($point[$field] ?? 0);
                                $yVal = (int) ($yesterdayHours[$i][$field] ?? 0);
                                $todayLabel = $metric === 'takings' ? money($todayVal) : number_format($todayVal);
                                $yLabel = $metric === 'takings' ? money($yVal) : number_format($yVal);
                                ?>
                                <div class="hour-col" data-chart-tip="<?= e(json_encode([
                                        'value' => $metric === 'takings' ? $todayLabel : $todayLabel . ($todayVal === 1 ? ' sale' : ' sales'),
                                        'label' => (string) $point['label'],
                                        'details' => ['Yesterday: ' . $yLabel],
                                    ])) ?>">
                                    <div class="hour-bars">
                                        <i class="is-yesterday" style="height:<?= round(max(0, $yVal) / $axisMax * 100, 2) ?>%"></i>
                                        <i class="is-today" style="height:<?= round(max(0, $todayVal) / $axisMax * 100, 2) ?>%"></i>
                                    </div>
                                    <span><?= e((string) $point['label']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <div class="chart-legend">
                <span><i class="is-today"></i> Today</span>
                <span><i class="is-yesterday"></i> Yesterday</span>
            </div>
        </article>

        <article class="dash-card till-card">
            <div class="dash-card-head">
                <div>
                    <h2><?= $till ? 'Till ' . (int) $till['id'] . ' drawer' : 'Till drawer' ?></h2>
                    <p class="muted">
                        <?php if ($till && !empty($till['last_count'])): ?>
                            <?php
                            $lastCount = $till['last_count'];
                            $countedAt = (new DateTimeImmutable((string) $lastCount['created_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()));
                            ?>
                            Counted <?= e($countedAt->format('g:i A')) ?> by <?= e((string) (($lastCount['full_name'] ?? '') ?: (($lastCount['username'] ?? '') ?: 'staff'))) ?>
                        <?php elseif ($till): ?>
                            <?= e($till['cashier'] . ' · opened ' . date('g:i A', strtotime((string) $till['opened_at']))) ?>
                        <?php else: ?>
                            No session open
                        <?php endif; ?>
                    </p>
                </div>
                <span class="till-pill<?= $till ? ' is-open' : '' ?>"><?= $till ? 'Open' : 'Closed' ?></span>
            </div>
            <div class="till-expected">
                <span>Should be in the drawer</span>
                <strong><?= e(money((int) ($till['expected'] ?? 0))) ?></strong>
            </div>
            <dl class="till-lines">
                <div><dt>Opening float</dt><dd><?= e(money((int) ($till['float'] ?? 0))) ?></dd></div>
                <div><dt>Cash sales</dt><dd class="is-up">+<?= e(money((int) ($till['cash_sales'] ?? 0))) ?></dd></div>
                <?php if (!empty($till['paid_in'])): ?>
                    <div><dt>Paid in</dt><dd class="is-up">+<?= e(money((int) $till['paid_in'])) ?></dd></div>
                <?php endif; ?>
                <div><dt>Paid out</dt><dd class="<?= !empty($till['paid_out']) ? 'is-down' : '' ?>"><?= !empty($till['paid_out']) ? '−' : '' ?><?= e(money((int) ($till['paid_out'] ?? 0))) ?></dd></div>
            </dl>
            <?php $canFinance = Auth::can('finance.view') && feature('finance'); ?>
            <?php if ($canFinance || (Auth::can('pos.use') && feature('pos'))): ?>
                <div class="till-actions">
                    <?php if ($canFinance && $till): ?>
                        <a class="btn btn-ink" href="<?= e(url('admin/payouts?tab=drawer')) ?>"><?= admin_icon('cash') ?> Count drawer</a>
                    <?php elseif (Auth::can('pos.use') && feature('pos')): ?>
                        <a class="btn btn-ink" href="<?= e(url('admin/pos')) ?>"><?= admin_icon('cash') ?> <?= $till ? 'Open register' : 'Open till' ?></a>
                    <?php endif; ?>
                    <?php if ($canFinance): ?>
                        <a class="btn btn-ghost" href="<?= e(url('admin/payouts?tab=tenders')) ?>">Tenders</a>
                    <?php else: ?>
                        <a class="btn btn-ghost" href="<?= e(url('admin/orders?channel=pos')) ?>">Receipts</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if (Auth::can('pos.use') && feature('pos')): ?>
                <div class="today-parked">
                    <h3>Parked tickets</h3>
                    <?php if (empty($dash['parked_tickets'])): ?>
                        <p class="muted">No parked tickets.</p>
                    <?php else: ?>
                        <ul>
                            <?php foreach (array_slice($dash['parked_tickets'], 0, 3) as $ticket): ?>
                                <li>
                                    <a href="<?= e(url('admin/pos?resume=' . (int) $ticket['id'])) ?>">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M9 5v14M15 5v14"/></svg>
                                        <span><strong><?= e($ticket['ticket_no']) ?></strong> · <?= e($ticket['name']) ?></span>
                                        <b><?= e(money((int) $ticket['total'])) ?></b>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if (count($dash['parked_tickets']) > 3): ?>
                            <a class="text-link" href="<?= e(url('admin/orders?tab=parked')) ?>">All parked tickets</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </article>
    </section>

    <section class="today-lists">
        <article class="dash-card">
            <div class="dash-card-head">
                <div>
                    <h2>Best sellers today</h2>
                    <p class="muted">By units sold</p>
                </div>
                <?php if (Auth::can('products.manage')): ?>
                    <a class="text-link" href="<?= e(url('admin/products')) ?>">All products</a>
                <?php endif; ?>
            </div>
            <?php if (empty($dash['best_sellers'])): ?>
                <?php admin_partial('empty-state', ['empty_text' => 'No paid sales yet today.']); ?>
            <?php else: ?>
                <?php $bestMax = max(1, ...array_map(static fn ($row) => (int) $row['qty'], $dash['best_sellers'])); ?>
                <ul class="seller-list">
                    <?php foreach ($dash['best_sellers'] as $product): ?>
                        <li>
                            <?php if (!empty($product['image'])): ?>
                                <img src="<?= e(uploaded((string) $product['image'])) ?>" alt="">
                            <?php else: ?>
                                <span class="product-fallback"></span>
                            <?php endif; ?>
                            <div>
                                <strong><?= e((string) $product['name']) ?></strong>
                                <small><?= e(money((int) ($product['price'] ?? 0))) ?> · <?= (int) $product['qty'] ?> sold</small>
                            </div>
                            <span class="seller-bar"><i style="width:<?= (int) round(((int) $product['qty'] / $bestMax) * 100) ?>%"></i></span>
                            <b><?= (int) $product['qty'] ?></b>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>

        <article class="dash-card">
            <div class="dash-card-head">
                <div>
                    <h2>Latest receipts</h2>
                    <p class="muted">Newest orders first</p>
                </div>
                <?php if (Auth::can('orders.manage')): ?>
                    <a class="text-link" href="<?= e(url('admin/orders')) ?>">All receipts</a>
                <?php endif; ?>
            </div>
            <?php if (empty($dash['receipts'])): ?>
                <?php admin_partial('empty-state', ['empty_text' => 'No orders yet.']); ?>
            <?php else: ?>
                <ul class="receipt-list">
                    <?php foreach ($dash['receipts'] as $order): ?>
                        <li>
                            <span class="receipt-avatar"><?= e(strtoupper(substr((string) $order['customer_name'], 0, 2))) ?></span>
                            <div>
                                <strong><a href="<?= e(url('admin/orders/' . $order['id'])) ?>"><?= e((string) $order['customer_name']) ?></a></strong>
                                <small><?= e(date('g:i A', strtotime((string) $order['created_at']))) ?> · #<?= (int) $order['id'] ?> · <?= e(($order['channel'] ?? 'online') === 'pos' ? 'Register' : 'Online') ?></small>
                            </div>
                            <b><?= e(money((int) $order['total'])) ?></b>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>

        <article class="dash-card">
            <div class="dash-card-head">
                <div>
                    <h2>Team</h2>
                    <p class="muted">People who can run the shop</p>
                </div>
                <?php if (Auth::can('users.manage')): ?>
                    <a class="text-link" href="<?= e(url('admin/users')) ?>">Manage</a>
                <?php endif; ?>
            </div>
            <?php if (empty($dash['staff'])): ?>
                <?php admin_partial('empty-state', ['empty_text' => 'No team members yet.']); ?>
            <?php else: ?>
                <ul class="staff-list">
                    <?php foreach ($dash['staff'] as $member): ?>
                        <li>
                            <span class="receipt-avatar"><?= e(strtoupper(substr((string) (($member['full_name'] ?? '') ?: $member['username']), 0, 2))) ?></span>
                            <div>
                                <strong><?= e((string) (($member['full_name'] ?? '') ?: $member['username'])) ?></strong>
                                <small><?= e(ucfirst((string) ($member['role'] ?? 'staff'))) ?></small>
                            </div>
                            <span class="staff-bar"><i></i></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>
    </section>

    <section class="dash-card running-low">
        <div class="dash-card-head">
            <div>
                <h2>Running low</h2>
                <p class="muted">At or under the reorder point</p>
            </div>
            <?php if (Auth::can('inventory.manage')): ?>
                <a class="text-link" href="<?= e(url('admin/inventory')) ?>">Stock</a>
            <?php endif; ?>
        </div>
        <?php if (empty($dash['low_stock'])): ?>
            <?php admin_partial('empty-state', ['empty_text' => 'Stock levels look healthy.']); ?>
        <?php else: ?>
            <ul class="low-grid">
                <?php foreach ($dash['low_stock'] as $row): ?>
                    <li>
                        <span class="product-fallback"></span>
                        <div>
                            <strong><?= e((string) $row['name']) ?></strong>
                            <small><?= e((string) ($row['category_name'] ?? '')) ?></small>
                        </div>
                        <em class="<?= e(stock_class((int) $row['stock'])) ?>"><?= (int) $row['stock'] ?> left</em>
                        <?php if (Auth::can('inventory.manage')): ?>
                            <a class="btn btn-ghost" href="<?= e(url('admin/inventory')) ?>">Restock</a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<script>
(function () {
    const chart = document.querySelector('[data-today-chart]');
    if (!chart) return;
    chart.querySelectorAll('[data-hour-metric]').forEach((button) => {
        button.addEventListener('click', () => {
            const metric = button.dataset.hourMetric;
            chart.querySelectorAll('[data-hour-metric]').forEach((other) => {
                other.setAttribute('aria-pressed', String(other === button));
            });
            chart.querySelectorAll('[data-hour-panel]').forEach((panel) => {
                panel.hidden = panel.dataset.hourPanel !== metric;
            });
        });
    });
})();
</script>
