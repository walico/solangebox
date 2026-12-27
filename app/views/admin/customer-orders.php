<?php
$orderQuery = static function (array $overrides = []) use ($tab, $q, $channel): string {
    $params = array_merge([
        'tab' => $tab,
        'q' => $q,
        'channel' => $channel !== 'online' ? $channel : '',
    ], $overrides);
    $params = array_filter($params, static fn ($v) => $v !== '' && $v !== null);
    return 'admin/customer-orders' . ($params ? '?' . http_build_query($params) : '');
};
$showBulk = $can_shipping && in_array($tab, ['all', 'pending', 'ready'], true);
$headings = [
    'all' => ['All orders', 'Track customer orders from payment through delivery.'],
    'unpaid' => ['Awaiting payment', 'Orders waiting for the customer to complete payment.'],
    'pending' => ['To pack', 'Paid online orders waiting to be packed.'],
    'ready' => ['Ready to ship', 'Packed orders waiting for the courier.'],
    'shipped' => ['Shipped', 'Orders on their way to customers.'],
    'delivered' => ['Delivered', 'Orders delivered to customers.'],
    'cancelled' => ['Cancelled', 'Orders that were cancelled.'],
    'zones' => ['Shipping zones', 'Set delivery areas, fees and estimated delivery times.'],
];
?>
<div class="board-page managed-page customer-orders-page">
    <header class="board-hero">
        <div>
            <h1>Orders</h1>
            <p>Manage customer orders, deliveries and shipping zones.</p>
        </div>
        <?php if ($can_shipping && $tab !== 'zones'): ?>
            <div class="board-hero-actions">
                <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/customer-orders?tab=zones')) ?>"><?= admin_icon('shipping') ?> Shipping zones</a>
            </div>
        <?php endif; ?>
    </header>

    <nav class="board-tabs" aria-label="Orders">
        <?php foreach ($tabs as $key => $label): ?>
            <a href="<?= e(url($orderQuery(['tab' => $key, 'q' => '']))) ?>" class="<?= $tab === $key ? 'is-active' : '' ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>>
                <?= e($label) ?><?php if ($key !== 'zones'): ?><b><?= number_format((int) ($counts[$key] ?? 0)) ?></b><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <section class="stock-kpis" aria-label="Fulfilment summary">
        <article><span>To pack</span><strong><?= number_format((int) ($counts['pending'] ?? 0)) ?></strong></article>
        <article><span>Ready to ship</span><strong><?= number_format((int) ($counts['ready'] ?? 0)) ?></strong></article>
        <article><span>Shipped</span><strong><?= number_format((int) ($counts['shipped'] ?? 0)) ?></strong></article>
        <article><span>Delivered</span><strong><?= number_format((int) ($counts['delivered'] ?? 0)) ?></strong></article>
    </section>

    <?php if ($tab === 'zones'): ?>
        <?php $z = $edit_zone ?? []; ?>
        <div class="managed-zones">
            <article class="board-card">
                <div class="board-card-head"><div><h2><?= !empty($z['id']) ? 'Edit zone' : 'Add zone' ?></h2><p>Delivery options available at checkout.</p></div></div>
                <form class="managed-stack" method="post" action="<?= e(url('admin/shipping/zones')) ?>">
                    <?= Csrf::field() ?>
                    <?php if (!empty($z['id'])): ?><input type="hidden" name="id" value="<?= (int) $z['id'] ?>"><?php endif; ?>
                    <label>Name
                        <input type="text" name="name" required value="<?= e($z['name'] ?? '') ?>">
                    </label>
                    <label>Areas
                        <input type="text" name="areas" value="<?= e($z['areas'] ?? '') ?>" placeholder="Lilongwe, Area 47">
                    </label>
                    <div class="managed-fields">
                        <label>Fee
                            <input type="number" name="fee" min="0" value="<?= e((string) ($z['fee'] ?? 0)) ?>">
                        </label>
                        <label>Free over
                            <input type="number" name="free_over" min="0" value="<?= e((string) ($z['free_over'] ?? '')) ?>">
                        </label>
                        <label>ETA days
                            <input type="number" name="eta_days" min="0" value="<?= e((string) ($z['eta_days'] ?? 2)) ?>">
                        </label>
                    </div>
                    <div class="managed-checks">
                        <label><input type="checkbox" name="is_active" value="1" <?= !isset($z['is_active']) || !empty($z['is_active']) ? 'checked' : '' ?>><span><b>Active at checkout</b></span></label>
                    </div>
                    <div class="managed-form-actions">
                        <?php if (!empty($z['id'])): ?><a class="btn btn-ghost board-ghost" href="<?= e(url('admin/customer-orders?tab=zones')) ?>">Cancel</a><?php endif; ?>
                        <button class="btn btn-terracotta" type="submit">Save zone</button>
                    </div>
                </form>
            </article>
            <article class="board-card">
                <div class="board-card-head"><div><h2>Delivery zones</h2></div></div>
                <div class="managed-table-wrap">
                    <table class="insight-table">
                        <thead><tr><th>Zone</th><th class="num">Fee</th><th class="num">ETA</th><th></th></tr></thead>
                        <tbody>
                            <?php if (!$zones): ?>
                                <tr><td colspan="4" class="managed-empty">No zones yet. Add a zone to charge shipping at checkout.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($zones as $zone): ?>
                                <tr>
                                    <td><strong><?= e($zone['name']) ?></strong><small class="managed-sub"><?= e($zone['areas'] ?: 'Any area') ?><?= empty($zone['is_active']) ? ' · Hidden' : '' ?></small></td>
                                    <td class="num"><?= e(money($zone['fee'])) ?><?php if ($zone['free_over'] !== null && $zone['free_over'] !== ''): ?><small class="managed-sub">Free over <?= e(money($zone['free_over'])) ?></small><?php endif; ?></td>
                                    <td class="num"><?= number_format((int) $zone['eta_days']) ?> days</td>
                                    <td><div class="managed-actions">
                                        <a class="table-icon-action" href="<?= e(url('admin/customer-orders?tab=zones&zone=' . $zone['id'])) ?>" aria-label="Edit" title="Edit"><?= admin_icon('edit') ?></a>
                                        <form method="post" action="<?= e(url('admin/shipping/zones/delete')) ?>" onsubmit="return confirm('Delete this zone?');">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $zone['id'] ?>">
                                            <button class="table-icon-action is-delete" type="submit" aria-label="Delete" title="Delete"><?= admin_icon('delete') ?></button>
                                        </form>
                                    </div></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>
        </div>
    <?php else: ?>
        <article class="board-card">
            <div class="board-card-head managed-card-head">
                <div>
                    <h2><?= e($headings[$tab][0]) ?></h2>
                    <p><?= e($headings[$tab][1]) ?></p>
                </div>
                <form class="managed-search" method="get" action="<?= e(url('admin/customer-orders')) ?>">
                    <input type="hidden" name="tab" value="<?= e($tab) ?>">
                    <?php if (in_array($tab, ['all', 'unpaid', 'cancelled'], true)): ?>
                        <select name="channel" aria-label="Sales channel">
                            <option value="online" <?= $channel === 'online' ? 'selected' : '' ?>>Online orders</option>
                            <option value="pos" <?= $channel === 'pos' ? 'selected' : '' ?>>In-store sales</option>
                            <option value="all" <?= $channel === 'all' ? 'selected' : '' ?>>All channels</option>
                        </select>
                    <?php elseif ($channel !== 'online'): ?>
                        <input type="hidden" name="channel" value="<?= e($channel) ?>">
                    <?php endif; ?>
                    <label class="board-search">
                        <?= admin_icon('search') ?>
                        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Order, customer or tracking" aria-label="Search orders">
                    </label>
                    <button class="btn btn-ghost board-ghost" type="submit">Search</button>
                    <?php if ($q !== ''): ?><a class="btn btn-ghost board-ghost" href="<?= e(url($orderQuery(['q' => '']))) ?>">Clear</a><?php endif; ?>
                </form>
            </div>

            <?php if ($showBulk): ?>
                <form method="post" action="<?= e(url('admin/shipping/ship')) ?>" id="ship-bulk" class="managed-bulk">
                    <?= Csrf::field() ?>
                    <span>Ship selected orders</span>
                    <input type="text" name="courier" placeholder="Courier" aria-label="Courier for selected orders" required>
                    <input type="text" name="tracking" placeholder="Tracking number" aria-label="Tracking number for selected orders">
                    <button class="btn btn-terracotta" type="submit">Mark selected shipped</button>
                </form>
            <?php endif; ?>

            <div class="managed-table-wrap">
                <table class="insight-table">
                    <thead>
                        <tr>
                            <?php if ($showBulk): ?><th class="managed-check-col"><span class="sr-only">Select</span></th><?php endif; ?>
                            <th>Order</th><th>Customer</th><th>Destination</th><th class="num">Items</th><th class="num">Total</th><th>Payment</th><th>Status</th><th>Courier</th><th><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$orders): ?>
                            <tr><td colspan="<?= $showBulk ? 10 : 9 ?>" class="managed-empty">
                                <span class="managed-empty-icon"><?= admin_icon('bag') ?></span>
                                <strong>No orders in this view</strong>
                                <p><?= $q !== '' ? 'Try a different search or clear the search field.' : 'Orders will appear here when they reach this stage.' ?></p>
                            </td></tr>
                        <?php endif; ?>
                        <?php foreach ($orders as $order): ?>
                            <?php
                            $online = ($order['channel'] ?? 'online') !== 'pos';
                            $shippable = $online && $order['payment_status'] === 'paid' && $order['status'] === 'paid';
                            $isReady = $shippable && trim((string) ($order['courier'] ?? '')) !== '';
                            [$statusLabel, $statusTone] = match (true) {
                                !$online && in_array($order['status'], ['paid', 'delivered'], true) => ['In-store sale', 'active'],
                                $isReady => ['Ready to ship', 'scheduled'],
                                $shippable => ['To pack', 'flash'],
                                $order['status'] === 'pending' => ['Awaiting payment', 'flash'],
                                $order['status'] === 'shipped' => ['Shipped', 'scheduled'],
                                $order['status'] === 'delivered' => ['Delivered', 'active'],
                                $order['status'] === 'cancelled' => ['Cancelled', 'cancelled'],
                                default => [ucfirst((string) $order['status']), 'expired'],
                            };
                            $detailUrl = url('admin/orders/' . $order['id'] . '?from=customer-orders');
                            ?>
                            <tr>
                                <?php if ($showBulk): ?>
                                    <td class="managed-check-col"><?php if ($shippable): ?><input type="checkbox" name="order_ids[]" value="<?= (int) $order['id'] ?>" form="ship-bulk" aria-label="Select order #<?= (int) $order['id'] ?>"><?php endif; ?></td>
                                <?php endif; ?>
                                <td>
                                    <?php if ($can_orders): ?><a class="managed-link" href="<?= e($detailUrl) ?>"><strong>#<?= (int) $order['id'] ?></strong></a>
                                    <?php else: ?><strong>#<?= (int) $order['id'] ?></strong><?php endif; ?>
                                    <small class="managed-sub"><?= e(date('j M Y', strtotime((string) $order['created_at']))) ?> · <?= $online ? 'Online' : 'In store' ?></small>
                                </td>
                                <td><?= e($order['customer_name']) ?><small class="managed-sub"><?= e($order['customer_phone']) ?></small></td>
                                <td><?= e($order['customer_city'] ?: '—') ?></td>
                                <td class="num"><?= number_format((int) $order['item_count']) ?></td>
                                <td class="num"><strong><?= e(money($order['total'])) ?></strong></td>
                                <td><span class="managed-status is-<?= $order['payment_status'] === 'paid' ? 'active' : ($order['payment_status'] === 'failed' ? 'cancelled' : 'flash') ?>"><?= e(ucfirst((string) $order['payment_status'])) ?></span></td>
                                <td><span class="managed-status is-<?= e($statusTone) ?>"><?= e($statusLabel) ?></span></td>
                                <td><?= e($order['courier'] ?: '—') ?><?php if (!empty($order['tracking_number'])): ?><small class="managed-sub"><?= e($order['tracking_number']) ?></small><?php endif; ?></td>
                                <td>
                                    <div class="managed-actions">
                                        <?php if ($can_shipping && $shippable && !$isReady): ?>
                                            <form method="post" action="<?= e(url('admin/shipping/ready')) ?>" class="managed-inline">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                                <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
                                                <input type="text" name="courier" placeholder="Courier" aria-label="Courier for order #<?= (int) $order['id'] ?>" required>
                                                <button class="btn btn-ghost board-ghost" type="submit">Ready</button>
                                            </form>
                                        <?php elseif ($can_shipping && $isReady): ?>
                                            <form method="post" action="<?= e(url('admin/shipping/ship')) ?>" class="managed-inline">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                                <input type="hidden" name="courier" value="<?= e($order['courier']) ?>">
                                                <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
                                                <input type="text" name="tracking" placeholder="Tracking number" aria-label="Tracking number for order #<?= (int) $order['id'] ?>">
                                                <button class="btn btn-ghost board-ghost" type="submit">Ship</button>
                                            </form>
                                        <?php elseif ($can_shipping && $online && $order['status'] === 'shipped'): ?>
                                            <form method="post" action="<?= e(url('admin/shipping/deliver')) ?>">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                                <input type="hidden" name="return_tab" value="<?= e($tab) ?>">
                                                <button class="btn btn-ghost board-ghost" type="submit">Mark delivered</button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($can_orders): ?><a class="btn btn-ghost board-ghost" href="<?= e($detailUrl) ?>">View</a><?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($pages > 1): ?>
                <nav class="managed-pagination" aria-label="Order pages">
                    <?php if ($page > 1): ?><a class="btn btn-ghost board-ghost" href="<?= e(url($orderQuery(['page' => $page - 1]))) ?>">Previous</a><?php else: ?><span></span><?php endif; ?>
                    <span>Page <?= $page ?> of <?= $pages ?> · <?= number_format($total) ?> orders</span>
                    <?php if ($page < $pages): ?><a class="btn btn-ghost board-ghost" href="<?= e(url($orderQuery(['page' => $page + 1]))) ?>">Next</a><?php else: ?><span></span><?php endif; ?>
                </nav>
            <?php endif; ?>
        </article>
    <?php endif; ?>
</div>
