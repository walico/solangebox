<?php
$tab = $tab ?? 'all';
$range = $range ?? '7d';
$tender = $tender ?? '';
$q = $q ?? '';
$limit = (int) ($limit ?? 30);
$query = static function (array $overrides) use ($tab, $range, $tender, $q, $limit): string {
    $params = array_filter([
        'tab' => $tab !== 'all' ? $tab : '',
        'range' => $range !== '7d' ? $range : '',
        'tender' => $tender,
        'q' => $q,
        'limit' => $limit !== 30 ? $limit : '',
    ], static fn ($value) => $value !== '' && $value !== null);
    foreach ($overrides as $key => $value) {
        if ($value === '' || $value === null) {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }
    $qs = http_build_query($params);
    return 'admin/orders' . ($qs !== '' ? '?' . $qs : '');
};
$tenderLabel = static function (?string $method): string {
    return match ($method) {
        'card' => 'Card',
        'cash' => 'Cash',
        'gift' => 'Gift',
        'split' => 'Split',
        'mobile' => 'Mobile',
        default => $method ? ucfirst($method) : 'Cash',
    };
};
?>
<div class="board-page receipts-page rd-page">
    <header class="board-hero">
        <div>
            <h1>Receipts</h1>
            <p>Every sale, return and parked ticket from the floor.</p>
        </div>
        <div class="board-hero-actions">
            <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/archive?tab=exports')) ?>">Past exports</a>
            <?php if (Auth::can('pos.use') && feature('pos')): ?><a class="btn btn-terracotta board-export" href="<?= e(url('admin/pos')) ?>"><?= admin_icon('plus') ?> New sale</a><?php endif; ?>
        </div>
    </header>

    <nav class="board-tabs" aria-label="Receipt views">
        <a href="<?= e(url($query(['tab' => '', 'tender' => '', 'limit' => '']))) ?>" class="<?= $tab === 'all' ? 'is-active' : '' ?>">All receipts</a>
        <a href="<?= e(url('admin/orders?tab=returns')) ?>" class="<?= $tab === 'returns' ? 'is-active' : '' ?>">Returns<?php if (!empty($pending_returns)): ?> <b><?= (int) $pending_returns ?></b><?php endif; ?></a>
        <a href="<?= e(url('admin/orders?tab=parked')) ?>" class="<?= $tab === 'parked' ? 'is-active' : '' ?>">Parked<?php if (!empty($parked)): ?> <b><?= count($parked) ?></b><?php endif; ?></a>
    </nav>

    <?php if ($tab === 'all'): ?>
        <?php
        $summary = $receipt_summary ?? ['total' => 0, 'refunded' => 0, 'paid_count' => 0];
        $rangeLabel = ['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days'][$range] ?? 'Last 7 days';
        $paidCount = (int) $summary['paid_count'];
        ?>
        <section class="rd-stats" aria-label="Receipt summary">
            <article class="rd-stat rd-stat-primary"><span>Paid sales</span><strong><?= e(money((int) $summary['total'])) ?></strong><small><?= e($rangeLabel) ?></small></article>
            <article class="rd-stat"><span>Receipts</span><strong><?= number_format((int) $total_matching) ?></strong><small><?= $q !== '' || $tender !== '' ? 'Matching your filters' : 'In the selected period' ?></small></article>
            <article class="rd-stat"><span>Average paid sale</span><strong><?= e(money($paidCount ? (int) round((int) $summary['total'] / $paidCount) : 0)) ?></strong><small><?= number_format($paidCount) ?> paid sale<?= $paidCount === 1 ? '' : 's' ?></small></article>
            <article class="rd-stat"><span>Refunded</span><strong><?= e(money((int) $summary['refunded'])) ?></strong><small>Returned to customers</small></article>
        </section>

        <div class="receipts-tools">
            <div class="range-pills" role="group" aria-label="Date range">
                <a href="<?= e(url($query(['range' => 'today', 'limit' => '']))) ?>" class="<?= $range === 'today' ? 'is-active' : '' ?>"<?= $range === 'today' ? ' aria-current="true"' : '' ?>>Today</a>
                <a href="<?= e(url($query(['range' => '', 'limit' => '']))) ?>" class="<?= $range === '7d' ? 'is-active' : '' ?>"<?= $range === '7d' ? ' aria-current="true"' : '' ?>>7 days</a>
                <a href="<?= e(url($query(['range' => '30d', 'limit' => '']))) ?>" class="<?= $range === '30d' ? 'is-active' : '' ?>"<?= $range === '30d' ? ' aria-current="true"' : '' ?>>30 days</a>
            </div>
            <nav class="cat-pills" aria-label="Payment method">
                <?php foreach (['' => 'All', 'card' => 'Card', 'cash' => 'Cash', 'gift' => 'Gift', 'split' => 'Split', 'refunded' => 'Refunded'] as $filterKey => $filterLabel): ?>
                    <a href="<?= e(url($query(['tender' => $filterKey, 'limit' => '']))) ?>" class="<?= $tender === $filterKey ? 'is-active' : '' ?>"<?= $tender === $filterKey ? ' aria-current="true"' : '' ?>><?= e($filterLabel) ?> <b><?= (int) $tender_counts[$filterKey === '' ? 'all' : $filterKey] ?></b></a>
                <?php endforeach; ?>
            </nav>
            <form class="board-search" method="get" action="<?= e(url('admin/orders')) ?>" role="search">
                <?php if ($range !== '7d'): ?><input type="hidden" name="range" value="<?= e($range) ?>"><?php endif; ?>
                <?php if ($tender !== ''): ?><input type="hidden" name="tender" value="<?= e($tender) ?>"><?php endif; ?>
                <?= admin_icon('search') ?>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Receipt, customer or product" aria-label="Search receipts">
            </form>
        </div>
        <?php if ($q !== '' || $tender !== ''): ?>
            <div class="rd-filter-note">
                <span><?= number_format((int) $total_matching) ?> result<?= (int) $total_matching === 1 ? '' : 's' ?><?php if ($q !== ''): ?> for “<?= e($q) ?>”<?php endif; ?></span>
                <a href="<?= e(url($query(['q' => '', 'tender' => '', 'limit' => '']))) ?>">Clear filters</a>
            </div>
        <?php endif; ?>

        <article class="board-card rd-table-card">
            <div class="rd-table-wrap">
            <table class="insight-table receipts-table">
                <thead>
                    <tr><th>Receipt</th><th>Time</th><th>Items</th><th>Customer</th><th>Staff</th><th>Tender</th><th class="num">Total</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if (!$receipts): ?>
                        <tr><td colspan="8" class="empty">No receipts in this view.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($receipts as $row): ?>
                        <tr>
                            <td><a class="rd-receipt-link" href="<?= e(url('admin/orders/' . $row['id'])) ?>"><span class="rd-receipt-icon"><?= admin_icon('bag') ?></span>#<?= (int) $row['id'] ?></a></td>
                            <td><?= e(date('H:i', strtotime((string) $row['created_at']))) ?><br><span class="muted"><?= e(date('j M', strtotime((string) $row['created_at']))) ?></span></td>
                            <td>
                                <span class="receipt-thumbs">
                                    <?php foreach ($row['thumbs'] as $thumb): ?>
                                        <img src="<?= e(uploaded((string) $thumb)) ?>" alt="">
                                    <?php endforeach; ?>
                                    <small><?= (int) $row['item_count'] ?> item<?= (int) $row['item_count'] === 1 ? '' : 's' ?></small>
                                </span>
                            </td>
                            <td><?= e($row['customer_name']) ?></td>
                            <td><?= e($row['staff_name'] ?: ($row['staff_username'] ?: '—')) ?></td>
                            <td><span class="tender-pill is-<?= e((string) ($row['payment_method'] ?: 'cash')) ?>"><?= e($tenderLabel($row['payment_method'] ?? null)) ?></span></td>
                            <td class="num"><strong><?= e(money((int) $row['total'])) ?></strong></td>
                            <td>
                                <?php if ((int) ($row['refunded_amount'] ?? 0) > 0): ?>
                                    <span class="list-stock-pill is-low">Refunded</span>
                                <?php else: ?>
                                    <span class="list-stock-pill is-ok"><?= e(ucfirst((string) $row['status'])) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php if ($receipts): ?>
                <div class="receipts-more">
                    <span>Showing <?= count($receipts) ?> of <?= number_format((int) $total_matching) ?> receipts</span>
                    <?php if ($total_matching > $limit && $limit < 300): ?>
                        <a class="btn btn-ghost board-ghost" href="<?= e(url($query(['limit' => min(300, $limit + 30)]))) ?>">Show 30 more</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </article>
    <?php elseif ($tab === 'returns'): ?>
        <article class="board-card rd-table-card">
            <div class="rd-table-wrap">
            <table class="insight-table">
                <thead>
                    <tr><th>Receipt</th><th>Customer</th><th class="num">Amount</th><th>Reason</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    <?php if (!$returns): ?>
                        <tr><td colspan="6" class="empty">No return requests yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($returns as $row): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/orders/' . $row['order_id'])) ?>">#<?= (int) $row['order_id'] ?></a></td>
                            <td><?= e($row['customer_name']) ?></td>
                            <td class="num"><?= e(money((int) $row['amount'])) ?></td>
                            <td><?= e($row['reason'] ?: '—') ?></td>
                            <td><span class="list-stock-pill <?= $row['status'] === 'approved' ? 'is-ok' : ($row['status'] === 'declined' ? 'is-out' : 'is-low') ?>"><?= e(ucfirst((string) $row['status'])) ?></span></td>
                            <td class="row-actions">
                                <?php if ($row['status'] === 'pending'): ?>
                                    <form method="post" action="<?= e(url('admin/orders/returns/' . $row['id'])) ?>">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="approve">
                                        <button class="btn btn-ink" type="submit">Approve</button>
                                    </form>
                                    <form method="post" action="<?= e(url('admin/orders/returns/' . $row['id'])) ?>">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="decline">
                                        <button class="btn btn-ghost" type="submit">Decline</button>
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
        <article class="board-card rd-table-card">
            <div class="rd-table-wrap">
            <table class="insight-table">
                <thead>
                    <tr><th>Ticket</th><th>Note</th><th>Parked</th><th></th></tr>
                </thead>
                <tbody>
                    <?php if (!$parked): ?>
                        <tr><td colspan="4" class="empty">No parked tickets.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($parked as $row): ?>
                        <?php $payload = json_decode((string) $row['payload_json'], true) ?: []; ?>
                        <tr>
                            <td><?= e($row['ticket_no']) ?></td>
                            <td><?= e($row['note'] ?: (($payload['name'] ?? '') !== '' ? $payload['name'] : 'Walk-in')) ?></td>
                            <td><?= e($row['created_at']) ?></td>
                            <td><a class="btn btn-ink" href="<?= e(url('admin/pos?resume=' . $row['id'])) ?>">Resume</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </article>
    <?php endif; ?>
</div>
