<?php
$tab = $tab ?? 'overview';
$series = $tenders['series'] ?? [];
$total = max(1, (int) ($tenders['total'] ?? 0));
$share = static fn (int $amount): int => (int) round(($amount / $total) * 100);
$salesLabel = static fn (int $n): string => $n . ' ' . ($n === 1 ? 'sale' : 'sales');
$customDates = in_array($tab, ['overview', 'movements'], true) && isset($_GET['from'], $_GET['to']);
$link = static function (array $overrides = []) use ($tab, $range, $move, $category_filter, $from, $to, $customDates): string {
    $params = ['tab' => $tab, 'range' => $range];
    if ($move !== '') $params['move'] = $move;
    if ($category_filter) $params['category'] = $category_filter;
    if ($customDates) {
        $params['from'] = $from;
        $params['to'] = $to;
    }
    foreach ($overrides as $key => $value) {
        if ($value === '' || $value === null) unset($params[$key]);
        else $params[$key] = $value;
    }
    return url('admin/payouts?' . http_build_query($params));
};
$rangeLink = static fn (string $r): string => $link(['range' => $r, 'from' => '', 'to' => '']);
$rangeNames = ['today' => 'Today', '7d' => '7 days', '30d' => '30 days', 'all' => 'All time'];
$rangeText = $customDates ? date('M j', strtotime($from)) . ' – ' . date('M j', strtotime($to)) : ($rangeNames[$range] ?? '7 days');
$period = $range === 'today' ? 'today' : ($range === '30d' ? 'in the last 30 days' : 'in the last 7 days');
$local = static function (?string $value): DateTimeImmutable {
    return (new DateTimeImmutable($value ?: 'now', new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(date_default_timezone_get()));
};
$when = static function (?string $value) use ($local): string {
    $d = $local($value);
    $day = $d->format('Y-m-d');
    if ($day === date('Y-m-d')) return $d->format('g:i A');
    if ($day === date('Y-m-d', strtotime('-1 day'))) return 'Yesterday, ' . $d->format('g:i A');
    return $d->format('M j, g:i A');
};
$person = static fn (array $row): string => (string) (($row['full_name'] ?? '') ?: (($row['username'] ?? '') ?: 'Staff'));
$signed = static fn (int $n): string => ($n < 0 ? '−' : ($n > 0 ? '+' : '')) . money(abs($n));
$compact = static function (int $n): string {
    $symbol = (string) setting('currency_symbol', 'MK');
    if (abs($n) >= 1000000) return $symbol . ' ' . rtrim(rtrim(number_format($n / 1000000, 1, '.', ''), '0'), '.') . 'm';
    if (abs($n) >= 1000) return $symbol . ' ' . rtrim(rtrim(number_format($n / 1000, 1, '.', ''), '0'), '.') . 'k';
    return $symbol . ' ' . $n;
};
$icons = [
    'wallet' => '<path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H19v3M4 7.5V18a2 2 0 0 0 2 2h14V8H6.5A2.5 2.5 0 0 1 4 7.5Z"/><path d="M16 13.5h.01"/>',
    'card' => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/>',
    'cash' => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9h.01M18 15h.01"/>',
    'gift' => '<rect x="4" y="9" width="16" height="11" rx="1.5"/><path d="M3 9h18M12 9v11M12 9C10 4 6 5 7 8c.4 1 5 1 5 1Zm0 0c2-5 6-4 5-1-.4 1-5 1-5 1Z"/>',
    'mobile' => '<rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/>',
    'clear' => '<path d="M4 12a8 8 0 1 0 2.4-5.7L4 8.5"/><path d="M4 4v4.5h4.5"/>',
    'check' => '<path d="m5 12 4.5 4.5L19 7"/>',
];
$icon = static fn (string $name): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? $icons['wallet']) . '</svg>';

$methodName = static fn (string $m): string => match ($m) {
    'card' => 'Card',
    'cash' => 'Cash',
    'mobile' => 'Mobile money',
    'gift' => 'Gift card',
    'split' => 'Split',
    'sandbox' => 'Online',
    'bank' => 'Bank',
    'other' => 'Other tenders',
    default => ucfirst(str_replace('_', ' ', $m)),
};
$methodColor = static fn (string $m): string => match ($m) {
    'card' => 'var(--po-primary)',
    'cash' => 'var(--po-green)',
    'gift', 'mobile' => 'var(--po-blue)',
    default => 'var(--po-gold)',
};
$methodIcon = static fn (string $m): string => match ($m) {
    'card' => 'card',
    'cash' => 'cash',
    'gift' => 'gift',
    'mobile' => 'mobile',
    default => 'wallet',
};

