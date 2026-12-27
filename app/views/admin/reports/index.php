<?php
$insight = $insight ?? [];
$tab = $tab ?? 'sales';
$range = $range ?? '7d';
$sort = in_array($sort ?? 'revenue', ['revenue', 'sold', 'name'], true) ? $sort : 'revenue';
$q = (string) ($q ?? '');
$kpis = $insight['kpis'] ?? [];
$series = $insight['series'] ?? [];
$previous = $insight['previous'] ?? [];
$categories = $insight['categories'] ?? [];
$weekday = $insight['weekday'] ?? [];
$products = $insight['products'] ?? [];
$hours = $insight['hours'] ?? [];
$hourOrders = $insight['hour_orders'] ?? [];
$best = $insight['best_day'] ?? null;
$lead = $insight['lead_weekday'] ?? ['label' => 'Sunday', 'short' => 'Sun', 'share' => 0];

$query = static function (array $overrides) use ($tab, $range, $sort, $q): string {
    $params = array_filter([
        'tab' => $tab,
        'range' => $range,
        'sort' => $sort !== 'revenue' ? $sort : '',
        'q' => $q,
    ], static fn ($value) => $value !== '' && $value !== null);
    foreach ($overrides as $key => $value) {
        if ($value === '' || $value === null) {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }
    $qs = http_build_query($params);
    return 'admin/reports' . ($qs !== '' ? '?' . $qs : '');
};

$compact = static function (int $amount): string {
    $symbol = (string) setting('currency_symbol', 'MK');
    if ($amount >= 1000) {
        $k = $amount / 1000;
        $label = rtrim(rtrim(number_format($k, 1, '.', ''), '0'), '.');
        return $symbol . ' ' . $label . 'k';
    }
    return $symbol . ' ' . number_format($amount, 0, '.', ',');
};

$sparkPath = static function (array $values): string {
    $values = array_values($values);
    if (!$values) {
        return '';
    }
    $max = max(1, ...$values);
    $count = count($values);
    $points = [];
    foreach ($values as $i => $value) {
        $x = $count === 1 ? 0 : ($i / ($count - 1)) * 72;
        $y = 22 - (((int) $value / $max) * 16);
        $points[] = round($x, 1) . ',' . round($y, 1);
    }
    return implode(' ', $points);
};

$smooth = static function (array $pts): string {
    if (count($pts) < 2) {
        return $pts ? 'M ' . $pts[0][0] . ' ' . $pts[0][1] : '';
    }
    $d = 'M ' . $pts[0][0] . ' ' . $pts[0][1];
    $last = count($pts) - 1;
    for ($i = 0; $i < $last; $i++) {
        $p0 = $pts[$i === 0 ? 0 : $i - 1];
        $p1 = $pts[$i];
        $p2 = $pts[$i + 1];
        $p3 = $pts[$i + 2] ?? $p2;
        $c1x = $p1[0] + ($p2[0] - $p0[0]) / 6;
        $c1y = $p1[1] + ($p2[1] - $p0[1]) / 6;
        $c2x = $p2[0] - ($p3[0] - $p1[0]) / 6;
        $c2y = $p2[1] - ($p3[1] - $p1[1]) / 6;
        $d .= ' C ' . round($c1x, 1) . ' ' . round($c1y, 1) . ', ' . round($c2x, 1) . ' ' . round($c2y, 1) . ', ' . $p2[0] . ' ' . $p2[1];
    }
    return $d;
};

if ($sort === 'sold') {
    usort($products, static fn ($a, $b) => $b['sold'] <=> $a['sold'] ?: strcasecmp($a['name'], $b['name']));
} elseif ($sort === 'name') {
    usort($products, static fn ($a, $b) => strcasecmp($a['name'], $b['name']));
}

$chartW = 640;
$chartH = 240;
$padL = 48;
$padR = 16;
$padT = 16;
$padB = 28;
$max = 1;
foreach (array_merge($series, $previous) as $point) {
    $max = max($max, (int) ($point['value'] ?? 0));
}
$nice = (int) (ceil($max / 4 / 1000) * 1000);
if ($nice < 4) {
    $nice = max(4, $max);
}
$yMax = max($nice, $max);
$count = max(count($series), 2);
$step = ($chartW - $padL - $padR) / ($count - 1);
$toPts = static function (array $rows) use ($padL, $padT, $padB, $chartH, $step, $yMax): array {
    $pts = [];
    foreach ($rows as $i => $row) {
        $x = round($padL + ($i * $step), 1);
        $y = round($chartH - $padB - (((int) $row['value'] / max(1, $yMax)) * ($chartH - $padT - $padB)), 1);
        $pts[] = [$x, $y, $row];
    }
    return $pts;
};
$curPts = $toPts($series);
$prevPts = $toPts($previous);
$curPath = $smooth($curPts);
$prevPath = $smooth($prevPts);
$areaPath = $curPath;
if ($curPts) {
    $areaPath .= ' L ' . $curPts[count($curPts) - 1][0] . ' ' . ($chartH - $padB) . ' L ' . $curPts[0][0] . ' ' . ($chartH - $padB) . ' Z';
}

$weekMax = 1;
foreach ($weekday as $day) {
    $weekMax = max($weekMax, (int) $day['value']);
}
$hourMax = 1;
foreach (array_merge($hours, $hourOrders) as $point) {
    $hourMax = max($hourMax, (int) ($point['value'] ?? 0));
}
$exportType = $tab === 'products' ? 'product' : 'revenue';
$exportHref = url('admin/reports/export?type=' . $exportType . '&range=' . urlencode($range) . '&from=' . urlencode((string) ($insight['from'] ?? '')) . '&to=' . urlencode((string) ($insight['to'] ?? '')));
?>
<div class="board-page insights-page">
    <header class="board-hero">
        <div>
            <h1>Insights</h1>
            <p><?= e((string) ($insight['summary'] ?? '')) ?></p>
        </div>
        <div class="board-hero-actions">
            <div class="top-pop">
                <button class="btn btn-ghost board-ghost" type="button" data-pop="exports"><?= admin_icon('inventory') ?> Past exports</button>
                <div class="pop-panel pop-exports" data-pop-panel="exports" hidden>
                    <a href="<?= e(url('admin/reports/export?type=revenue&range=' . urlencode($range))) ?>">Net sales CSV</a>
                    <a href="<?= e(url('admin/reports/export?type=product&range=' . urlencode($range))) ?>">Products CSV</a>
                    <a href="<?= e(url('admin/reports/export?type=category&range=' . urlencode($range))) ?>">Categories CSV</a>
                </div>
            </div>
            <a class="btn btn-terracotta board-export" href="<?= e($exportHref) ?>"><?= admin_icon('print') ?> Export this view</a>
        </div>
    </header>

    <nav class="board-tabs">
        <a href="<?= e(url($query(['tab' => 'sales']))) ?>" class="<?= $tab === 'sales' ? 'is-active' : '' ?>">Sales</a>
        <a href="<?= e(url($query(['tab' => 'products']))) ?>" class="<?= $tab === 'products' ? 'is-active' : '' ?>">Products</a>
        <a href="<?= e(url($query(['tab' => 'hours']))) ?>" class="<?= $tab === 'hours' ? 'is-active' : '' ?>">Busy hours</a>
    </nav>

    <?php if ($tab === 'sales'): ?>
        <div class="board-range">
            <div class="range-pills">
                <a href="<?= e(url($query(['range' => '7d']))) ?>" class="<?= $range === '7d' ? 'is-active' : '' ?>">7 days</a>
                <a href="<?= e(url($query(['range' => '30d']))) ?>" class="<?= $range === '30d' ? 'is-active' : '' ?>">30 days</a>
                <a href="<?= e(url($query(['range' => '6w']))) ?>" class="<?= $range === '6w' ? 'is-active' : '' ?>">6 weeks</a>
            </div>
            <p><?= e((string) ($insight['period_label'] ?? '')) ?></p>
        </div>

        <section class="insight-kpis">
            <?php $kpiIcons = ['net' => 'trend', 'sales' => 'orders', 'basket' => 'bag', 'refunds' => 'undo']; ?>
            <?php foreach ($kpis as $kpi): ?>
                <?php $delta = $kpi['delta'] ?? ['up' => true, 'label' => '0%']; ?>
                <article class="insight-kpi tone-<?= e((string) $kpi['tone']) ?>">
                    <span class="kpi-label"><?= admin_icon($kpiIcons[$kpi['key'] ?? ''] ?? 'reports') ?><?= e((string) $kpi['label']) ?></span>
                    <strong><?= e((string) $kpi['value']) ?></strong>
                    <div class="kpi-delta-row">
                        <small class="kpi-delta-pill <?= !empty($delta['up']) ? 'is-up' : 'is-down' ?>"><?= !empty($delta['up']) ? '↑' : '↓' ?> <?= e(ltrim((string) $delta['label'], '+-')) ?></small>
                        <em>vs the range before</em>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="insight-split">
            <article class="board-card insight-chart-card">
                <div class="board-card-head">
                    <div>
                        <h2>Net sales by day</h2>
                        <p>
                            <?php if ($best && (int) $best['value'] > 0): ?>
                                Best day <?= e(date('D, M j', strtotime((string) $best['date']))) ?> at <?= e(money((int) $best['value'])) ?> · dashed line is the range before
                            <?php else: ?>
                                No paid sales in this range yet · dashed line is the range before
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div class="insight-line" data-chart>
                    <svg viewBox="0 0 <?= $chartW ?> <?= $chartH ?>" role="img" aria-label="Net sales by day">
                        <defs>
                            <linearGradient id="insightFill" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" style="stop-color:var(--ad-highlight)" stop-opacity="0.28"/>
                                <stop offset="100%" style="stop-color:var(--ad-highlight)" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <?php for ($g = 0; $g <= 4; $g++): ?>
                            <?php
                            $y = $padT + $g * (($chartH - $padT - $padB) / 4);
                            $tick = (int) round($yMax * (1 - $g / 4));
                            ?>
                            <line x1="<?= $padL ?>" y1="<?= $y ?>" x2="<?= $chartW - $padR ?>" y2="<?= $y ?>" style="stroke:var(--ad-wash-3, #efe8de)" />
                            <text x="<?= $padL - 8 ?>" y="<?= $y + 4 ?>" text-anchor="end" fill="#b0a79c" font-size="11"><?= e($compact($tick)) ?></text>
                        <?php endfor; ?>
                        <?php if ($areaPath): ?><path d="<?= e($areaPath) ?>" fill="url(#insightFill)" /><?php endif; ?>
                        <?php if ($prevPath): ?><path d="<?= e($prevPath) ?>" fill="none" style="stroke:var(--ad-line, #d7cfc4)" stroke-width="2" stroke-dasharray="5 5" /><?php endif; ?>
                        <?php if ($curPath): ?><path d="<?= e($curPath) ?>" fill="none" style="stroke:var(--ad-highlight)" stroke-width="2.4" /><?php endif; ?>
                        <?php foreach ($curPts as $i => $pt): ?>
                            <?php if ($i === 0 || $i === count($curPts) - 1 || $i % max(1, (int) floor(count($curPts) / 6)) === 0): ?>
                                <text x="<?= $pt[0] ?>" y="<?= $chartH - 8 ?>" text-anchor="middle" fill="#b0a79c" font-size="11"><?= e((string) $pt[2]['label']) ?></text>
                            <?php endif; ?>
                            <circle cx="<?= $pt[0] ?>" cy="<?= $pt[1] ?>" r="8" fill="transparent" data-point="<?= e($pt[2]['label'] . ': ' . money((int) $pt[2]['value'])) ?>" data-chart-tip="<?= e(json_encode([
                                'value' => $compact((int) $pt[2]['value']),
                                'label' => (string) $pt[2]['label'],
                                'details' => isset($previous[$i]) ? [($range === '7d' ? 'Week before: ' : 'Previous range: ') . $compact((int) ($previous[$i]['value'] ?? 0))] : [],
                            ])) ?>"></circle>
                        <?php endforeach; ?>
                    </svg>
                    <div class="chart-tip"></div>
                    <div class="insight-legend">
                        <span><i class="is-now"></i> All categories</span>
                        <span><i class="is-prev"></i> Same days, a range earlier</span>
                    </div>
                </div>
            </article>

            <article class="board-card insight-cats">
                <div class="board-card-head">
                    <div>
                        <h2>Sales by category</h2>
                        <p>Net of tax and refunds · tap one to chart it</p>
                    </div>
                </div>
                <?php if (!$categories): ?>
                    <p class="muted">No category sales in this range.</p>
                <?php else: ?>
                    <div class="cat-stack" data-cat-stack>
                        <?php foreach ($categories as $category): ?>
                            <button type="button" class="cat-stack-seg" data-cat-filter="<?= e((string) $category['name']) ?>" style="width:<?= max(4, (float) $category['pct']) ?>%;background:<?= e((string) $category['color']) ?>" aria-label="<?= e((string) $category['name']) ?>" data-chart-tip="<?= e(json_encode(['value' => money((int) $category['amount']), 'label' => (string) $category['name'], 'details' => [$category['pct'] . '%']])) ?>"></button>
                        <?php endforeach; ?>
                    </div>
                    <ul class="cat-list">
                        <?php foreach ($categories as $category): ?>
                            <li>
                                <button type="button" data-cat-filter="<?= e((string) $category['name']) ?>">
                                    <i style="background:<?= e((string) $category['color']) ?>"></i>
                                    <span><?= e((string) $category['name']) ?></span>
                                    <b><?= e(money((int) $category['amount'])) ?></b>
                                    <em><?= e((string) $category['pct']) ?>%</em>
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
        </section>

        <article class="board-card insight-week">
            <div class="board-card-head">
                <div>
                    <h2>Average by weekday</h2>
                    <p>Completed days · <?= e((string) $lead['label']) ?> lead at <?= e(money((int) ($lead['value'] ?? 0))) ?></p>
                </div>
            </div>
            <div class="week-bars">
                <?php foreach ($weekday as $day): ?>
                    <?php $h = $weekMax > 0 ? max(8, (int) round(((int) $day['value'] / $weekMax) * 140)) : 8; ?>
                    <div class="week-col<?= (int) $day['value'] === (int) ($lead['value'] ?? -1) && (int) $day['value'] > 0 ? ' is-lead' : '' ?>" data-chart-tip="<?= e(json_encode(['value' => money((int) $day['value']), 'label' => (string) ($day['label'] ?? $day['short']), 'details' => ['Average sales']])) ?>">
                        <b style="height:<?= $h ?>px"></b>
                        <span><?= e((string) $day['short']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>
    <?php elseif ($tab === 'products'): ?>
        <article class="board-card insight-products">
            <div class="board-card-head insight-products-head">
                <div>
                    <h2>Every product</h2>
                    <p><?= e(money((int) array_sum(array_column($products, 'revenue')))) ?> in the range · sold, revenue, margin and stock for every product</p>
                </div>
            </div>
            <div class="insight-product-tools">
                <label class="board-search">
                    <?= admin_icon('search') ?>
                    <input type="search" value="<?= e($q) ?>" placeholder="Find a product, SKU or category" data-insight-search>
                </label>
                <div class="range-pills">
                    <a href="<?= e(url($query(['range' => '7d']))) ?>" class="<?= $range === '7d' ? 'is-active' : '' ?>">7 days</a>
                    <a href="<?= e(url($query(['range' => '30d']))) ?>" class="<?= $range === '30d' ? 'is-active' : '' ?>">30 days</a>
                    <a href="<?= e(url($query(['range' => '6w']))) ?>" class="<?= $range === '6w' ? 'is-active' : '' ?>">6 weeks</a>
                </div>
            </div>
            <table class="insight-table" data-insight-table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="num">Sold</th>
                        <th class="num"><a href="<?= e(url($query(['sort' => $sort === 'revenue' ? 'sold' : 'revenue']))) ?>">Revenue <?= $sort === 'revenue' ? '▾' : '' ?></a></th>
                        <th class="num">Margin</th>
                        <th class="num">Stock</th>
                        <th>Last 14 days</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$products): ?>
                        <tr><td colspan="6" class="empty">No products yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($products as $product): ?>
                        <tr data-search="<?= e(strtolower($product['name'] . ' ' . $product['sku'] . ' ' . $product['category_name'])) ?>">
                            <td>
                                <a class="insight-product" href="<?= e(url('admin/products/' . $product['id'] . '/edit')) ?>">
                                    <?php if ($product['image'] !== ''): ?>
                                        <img src="<?= e(uploaded($product['image'])) ?>" alt="">
                                    <?php else: ?>
                                        <span class="insight-thumb"><?= admin_icon('bag') ?></span>
                                    <?php endif; ?>
                                    <span>
                                        <b><?= e($product['name']) ?></b>
                                        <small><?= e(($product['sku'] !== '' ? $product['sku'] : 'No SKU') . ' · ' . ($product['category_name'] !== '' ? $product['category_name'] : 'Uncategorised')) ?></small>
                                    </span>
                                </a>
                            </td>
                            <td class="num"><?= (int) $product['sold'] ?></td>
                            <td class="num"><?= e(money((int) $product['revenue'])) ?></td>
                            <td class="num">
                                <?php if ($product['margin'] === null): ?>
                                    <span class="margin-pill is-muted">—</span>
                                <?php else: ?>
                                    <span class="margin-pill<?= (int) $product['margin'] < 40 ? ' is-low' : '' ?>"><?= (int) $product['margin'] ?>%</span>
                                <?php endif; ?>
                            </td>
                            <td class="num"><span class="stock-pill is-<?= e($product['stock_tone']) ?>"><?= e($product['stock_label']) ?></span></td>
                            <td>
                                <svg class="spark-line" viewBox="0 0 72 24" aria-hidden="true"><polyline points="<?= e($sparkPath($product['spark'])) ?>" /></svg>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </article>
    <?php else: ?>
        <div class="board-range">
            <div class="range-pills">
                <a href="<?= e(url($query(['range' => '7d']))) ?>" class="<?= $range === '7d' ? 'is-active' : '' ?>">7 days</a>
                <a href="<?= e(url($query(['range' => '30d']))) ?>" class="<?= $range === '30d' ? 'is-active' : '' ?>">30 days</a>
                <a href="<?= e(url($query(['range' => '6w']))) ?>" class="<?= $range === '6w' ? 'is-active' : '' ?>">6 weeks</a>
            </div>
            <p><?= e((string) ($insight['period_label'] ?? '')) ?></p>
        </div>
        <article class="board-card">
            <div class="board-card-head">
                <div>
                    <h2>Busy hours</h2>
                    <p>Paid sales across the selected range, from 8am to 8pm.</p>
                </div>
            </div>
            <div class="hour-chart insight-hours">
                <?php foreach ($hours as $i => $point): ?>
                    <?php
                    $rev = (int) $point['value'];
                    $orders = (int) ($hourOrders[$i]['value'] ?? 0);
                    $h = $hourMax > 0 ? max(6, (int) round(($rev / $hourMax) * 140)) : 6;
                    ?>
                    <div class="hour-col" data-chart-tip="<?= e(json_encode(['value' => money($rev), 'label' => (string) $point['label'], 'details' => [$orders . ($orders === 1 ? ' sale' : ' sales')]])) ?>">
                        <div class="hour-bars">
                            <b style="height:<?= $h ?>px"></b>
                        </div>
                        <span><?= e((string) $point['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>
    <?php endif; ?>
</div>
