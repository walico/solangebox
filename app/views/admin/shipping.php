<nav class="pills">
    <?php foreach (['pending' => 'Pending', 'ready' => 'Ready', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'zones' => 'Zones'] as $key => $label): ?>
        <a href="<?= e(url('admin/shipping?tab=' . $key)) ?>" class="<?= $tab === $key ? 'is-active' : '' ?>">
            <?= e($label) ?><?php if ($key !== 'zones'): ?> (<?= (int) ($counts[$key] ?? 0) ?>)<?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'zones'): ?>
    <?php $z = $edit_zone ?? []; ?>
    <div class="admin-split">
        <form class="stack-form" method="post" action="<?= e(url('admin/shipping/zones')) ?>">
            <?= Csrf::field() ?>
            <h2><?= !empty($z['id']) ? 'Edit zone' : 'Add zone' ?></h2>
            <?php if (!empty($z['id'])): ?><input type="hidden" name="id" value="<?= (int) $z['id'] ?>"><?php endif; ?>
            <label>Name
                <input type="text" name="name" required value="<?= e($z['name'] ?? '') ?>">
            </label>
            <label>Areas
                <input type="text" name="areas" value="<?= e($z['areas'] ?? '') ?>" placeholder="Lilongwe, Area 47">
            </label>
            <div class="form-grid">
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
            <label><input type="checkbox" name="is_active" value="1" <?= !isset($z['is_active']) || !empty($z['is_active']) ? 'checked' : '' ?>> Active at checkout</label>
            <button class="btn btn-gold" type="submit">Save zone</button>
        </form>
        <article class="dash-card">
            <h2>Delivery zones</h2>
            <table class="data">
                <thead><tr><th>Zone</th><th class="num">Fee</th><th class="num">ETA</th><th></th></tr></thead>
                <tbody>
                    <?php if (!$zones): ?>
                        <tr><td colspan="4" class="empty">No zones yet. Checkout stays without a shipping fee until you add one.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($zones as $zone): ?>
                        <tr>
                            <td><?= e($zone['name']) ?><br><span class="muted"><?= e($zone['areas'] ?: 'Any area') ?><?= empty($zone['is_active']) ? ' · hidden' : '' ?></span></td>
                            <td class="num"><?= e(money($zone['fee'])) ?><?php if ($zone['free_over'] !== null && $zone['free_over'] !== ''): ?><br><span class="muted">Free over <?= e(money($zone['free_over'])) ?></span><?php endif; ?></td>
                            <td class="num"><?= (int) $zone['eta_days'] ?> days</td>
                            <td class="row-actions">
                                <a class="table-icon-action" href="<?= e(url('admin/shipping?tab=zones&zone=' . $zone['id'])) ?>" aria-label="Edit" title="Edit"><?= admin_icon('edit') ?></a>
                                <form method="post" action="<?= e(url('admin/shipping/zones/delete')) ?>" onsubmit="return confirm('Delete this zone?');">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $zone['id'] ?>">
                                    <button class="table-icon-action is-delete" type="submit" aria-label="Delete" title="Delete"><?= admin_icon('delete') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </article>
    </div>
<?php else: ?>
    <?php if (in_array($tab, ['pending', 'ready'], true)): ?>
        <form method="post" action="<?= e(url('admin/shipping/ship')) ?>" id="ship-bulk" class="admin-toolbar">
            <?= Csrf::field() ?>
            <input type="text" name="courier" placeholder="Courier" required>
            <input type="text" name="tracking" placeholder="Tracking number">
            <button class="btn btn-gold" type="submit">Mark selected shipped</button>
        </form>
    <?php endif; ?>
    <table class="data">
        <thead>
            <tr>
                <?php if (in_array($tab, ['pending', 'ready'], true)): ?><th></th><?php endif; ?>
                <th>#</th><th>Customer</th><th>City</th><th class="num">Total</th><th>Courier</th><th></th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$orders): ?>
                <tr><td colspan="7" class="empty">Nothing in this tab.</td></tr>
            <?php endif; ?>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <?php if (in_array($tab, ['pending', 'ready'], true)): ?>
                        <td><input type="checkbox" name="order_ids[]" value="<?= (int) $order['id'] ?>" form="ship-bulk"></td>
                    <?php endif; ?>
                    <td><a href="<?= e(url('admin/orders/' . $order['id'])) ?>">#<?= (int) $order['id'] ?></a></td>
                    <td><?= e($order['customer_name']) ?><br><span class="muted"><?= e($order['customer_phone']) ?></span></td>
                    <td><?= e($order['customer_city'] ?: '—') ?></td>
                    <td class="num"><?= e(money($order['total'])) ?></td>
                    <td><?= e($order['courier'] ?: '—') ?><?php if (!empty($order['tracking_number'])): ?><br><span class="muted"><?= e($order['tracking_number']) ?></span><?php endif; ?></td>
                    <td class="row-actions">
                        <?php if ($tab === 'pending'): ?>
                            <form method="post" action="<?= e(url('admin/shipping/ready')) ?>">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <input type="text" name="courier" placeholder="Courier" required>
                                <button class="btn btn-ghost" type="submit">Ready</button>
                            </form>
                        <?php elseif ($tab === 'shipped'): ?>
                            <form method="post" action="<?= e(url('admin/shipping/deliver')) ?>">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <button class="btn btn-gold" type="submit">Delivered</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