$mix = $tenders['mix'] ?? [];
usort($mix, static fn ($a, $b) => $b['amount'] <=> $a['amount']);
$salesCount = array_sum(array_column($mix, 'sales'));
$byMethod = [];
foreach ($mix as $row) {
    $m = $row['method'];
    if (!isset($byMethod[$m])) $byMethod[$m] = ['method' => $m, 'amount' => 0, 'sales' => 0, 'refunded' => 0];
    foreach (['amount', 'sales', 'refunded'] as $k) $byMethod[$m][$k] += (int) $row[$k];
}
$remaining = array_values(array_filter(array_keys($byMethod), static fn ($m) => !in_array($m, ['card', 'cash'], true)));
$fourthMethods = $remaining ?: ['mobile'];
$fourthKey = count($fourthMethods) === 1 ? $fourthMethods[0] : 'other';

$spark = static function (array $values): string {
    $values = array_values($values);
    if (!$values) return '';
    $max = max(1, max($values));
    $pts = [];
    foreach ($values as $i => $v) {
        $x = count($values) === 1 ? 0 : 2 + $i / (count($values) - 1) * 96;
        $y = 27 - ($v / $max) * 23;
        $pts[] = round($x, 1) . ',' . round($y, 1);
    }
    return implode(' ', $pts);
};
$timelineValues = static function (?array $methods) use ($timeline): array {
    return array_map(static function (array $point) use ($methods): int {
        if ($methods === null) return array_sum($point);
        $sum = 0;
        foreach ($methods as $m) $sum += (int) ($point[$m] ?? 0);
        return $sum;
    }, $timeline);
};
$group = static function (array $methods) use ($byMethod): array {
    $out = ['amount' => 0, 'sales' => 0];
    foreach ($methods as $m) {
        $out['amount'] += (int) ($byMethod[$m]['amount'] ?? 0);
        $out['sales'] += (int) ($byMethod[$m]['sales'] ?? 0);
    }
    return $out;
};
$kpiCards = [
    ['label' => 'All tenders', 'tone' => 'peach', 'icon' => 'wallet', 'amount' => (int) $tenders['total'], 'detail' => $salesLabel($salesCount), 'values' => $timelineValues(null)],
];
foreach ([['card'], ['cash'], $fourthMethods] as $i => $methods) {
    $key = $i === 2 ? $fourthKey : $methods[0];
    $g = $group($methods);
    $kpiCards[] = [
        'label' => $methodName($key),
        'tone' => ['blue', 'green', 'cream'][$i],
        'icon' => $methodIcon($key),
        'amount' => $g['amount'],
        'detail' => $share($g['amount']) . '% · ' . $salesLabel($g['sales']),
        'values' => $timelineValues($methods),
    ];
}

