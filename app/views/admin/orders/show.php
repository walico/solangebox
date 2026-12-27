<?php
$fromCustomerOrders = ($_GET['from'] ?? '') === 'customer-orders';
$detailTitle = ($fromCustomerOrders ? 'Order #' : 'Receipt #') . (int) $order['id'];
$detailDate = strtotime((string) $order['created_at']);
?>
<div class="board-page rd-page receipt-detail">
    <header class="board-hero">
        <div>
            <a class="rd-back" href="<?= e(url($fromCustomerOrders ? 'admin/customer-orders' : 'admin/orders')) ?>">← <?= $fromCustomerOrders ? 'All orders' : 'All receipts' ?></a>
            <h1><?= e($detailTitle) ?></h1>
            <p>Placed <?= e($detailDate ? date('j M Y, g:i A', $detailDate) : (string) $order['created_at']) ?></p>
        </div>
        <div class="board-hero-actions">
            <span class="rd-badge"><?= e(ucfirst((string) $order['status'])) ?></span>
            <?php if (($order['channel'] ?? '') === 'pos' && Auth::can('pos.use') && feature('pos')): ?>
                <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/pos/receipt/' . $order['id'])) ?>"><?= admin_icon('print') ?> Print receipt</a>
            <?php endif; ?>
            <a class="btn btn-ghost board-ghost" href="<?= e(url('order/' . $order['token'])) ?>" target="_blank" rel="noopener">Customer confirmation page</a>
        </div>
    </header>
    <div class="rd-detail-layout">
        <div class="rd-stack">
            <section class="rd-card">
                <div class="rd-card-head"><h2>Items</h2><span class="muted"><?= count($items) ?> product<?= count($items) === 1 ? '' : 's' ?></span></div>
                <div class="rd-table-wrap">
                    <table class="insight-table">
                        <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Unit</th><th class="num">Total</th></tr></thead>
                        <tbody>
                            <?php if (!$items): ?><tr><td colspan="4" class="empty">No items on this receipt.</td></tr><?php endif; ?>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><strong><?= e($item['name']) ?></strong><?= $item['variant_label'] ? '<br><span class="muted">' . e($item['variant_label']) . '</span>' : '' ?></td>
                                    <td class="num"><?= (int) $item['qty'] ?></td>
                                    <td class="num"><?= e(money($item['unit_price'])) ?></td>
                                    <td class="num"><?= e(money($item['line_total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <dl class="rd-totals">
                    <div><dt>Subtotal</dt><dd><?= e(money((int) $order['subtotal'])) ?></dd></div>
                    <?php if (!empty($order['discount_amount'])): ?><div><dt>Discount</dt><dd>−<?= e(money((int) $order['discount_amount'])) ?></dd></div><?php endif; ?>
                    <?php if (!empty($order['shipping_fee'])): ?><div><dt>Shipping</dt><dd><?= e(money($order['shipping_fee'])) ?></dd></div><?php endif; ?>
                    <div class="rd-total"><dt>Total</dt><dd><?= e(money($order['total'])) ?></dd></div>
                    <?php if (!empty($order['refunded_amount'])): ?><div><dt>Refunded</dt><dd><?= e(money((int) $order['refunded_amount'])) ?></dd></div><?php endif; ?>
                </dl>
            </section>
            <section class="rd-card">
                <div class="rd-card-head"><h2>Payment</h2><span class="rd-badge <?= $order['payment_status'] === 'paid' ? 'is-good' : 'is-pending' ?>"><?= e(ucfirst((string) $order['payment_status'])) ?></span></div>
                <dl class="rd-meta">
                    <div><dt>Channel</dt><dd><?= e(($order['channel'] ?? 'online') === 'pos' ? 'POS' : 'Online') ?></dd></div>
                    <div><dt>Payment method</dt><dd><?= e(!empty($order['payment_method']) ? ucfirst((string) $order['payment_method']) : '—') ?></dd></div>
                    <div><dt>Provider</dt><dd><?= e(strtolower((string) $order['payment_provider']) === 'pos' ? 'POS' : ucfirst((string) $order['payment_provider'])) ?></dd></div>
                    <div><dt>Reference</dt><dd><?= e($order['payment_ref'] ?? '—') ?></dd></div>
                </dl>
            </section>
        <?php
        $onlineOrder = ($order['channel'] ?? 'online') !== 'pos';
        $manageShipping = $onlineOrder && Auth::can('shipping.manage') && feature('shipping');
        ?>
        <?php if (!empty($shipment) || ($manageShipping && in_array($order['status'], ['paid', 'shipped'], true))): ?>
            <article class="dash-card managed-shipment" style="margin-top:16px">
                <h2>Shipment</h2>
                <?php if ($manageShipping && $order['status'] === 'paid' && $order['payment_status'] === 'paid'): ?>
                    <div class="managed-shipment-actions">
                        <?php if (trim((string) ($order['courier'] ?? '')) === ''): ?>
                            <form method="post" action="<?= e(url('admin/shipping/ready')) ?>" class="managed-stack">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <input type="hidden" name="return_order" value="<?= (int) $order['id'] ?>">
                                <label>Courier
                                    <input type="text" name="courier" required placeholder="Courier">
                                </label>
                                <button class="btn btn-ghost board-ghost" type="submit">Mark ready to ship</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('admin/shipping/ship')) ?>" class="managed-stack">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <input type="hidden" name="return_order" value="<?= (int) $order['id'] ?>">
                            <label>Courier
                                <input type="text" name="courier" required value="<?= e($order['courier'] ?? '') ?>" placeholder="Courier">
                            </label>
                            <label>Tracking number
                                <input type="text" name="tracking" value="<?= e($order['tracking_number'] ?? '') ?>" placeholder="Tracking number">
                            </label>
                            <button class="btn btn-terracotta" type="submit">Mark shipped</button>
                        </form>
                    </div>
                <?php elseif ($manageShipping && $order['status'] === 'shipped'): ?>
                    <form method="post" action="<?= e(url('admin/shipping/deliver')) ?>">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                        <input type="hidden" name="return_order" value="<?= (int) $order['id'] ?>">
                        <button class="btn btn-terracotta" type="submit">Mark delivered</button>
                    </form>
                <?php endif; ?>
                <?php if (!empty($shipment)): ?>
                <p><?= e($shipment['courier'] ?: 'Courier pending') ?><?php if (!empty($shipment['tracking'])): ?> · <?= e($shipment['tracking']) ?><?php endif; ?></p>
                <ol class="ship-timeline">
                    <?php foreach (($shipment['events'] ?? []) as $event): ?>
                        <li>
                            <strong><?= e(ucfirst((string) ($event['status'] ?? ''))) ?></strong>
                            <span><?= e((string) ($event['note'] ?? '')) ?></span>
                            <small><?= e((string) ($event['at'] ?? '')) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <?php endif; ?>
            </article>
        <?php endif; ?>

        <?php if (!empty($returns)): ?>
            <section class="rd-card">
            <h2>Returns</h2>
            <?php foreach ($returns as $ret): ?>
                <p><?= e(ucfirst((string) $ret['status'])) ?> · <?= e(money((int) $ret['amount'])) ?><?php if (!empty($ret['reason'])): ?> · <?= e($ret['reason']) ?><?php endif; ?></p>
            <?php endforeach; ?>
            </section>
        <?php endif; ?>
        </div>
        <aside class="rd-stack">
            <section class="rd-card">
                <div class="rd-card-head"><h2><?= ($order['channel'] ?? 'online') === 'pos' ? 'Customer details' : 'Delivery' ?></h2></div>
        <form method="post" action="<?= e(url('admin/orders/' . $order['id'] . '/contact')) ?>" class="stack-form">
            <?= Csrf::field() ?>
            <?php if ($fromCustomerOrders): ?><input type="hidden" name="from" value="customer-orders"><?php endif; ?>
            <label>Name
                <input type="text" name="customer_name" required value="<?= e($order['customer_name']) ?>">
            </label>
            <label>Phone
                <input type="text" name="customer_phone" required value="<?= e($order['customer_phone']) ?>">
            </label>
            <label>Email
                <input type="email" name="customer_email" value="<?= e($order['customer_email'] ?? '') ?>">
            </label>
            <label>Address
                <textarea name="customer_address" rows="3" required><?= e($order['customer_address']) ?></textarea>
            </label>
            <label>City
                <input type="text" name="customer_city" value="<?= e($order['customer_city'] ?? '') ?>">
            </label>
            <label>Notes
                <textarea name="notes" rows="3"><?= e($order['notes'] ?? '') ?></textarea>
            </label>
            <button class="btn btn-ghost" type="submit">Save details</button>
        </form>
        <?php if (!empty($order['customer_id'])): ?>
            <p><a href="<?= e(url('admin/customers/' . $order['customer_id'])) ?>">Customer record</a></p>
        <?php endif; ?>
            </section>
            <section class="rd-card">
                <div class="rd-card-head"><h2>Order status</h2></div>
        <form method="post" action="<?= e(url('admin/orders/' . $order['id'] . '/status')) ?>" class="stack-form">
            <?= Csrf::field() ?>
            <?php if ($fromCustomerOrders): ?><input type="hidden" name="from" value="customer-orders"><?php endif; ?>
            <label>Order status
                <select name="status">
                    <?php foreach (['pending', 'paid', 'shipped', 'delivered', 'cancelled'] as $s): ?>
                        <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= e(ucfirst($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn btn-gold" type="submit">Update status</button>
        </form>

            </section>
<?php if (($order['payment_status'] ?? '') === 'paid'): ?>
            <section class="rd-card">
        <?php if (($order['payment_status'] ?? '') === 'paid'): ?>
            <form method="post" action="<?= e(url('admin/orders/' . $order['id'] . '/return')) ?>" class="stack-form">
                <?= Csrf::field() ?>
                <h2>Request a return</h2>
                <?php foreach ($items as $item): ?>
                    <label><?= e($item['name']) ?> · qty
                        <input type="number" name="qty[<?= (int) $item['id'] ?>]" min="0" max="<?= (int) $item['qty'] ?>" value="0">
                    </label>
                <?php endforeach; ?>
                <label>Reason
                    <input type="text" name="reason" placeholder="Damaged, wrong size…">
                </label>
                <button class="btn btn-ghost" type="submit">Request return</button>
            </form>
        <?php endif; ?>
            </section>
<?php endif; ?>
        </aside>
    </div>
</div>
