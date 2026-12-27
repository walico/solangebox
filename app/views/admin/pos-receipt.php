<?php
$showLogo = (string) setting('receipt_show_logo', '1') !== '0';
$showPoints = (string) setting('receipt_show_points', '1') !== '0';
$showStaff = (string) setting('receipt_show_staff', '1') !== '0';
$footer = trim((string) setting('receipt_footer', ''));
$staff = '';
if (!empty($order['cashier_id'])) {
    $cashier = AdminUser::find((int) $order['cashier_id']);
    $staff = (string) ($cashier['full_name'] ?? $cashier['username'] ?? '');
}
$member = !empty($order['customer_id']) ? Customer::find((int) $order['customer_id']) : null;
?>
<article class="dash-card receipt-card rd-print-receipt">
    <?php if ($showLogo): ?>
        <?php if ((string) setting('logo', '') !== ''): ?>
            <p><img src="<?= e(uploaded((string) setting('logo', ''))) ?>" alt="<?= e((string) setting('shop_name', 'Shop')) ?> logo" style="display:block;max-width:120px;max-height:72px;object-fit:contain"></p>
        <?php endif; ?>
        <p class="muted"><?= e(setting('shop_name', 'Shop')) ?></p>
    <?php endif; ?>
    <h2>Receipt #<?= (int) $order['id'] ?></h2>
    <p><?= e($order['created_at']) ?> · <?= e(ucfirst((string) ($order['payment_method'] ?? 'cash'))) ?></p>
    <p><?= e($order['customer_name']) ?></p>
    <?php if ($showStaff && $staff !== ''): ?>
        <p>Served by <?= e($staff) ?></p>
    <?php endif; ?>
    <table class="data">
        <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Total</th></tr></thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e($item['name']) ?><?= $item['variant_label'] ? '<br><span class="muted">' . e($item['variant_label']) . '</span>' : '' ?></td>
                    <td class="num"><?= (int) $item['qty'] ?></td>
                    <td class="num"><?= e(money($item['line_total'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if (!empty($order['discount_amount'])): ?>
        <p>Discount <?= e(money($order['discount_amount'])) ?></p>
    <?php endif; ?>
    <p><strong>Total <?= e(money($order['total'])) ?></strong></p>
    <?php if ($showPoints && $member): ?>
        <p>Customer points <?= (int) ($member['points'] ?? 0) ?></p>
    <?php endif; ?>
    <?php if ($footer !== ''): ?>
        <p class="muted"><?= e($footer) ?></p>
    <?php endif; ?>
    <div class="sandbox-actions">
        <button class="btn btn-gold" type="button" onclick="window.print()">Print receipt</button>
        <a class="btn btn-ghost" href="<?= e(url('admin/pos')) ?>">New sale</a>
    </div>
</article>