$today = $today_tenders ?? $tenders;
$todaySales = array_sum(array_column($today['mix'] ?? [], 'sales'));
$pendingDeposits = count(array_filter($deposits, static fn ($d) => $d['status'] !== 'banked'));
$float = (int) ($session['opening_float'] ?? 0);
$till = $session ? 'Till ' . (int) $session['id'] : 'Till';
$lastCount = $counts[0] ?? null;
$currency = (string) setting('currency_symbol', 'MK');
?>
<div class="board-page payouts-page po-page">
    <header class="board-hero">
        <div>
            <h1>Payouts</h1>
            <p>
                <?php if ($tab === 'tenders'): ?>
                    <?= e(money((int) $today['total'])) ?> taken today · <?= (int) round(((int) $today['card'] / max(1, (int) $today['total'])) * 100) ?>% of it on card · <?= e($salesLabel($todaySales)) ?>
                <?php elseif ($tab === 'drawer'): ?>
                    <?php if ($session): ?>
                        <?= e($till) ?> should hold <strong><?= e(money((int) $expected)) ?></strong> ·
                        <?= $lastCount ? 'last counted ' . e($when($lastCount['created_at'])) . ' by ' . e($person($lastCount)) : 'not counted yet' ?>
                    <?php else: ?>
                        The till is closed. Open the till to move or count cash.
                    <?php endif; ?>
                <?php elseif ($tab === 'movements'): ?>
                    Record cash paid into and out of the shop, organised by category.
                <?php elseif ($tab === 'deposits'): ?>
                    <?= $pendingDeposits ?> <?= $pendingDeposits === 1 ? 'deposit' : 'deposits' ?> waiting to be banked.
                <?php else: ?>
                    <?= e(money((int) $finance['revenue'])) ?> revenue · <?= e(money((int) $finance['expenses'])) ?> paid out · <?= e($salesLabel((int) $finance['orders'])) ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="board-hero-actions">
            <?php if ($tab === 'drawer' || $tab === 'movements'): ?>
                <?php if ($tab === 'movements'): ?>
                    <button class="btn btn-ghost board-ghost" type="button" data-category-open><?= $icon('wallet') ?> Add category</button>
                <?php endif; ?>
                <button class="btn btn-ghost board-ghost" type="button" data-pay-open="in"><span aria-hidden="true">+</span> Pay in</button>
                <button class="btn btn-terracotta board-export" type="button" data-pay-open="out"><span aria-hidden="true">−</span> Pay out</button>
            <?php elseif ($tab === 'deposits'): ?>
                <button class="btn btn-terracotta board-export" type="button" data-deposit-open><?= $icon('wallet') ?> New deposit</button>
            <?php else: ?>
                <?php if ($tab === 'overview'): ?>
                    <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/finance/export?from=' . urlencode($from) . '&to=' . urlencode($to))) ?>">Export pay outs</a>
                <?php endif; ?>
                <a class="btn btn-terracotta board-export" href="<?= e(url('admin/payouts?tab=drawer')) ?>"><?= $icon('wallet') ?> Count the drawer</a>
            <?php endif; ?>
        </div>
    </header>

    <nav class="board-tabs" aria-label="Payouts sections">
        <?php foreach (['overview' => 'Overview', 'tenders' => 'Tenders', 'drawer' => 'Cash drawer', 'deposits' => 'Deposits', 'movements' => 'Pay in, pay out'] as $key => $label): ?>
            <a href="<?= e(url('admin/payouts?tab=' . $key)) ?>" class="<?= $tab === $key ? 'is-active' : '' ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>>
                <?= e($label) ?><?php if ($key === 'deposits' && $pendingDeposits): ?><b><?= $pendingDeposits ?></b><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($tab === 'tenders'): ?>
        <div class="board-range po-range">
            <div class="range-pills">
                <?php foreach (['today', '7d', '30d'] as $r): ?>
                    <a href="<?= e($rangeLink($r)) ?>" class="<?= $range === $r ? 'is-active' : '' ?>"><?= e($rangeNames[$r]) ?></a>
                <?php endforeach; ?>
            </div>
            <p><?= e($salesLabel($salesCount)) ?> <?= e($period) ?> &nbsp; <?= e(money((int) $tenders['refunded'])) ?> refunded</p>
        </div>

        <section class="po-kpis">
            <?php foreach ($kpiCards as $card): ?>
                <article class="po-kpi po-<?= e($card['tone']) ?>">
                    <span class="po-kpi-label"><?= $icon($card['icon']) ?><?= e($card['label']) ?></span>
                    <strong><?= e(money((int) $card['amount'])) ?></strong>
                    <div class="po-kpi-bottom">
                        <small><?= e($card['detail']) ?></small>
                        <svg class="po-spark" viewBox="0 0 100 30" aria-hidden="true"><polyline points="<?= e($spark($card['values'])) ?>" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" stroke-linecap="round"/></svg>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <article class="board-card">
            <div class="board-card-head"><div><h2>Tender share</h2><p>How takings were paid <?= e($period) ?>.</p></div></div>
            <?php
            $shareRows = array_values($byMethod);
            if (!$shareRows) {
                foreach (['card', 'cash', 'mobile'] as $m) $shareRows[] = ['method' => $m, 'amount' => 0, 'sales' => 0, 'refunded' => 0];
            }
            ?>
            <div class="po-share" role="img" aria-label="Share of takings by tender">
                <?php foreach ($shareRows as $row): ?>
                    <?php if ((int) $row['amount'] > 0): ?>
                        <span style="width:<?= round($row['amount'] / $total * 100, 3) ?>%;background:<?= e($methodColor($row['method'])) ?>" title="<?= e($methodName($row['method']) . ' · ' . money((int) $row['amount'])) ?>"></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <div class="po-share-list">
                <?php foreach ($shareRows as $row): ?>
                    <div class="po-share-item">
                        <i style="background:<?= e($methodColor($row['method'])) ?>"></i>
                        <div><strong><?= e($methodName($row['method'])) ?></strong><small><?= e(money((int) $row['amount'])) ?> · <?= e($salesLabel((int) $row['sales'])) ?></small></div>
                        <b><?= $share((int) $row['amount']) ?>%</b>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>

        <section class="po-tender-bottom">
            <article class="board-card">
                <div class="board-card-head"><div><h2>Card against cash</h2><p>The last 14 days · today is <?= e(date('j')) ?></p></div></div>
                <?php
                $maxBar = 1;
                foreach ($series as $point) $maxBar = max($maxBar, (int) $point['card'], (int) $point['cash']);
                $rawStep = max(1, $maxBar / 4);
                $magnitude = 10 ** floor(log10($rawStep));
                $axisStep = $magnitude;
                foreach ([1, 2, 2.5, 5, 10] as $factor) {
                    if ($factor * $magnitude >= $rawStep) {
                        $axisStep = $factor * $magnitude;
                        break;
                    }
                }
                $axisStep = max(1, (int) ceil($axisStep));
                $axisMax = $axisStep * 4;
                ?>
                <div class="po-bars-wrap">
                    <div class="po-bars">
                        <div class="po-axis" aria-hidden="true">
                            <?php for ($g = 4; $g >= 0; $g--): ?>
                                <div style="bottom:<?= $g * 25 ?>%"><span><?= e($compact($g * $axisStep)) ?></span></div>
                            <?php endfor; ?>
                        </div>
                        <div class="po-bar-groups">
                            <?php foreach ($series as $i => $point): ?>
                                <div class="po-bar-group<?= $i === count($series) - 1 ? ' is-today' : '' ?>" data-chart-tip="<?= e(json_encode([
                                    'value' => money((int) $point['card'] + (int) $point['cash']),
                                    'label' => date('D, M j', strtotime($point['day'])),
                                    'details' => ['Card: ' . money((int) $point['card']), 'Cash: ' . money((int) $point['cash'])],
                                ])) ?>">
                                    <b class="po-bar-card" style="height:<?= round($point['card'] / $axisMax * 100, 2) ?>%"></b>
                                    <b class="po-bar-cash" style="height:<?= round($point['cash'] / $axisMax * 100, 2) ?>%"></b>
                                    <span><?= e(date('j', strtotime($point['day']))) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="po-legend"><span><i style="background:var(--po-primary)"></i>Card</span><span><i style="background:var(--po-green)"></i>Cash</span></div>
            </article>

            <article class="board-card">
                <div class="board-card-head"><div><h2>Tender mix</h2><p><?= e($rangeText) ?></p></div></div>
                <div class="po-table-wrap">
                    <table class="insight-table po-table">
                        <thead><tr><th>Tender</th><th class="num">Sales</th><th class="num">Taken</th><th class="num">Average</th></tr></thead>
                        <tbody>
                            <?php foreach ($shareRows as $row): ?>
                                <tr>
                                    <td><span class="po-tender-name"><i style="background:<?= e($methodColor($row['method'])) ?>"><?= $icon($methodIcon($row['method'])) ?></i><?= e($methodName($row['method'])) ?></span></td>
                                    <td class="num"><?= (int) $row['sales'] ?></td>
                                    <td class="num"><?= e(money((int) $row['amount'])) ?></td>
                                    <td class="num po-muted"><?= e(money((int) round($row['amount'] / max(1, (int) $row['sales'])))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr><td>Total</td><td class="num"><?= $salesCount ?></td><td class="num"><?= e(money((int) $tenders['total'])) ?></td><td class="num"><?= e(money((int) round($tenders['total'] / max(1, $salesCount)))) ?></td></tr>
                        </tfoot>
                    </table>
                </div>
                <?php if (!$mix): ?><p class="po-empty">No paid sales in this range.</p><?php endif; ?>
            </article>
        </section>

    <?php elseif ($tab === 'drawer'): ?>
        <div class="po-drawer">
            <div class="po-drawer-left">
                <article class="board-card">
                    <div class="board-card-head">
                        <div><h2>Should be in the drawer</h2><p><?= $session ? e($till) . ' · opened ' . e($when($session['opened_at'])) : 'The till is closed' ?></p></div>
                        <span class="po-status <?= $session ? 'is-good' : '' ?>"><i></i><?= $session ? 'Open' : 'Closed' ?></span>
                    </div>
                    <div class="po-expected"><span>Expected</span><strong><?= e(money((int) $expected)) ?></strong></div>
                    <?php
                    $bars = [
                        ['Opening float', $float, money($float), 'float'],
                        ['Cash sales', (int) $cash_sales, '+' . money((int) $cash_sales), 'sales'],
                        ['Paid in', (int) $paid_in, '+' . money((int) $paid_in), 'in'],
                        ['Paid out', (int) $paid_out, '−' . money((int) $paid_out), 'out'],
                    ];
                    $barMax = max(1, $float, (int) $cash_sales, (int) $paid_in, (int) $paid_out);
                    ?>
                    <div class="po-drawer-bars">
                        <?php foreach ($bars as [$label, $amount, $display, $kind]): ?>
                            <div class="po-drawer-bar po-bar-<?= e($kind) ?>">
                                <span><?= e($label) ?></span>
                                <div><i style="width:<?= round($amount / $barMax * 100, 2) ?>%"></i></div>
                                <b><?= e($display) ?></b>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="po-equation"><?= e(money($float)) ?> float + <?= e(money((int) $cash_sales)) ?> cash sales + <?= e(money((int) $paid_in)) ?> in − <?= e(money((int) $paid_out)) ?> out</p>
                </article>

                <article class="board-card">
                    <div class="board-card-head"><div><h2>Counts</h2><p>Newest first · <?= count($counts) ?> <?= count($counts) === 1 ? 'count' : 'counts' ?></p></div></div>
                    <ul class="po-list po-count-list">
                        <?php if (!$counts): ?><li class="po-empty">No counts yet.</li><?php endif; ?>
                        <?php foreach ($counts as $count): ?>
                            <?php $variance = (int) $count['variance']; $name = $person($count); ?>
                            <li>
                                <span class="po-avatar"><?= e(mb_strtoupper(mb_substr($name, 0, 1))) ?></span>
                                <div class="po-list-text">
                                    <strong><?= e(money((int) $count['counted'])) ?></strong>
                                    <small><?= e($name) ?> · <?= e($when($count['created_at'])) ?> · expected <?= e(money((int) $count['expected'])) ?></small>
                                </div>
                                <span class="po-status <?= $variance === 0 ? 'is-good' : 'is-bad' ?>"><i></i><?= $variance === 0 ? 'Spot on' : e(($variance < 0 ? 'Short ' : 'Over ') . money(abs($variance))) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </article>

                <article class="board-card">
                    <div class="board-card-head">
                        <div><h2>Pay in, pay out</h2><p><?= $session ? 'This till' : 'All tills' ?> · cash in and out without a sale</p></div>
                        <div class="range-pills">
                            <a href="<?= e($link(['move' => ''])) ?>" class="<?= $move === '' ? 'is-active' : '' ?>">All</a>
                            <a href="<?= e($link(['move' => 'in'])) ?>" class="<?= $move === 'in' ? 'is-active' : '' ?>">In</a>
                            <a href="<?= e($link(['move' => 'out'])) ?>" class="<?= $move === 'out' ? 'is-active' : '' ?>">Out</a>
                        </div>
                    </div>
                    <ul class="po-list">
                        <?php if (!$movements): ?><li class="po-empty">No cash movements yet.</li><?php endif; ?>
                        <?php foreach ($movements as $row): ?>
                            <?php $isIn = $row['direction'] === 'in'; ?>
                            <li>
                                <span class="po-move-icon <?= $isIn ? 'is-in' : 'is-out' ?>"><?= $isIn ? '+' : '−' ?></span>
                                <div class="po-list-text">
                                    <strong><?= e($row['note'] ?: ($isIn ? 'Pay in' : 'Pay out')) ?></strong>
                                    <small><?= e($person($row)) ?> · <?= e($when($row['created_at'])) ?><?= !empty($row['category_name']) ? ' · ' . e($row['category_name']) : '' ?></small>
                                </div>
                                <b class="<?= $isIn ? 'po-positive' : 'po-negative' ?>"><?= e(($isIn ? '+' : '−') . money((int) $row['amount'])) ?></b>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="po-drawer-actions">
                        <button class="btn btn-ghost board-ghost" type="button" data-pay-open="in">+ Pay in</button>
                        <button class="btn po-dark" type="button" data-pay-open="out">− Pay out</button>
                    </div>
                </article>
            </div>

            <article class="board-card po-count-card" id="count-drawer">
                <div class="board-card-head">
                    <div><h2>Count the drawer</h2><p>Notes and coins, as they sit in the tray.</p></div>
                    <button type="button" class="po-clear" data-denom-clear><?= $icon('clear') ?> Clear</button>
                </div>
                <form method="post" action="<?= e(url('admin/payouts/count')) ?>" class="po-denom-form" data-denom-form data-expected="<?= (int) $expected ?>" data-currency="<?= e($currency) ?>">
                    <?= Csrf::field() ?>
                    <div class="po-denoms">
                        <?php foreach ($denoms as $denom): ?>
                            <?php $coin = $denom <= 10; ?>
                            <div class="po-denom">
                                <span class="po-denom-badge <?= $coin ? 'is-coin' : '' ?>"><?= e(number_format($denom)) ?></span>
                                <span class="po-denom-name"><?= e(money($denom)) ?> <?= $coin ? 'coins' : 'notes' ?></span>
                                <span class="po-step">
                                    <button type="button" data-denom-step="-1" aria-label="Remove one <?= e(money($denom)) ?>">−</button>
                                    <input type="number" min="0" max="100000" step="1" name="denom[<?= (int) $denom ?>]" value="0" data-denom="<?= (int) $denom ?>" aria-label="Number of <?= e(money($denom)) ?> <?= $coin ? 'coins' : 'notes' ?>">
                                    <button type="button" class="po-plus" data-denom-step="1" aria-label="Add one <?= e(money($denom)) ?>">+</button>
                                </span>
                                <span class="po-denom-qty" data-denom-qty="<?= (int) $denom ?>">0</span>
                                <span class="po-denom-total" data-denom-total="<?= (int) $denom ?>"><?= e(money(0)) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="po-count-summary">
                        <div class="po-count-totals">
                            <div><span>Counted</span><strong data-counted><?= e(money(0)) ?></strong></div>
                            <div><span>Expected</span><strong><?= e(money((int) $expected)) ?></strong></div>
                            <div><span>Variance</span><strong data-variance>—</strong></div>
                        </div>
                        <?php
                        $scale = max(100, (int) ceil(max(1, abs((int) $expected)) * 0.1 / 100) * 100);
                        ?>
                        <div class="po-variance" data-variance-scale="<?= $scale ?>">
                            <div class="po-variance-track"><i data-variance-marker style="left:0%"></i></div>
                            <div class="po-variance-labels">
                                <?php foreach ([-1, -0.5, 0, 0.5, 1] as $f): ?>
                                    <span><?= e($f == 0 ? money(0) : $signed((int) round($scale * $f))) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <button class="btn btn-terracotta po-save-count" type="submit" <?= $session ? '' : 'disabled' ?>><?= $icon('check') ?> Save count</button>
                    </div>
                </form>
            </article>
        </div>

    <?php elseif ($tab === 'overview' && $finance): ?>
        <div class="board-range po-range">
            <div class="range-pills">
                <?php foreach (['today', '7d', '30d'] as $r): ?>
                    <a href="<?= e($rangeLink($r)) ?>" class="<?= $range === $r && !$customDates ? 'is-active' : '' ?>"><?= e($rangeNames[$r]) ?></a>
                <?php endforeach; ?>
            </div>
            <form class="payout-dates" method="get" action="<?= e(url('admin/payouts')) ?>">
                <input type="hidden" name="tab" value="overview">
                <input type="date" name="from" value="<?= e($finance['from']) ?>" aria-label="From date" required>
                <input type="date" name="to" value="<?= e($finance['to']) ?>" aria-label="To date" required>
                <button class="btn btn-ghost" type="submit">Apply</button>
            </form>
        </div>
        <div class="po-kpis">
            <?php foreach ([
                ['Revenue', money((int) $finance['revenue']), $rangeText, 'peach', 'wallet'],
                ['Pay outs', money((int) $finance['expenses']), 'In this range', 'green', 'cash'],
                ['Net profit', ($finance['profit'] < 0 ? '−' : '') . money(abs((int) $finance['profit'])), 'Revenue minus pay outs', 'cream', 'card'],
                ['Average order', money((int) $finance['aov']), $salesLabel((int) $finance['orders']), 'blue', 'card'],
            ] as [$label, $value, $detail, $tone, $ic]): ?>
                <article class="po-kpi po-<?= e($tone) ?>">
                    <span class="po-kpi-label"><?= $icon($ic) ?><?= e($label) ?></span>
                    <strong><?= e($value) ?></strong>
                    <div class="po-kpi-bottom"><small><?= e($detail) ?></small></div>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="insight-split po-overview">
            <article class="board-card insight-chart-card">
                <div class="board-card-head"><div><h2>Revenue and pay outs</h2><p><?= e($rangeText) ?> · dashed line is pay outs</p></div></div>
                <?php admin_partial('payout-chart', ['finance' => $finance]); ?>
            </article>
            <article class="board-card insight-cats">
                <div class="board-card-head"><div><h2>Pay outs by category</h2><p><?= e(money((int) $finance['expenses'])) ?> paid out in this range</p></div></div>
                <?php if (!$finance['expense_slices']): ?>
                    <p class="muted">No pay outs in this range.</p>
                <?php else: ?>
                    <?php $categoryColors = ['var(--po-primary)', 'var(--po-green)', 'var(--po-blue)', 'var(--po-gold)', '#9b7bb5', '#c77d70']; ?>
                    <div class="cat-stack">
                        <?php foreach ($finance['expense_slices'] as $i => $slice): ?>
                            <span class="cat-stack-seg" style="width:<?= (float) $slice['pct'] ?>%;background:<?= $categoryColors[$i % count($categoryColors)] ?>" data-chart-tip="<?= e(json_encode(['value' => money((int) $slice['amount']), 'label' => (string) $slice['name'], 'details' => [$slice['pct'] . '%']])) ?>"></span>
                        <?php endforeach; ?>
                    </div>
                    <ul class="po-category-list">
                        <?php foreach ($finance['expense_slices'] as $i => $slice): ?>
                            <li><i style="background:<?= $categoryColors[$i % count($categoryColors)] ?>"></i><span><?= e($slice['name']) ?></span><b><?= e(money((int) $slice['amount'])) ?></b><em><?= e((string) $slice['pct']) ?>%</em></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </article>
        </div>
        <div class="po-two">
            <article class="board-card">
                <div class="board-card-head"><div><h2>Sales by channel</h2></div></div>
                <?php admin_partial('bar-list', ['bars' => $finance['by_channel'], 'bar_format' => 'money', 'empty_text' => 'No paid sales in this range.']); ?>
            </article>
            <article class="board-card">
                <div class="board-card-head"><div><h2>Payment method</h2></div></div>
                <?php admin_partial('bar-list', ['bars' => $finance['by_method'], 'bar_format' => 'money', 'empty_text' => 'No paid sales in this range.']); ?>
            </article>
        </div>

    <?php elseif ($tab === 'movements'): ?>
        <?php
        $filtered = array_values(array_filter($ledger, static fn ($row) =>
            ($move === '' || $row['direction'] === $move) && (!$category_filter || (int) $row['category_id'] === $category_filter)
        ));
        $sumIn = $sumOut = 0;
        foreach ($filtered as $row) {
            if ($row['direction'] === 'in') $sumIn += (int) $row['amount'];
            else $sumOut += (int) $row['amount'];
        }
        ?>
        <div class="board-range po-range po-movement-filters">
            <div class="range-pills">
                <?php foreach (['today', '7d', '30d', 'all'] as $r): ?>
                    <a href="<?= e($rangeLink($r)) ?>" class="<?= $range === $r && !$customDates ? 'is-active' : '' ?>"><?= e($rangeNames[$r]) ?></a>
                <?php endforeach; ?>
            </div>
            <form class="payout-dates" method="get" action="<?= e(url('admin/payouts')) ?>">
                <input type="hidden" name="tab" value="movements">
                <?php if ($move): ?><input type="hidden" name="move" value="<?= e($move) ?>"><?php endif; ?>
                <input type="hidden" name="range" value="<?= e($range) ?>">
                <select name="category" aria-label="Filter by category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $category_filter === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="from" value="<?= e($range === 'all' && !$customDates ? '' : $from) ?>" aria-label="From date">
                <input type="date" name="to" value="<?= e($range === 'all' && !$customDates ? '' : $to) ?>" aria-label="To date">
                <button class="btn btn-ghost" type="submit">Apply</button>
            </form>
        </div>
        <div class="po-kpis po-kpis-three">
            <article class="po-kpi po-green"><span class="po-kpi-label">Paid in</span><strong><?= e(money($sumIn)) ?></strong></article>
            <article class="po-kpi po-peach"><span class="po-kpi-label">Paid out</span><strong><?= e(money($sumOut)) ?></strong></article>
            <article class="po-kpi po-blue"><span class="po-kpi-label">Net movement</span><strong><?= e($signed($sumIn - $sumOut)) ?></strong></article>
        </div>
        <article class="board-card">
            <div class="board-card-head">
                <div><h2>Pay in, pay out</h2><p><?= e($rangeText) ?> · <?= count($filtered) ?> <?= count($filtered) === 1 ? 'entry' : 'entries' ?></p></div>
                <div class="range-pills">
                    <a href="<?= e($link(['move' => ''])) ?>" class="<?= $move === '' ? 'is-active' : '' ?>">All</a>
                    <a href="<?= e($link(['move' => 'in'])) ?>" class="<?= $move === 'in' ? 'is-active' : '' ?>">In</a>
                    <a href="<?= e($link(['move' => 'out'])) ?>" class="<?= $move === 'out' ? 'is-active' : '' ?>">Out</a>
                </div>
            </div>
            <div class="po-table-wrap">
                <table class="insight-table po-table po-ledger">
                    <thead><tr><th>Date</th><th>Details</th><th>Category</th><th>Method</th><th class="num">Amount</th><th></th></tr></thead>
                    <tbody>
                        <?php if (!$filtered): ?><tr><td colspan="6" class="empty">No pay ins or pay outs in this range.</td></tr><?php endif; ?>
                        <?php foreach ($filtered as $row): ?>
                            <?php $isIn = $row['direction'] === 'in'; ?>
                            <tr>
                                <td><?= e(date('M j, Y', strtotime($row['date']))) ?><?php if ($row['time']): ?><small class="po-sub"><?= e($row['time']) ?></small><?php endif; ?></td>
                                <td>
                                    <span class="po-tender-name"><i class="po-ledger-icon <?= $isIn ? 'is-in' : 'is-out' ?>"><?= $isIn ? '+' : '−' ?></i>
                                        <span><?= e($row['note'] ?: ($isIn ? 'Pay in' : 'Pay out')) ?><?php if ($row['staff']): ?><small class="po-sub"><?= e($row['staff']) ?></small><?php endif; ?></span>
                                    </span>
                                </td>
                                <td><span class="po-category"><?= e($row['category_name'] ?: 'Uncategorised') ?></span></td>
                                <td><?= e($methodName((string) $row['method'])) ?></td>
                                <td class="num <?= $isIn ? 'po-positive' : 'po-negative' ?>"><?= e(($isIn ? '+' : '−') . money((int) $row['amount'])) ?></td>
                                <td>
                                    <?php if ($row['expense_id']): ?>
                                        <form method="post" action="<?= e(url('admin/finance/expenses/delete')) ?>" onsubmit="return confirm('Delete this pay out?');">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $row['expense_id'] ?>">
                                            <input type="hidden" name="from" value="<?= e($from) ?>">
                                            <input type="hidden" name="to" value="<?= e($to) ?>">
                                            <button class="table-icon-action is-delete" type="submit" aria-label="Delete" title="Delete"><?= admin_icon('delete') ?></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>

    <?php else: ?>
        <article class="board-card">
            <table class="insight-table">
                <thead><tr><th>When</th><th class="num">Amount</th><th>Reference</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    <?php if (!$deposits): ?><tr><td colspan="5" class="empty">No deposits yet.</td></tr><?php endif; ?>
                    <?php foreach ($deposits as $row): ?>
                        <tr>
                            <td><?= e($when($row['created_at'])) ?></td>
                            <td class="num"><?= e(money((int) $row['amount'])) ?></td>
                            <td><?= e($row['reference'] ?: '—') ?></td>
                            <td>
                                <ol class="deposit-steps">
                                    <li class="<?= in_array($row['status'], ['bagged', 'picked_up', 'banked'], true) ? 'is-on' : '' ?>">Bagged</li>
                                    <li class="<?= in_array($row['status'], ['picked_up', 'banked'], true) ? 'is-on' : '' ?>">Picked up</li>
                                    <li class="<?= $row['status'] === 'banked' ? 'is-on' : '' ?>">Banked</li>
                                </ol>
                            </td>
                            <td>
                                <?php if ($row['status'] === 'bagged'): ?>
                                    <form method="post" action="<?= e(url('admin/payouts/deposits/' . $row['id'])) ?>">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="status" value="picked_up">
                                        <button class="btn btn-ghost" type="submit">Mark picked up</button>
                                    </form>
                                <?php elseif ($row['status'] === 'picked_up'): ?>
                                    <form method="post" action="<?= e(url('admin/payouts/deposits/' . $row['id'])) ?>">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="status" value="banked">
                                        <button class="btn btn-ink" type="submit">Mark banked</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </article>
    <?php endif; ?>
</div>

<div class="po-modal" id="pay-move-modal" hidden>
    <div class="po-modal-card" role="dialog" aria-modal="true" aria-labelledby="pay-move-title">
        <div class="po-modal-head">
            <div>
                <h2 id="pay-move-title" data-pay-title>Move cash</h2>
                <p><?= $session ? 'Logged against ' . e($till) . ' and your name.' : 'Cash drawer entries require an open till.' ?></p>
            </div>
            <button type="button" class="po-modal-close" data-pay-close data-po-close aria-label="Close">×</button>
        </div>
        <form class="po-modal-form" method="post" action="<?= e(url('admin/payouts/pay')) ?>" data-move-cash>
            <?= Csrf::field() ?>
            <input type="hidden" name="direction" value="in" data-pay-direction>
            <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
            <div class="managed-full po-direction-field">
                <span class="po-field-label">Direction</span>
                <div class="po-directions" role="group" aria-label="Direction">
                    <button type="button" data-direction-choice="out" aria-pressed="false">Pay out of the drawer</button>
                    <button type="button" data-direction-choice="in" aria-pressed="true">Pay into the drawer</button>
                </div>
            </div>
            <label>Amount <input type="number" name="amount" min="1" step="1" placeholder="0" required></label>
            <label>What for <input type="text" name="note" placeholder="e.g. Change from the bank"></label>
            <label>Category
                <select name="category_id" data-cash-category>
                    <option value="">Choose a category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                    <option value="new">+ Add new category</option>
                </select>
            </label>
            <label>Method
                <select name="method" data-cash-method>
                    <option value="cash">Cash drawer</option>
                    <option value="mobile">Mobile money</option>
                    <option value="card">Card</option>
                    <option value="bank">Bank</option>
                </select>
            </label>
            <label class="managed-full" hidden data-new-cash-category>New category
                <input type="text" name="new_category" maxlength="60" placeholder="Category name">
            </label>
            <div class="po-modal-actions">
                <button class="btn btn-ghost" type="button" data-po-close>Cancel</button>
                <button class="btn btn-terracotta" type="submit" data-pay-submit>Pay in</button>
            </div>
        </form>
    </div>
</div>
<div class="po-modal" id="cash-category-modal" hidden>
    <div class="po-modal-card" role="dialog" aria-modal="true" aria-labelledby="cash-category-title">
        <div class="po-modal-head">
            <div>
                <h2 id="cash-category-title">Add category</h2>
                <p>Create a category for pay ins and pay outs.</p>
            </div>
            <button type="button" class="po-modal-close" data-category-close data-po-close aria-label="Close">×</button>
        </div>
        <form class="po-modal-form po-modal-single" method="post" action="<?= e(url('admin/payouts/categories')) ?>">
            <?= Csrf::field() ?>
            <label>Category name <input type="text" name="name" maxlength="60" placeholder="e.g. Cleaning" required></label>
            <div class="po-modal-actions">
                <button class="btn btn-ghost" type="button" data-po-close>Cancel</button>
                <button class="btn btn-terracotta" type="submit">Save category</button>
            </div>
        </form>
    </div>
</div>
<div class="po-modal" id="deposit-modal" hidden>
    <div class="po-modal-card" role="dialog" aria-modal="true" aria-labelledby="deposit-title">
        <div class="po-modal-head">
            <div>
                <h2 id="deposit-title">New deposit</h2>
                <p>Record cash bagged for deposit.</p>
            </div>
            <button type="button" class="po-modal-close" data-deposit-close data-po-close aria-label="Close">×</button>
        </div>
        <form class="po-modal-form" method="post" action="<?= e(url('admin/payouts/deposits')) ?>">
            <?= Csrf::field() ?>
            <label>Amount <input type="number" name="amount" min="1" placeholder="0" required></label>
            <label>Reference <input type="text" name="reference" placeholder="Bag number"></label>
            <div class="po-modal-actions">
                <button class="btn btn-ghost" type="button" data-po-close>Cancel</button>
                <button class="btn btn-terracotta" type="submit">Bag deposit</button>
            </div>
        </form>
    </div>
</div>
