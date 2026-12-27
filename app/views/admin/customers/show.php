<?php
$tierKey = (string) ($customer['tier'] ?? 'sprout');
$tierInfo = $tiers[$tierKey] ?? $tiers['sprout'];
?>
<div class="board-page members-page">
    <header class="board-hero">
        <div>
            <h1><?= e($customer['name']) ?></h1>
            <p><?= e($tierInfo['label']) ?> · <?= (int) ($customer['points'] ?? 0) ?> points</p>
        </div>
        <div class="board-hero-actions">
            <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/customers')) ?>">All customers</a>
        </div>
    </header>
    <div class="insight-kpis">
        <article class="insight-kpi tone-peach"><span>Tier</span><strong><?= e($tierInfo['label']) ?></strong><small><?= e($tierInfo['perks']) ?></small></article>
        <article class="insight-kpi tone-sage"><span>Points</span><strong><?= (int) ($customer['points'] ?? 0) ?></strong><small>On this customer</small></article>
        <article class="insight-kpi tone-cream"><span>Phone</span><strong><?= e($customer['phone'] ?: '—') ?></strong><small><?= e($customer['email'] ?: 'No email') ?></small></article>
        <article class="insight-kpi tone-sky"><span>Added</span><strong><?= e(date('j M Y', strtotime((string) $customer['created_at']))) ?></strong><small><?= e($customer['city'] ?: 'No city') ?></small></article>
    </div>
    <div class="payout-split">
        <article class="board-card">
            <div class="board-card-head"><div><h2>Orders</h2></div></div>
            <table class="insight-table">
                <thead><tr><th>#</th><th>Date</th><th class="num">Total</th><th>Payment</th><th></th></tr></thead>
                <tbody>
                    <?php if (!$orders): ?><tr><td colspan="5" class="empty">No orders linked to this customer.</td></tr><?php endif; ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?= (int) $order['id'] ?></td>
                            <td><?= e($order['created_at']) ?></td>
                            <td class="num"><?= e(money((int) $order['total'])) ?></td>
                            <td><?= e($order['payment_status']) ?></td>
                            <td><a href="<?= e(url('admin/orders/' . $order['id'])) ?>">Open</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </article>
        <article class="board-card">
            <div class="board-card-head"><div><h2>Points history</h2></div></div>
            <ul class="plain-list">
                <?php if (!$history): ?><li class="muted">No points yet.</li><?php endif; ?>
                <?php foreach ($history as $row): ?>
                    <li>
                        <strong><?= ((int) $row['points'] >= 0 ? '+' : '') . (int) $row['points'] ?></strong>
                        <span><?= e($row['label']) ?></span>
                        <small><?= e($row['when']) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        </article>
    </div>
</div>
