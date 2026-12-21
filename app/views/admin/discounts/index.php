<div class="admin-toolbar">
    <nav class="pills">
        <?php foreach (['all' => 'All', 'active' => 'Active', 'scheduled' => 'Scheduled', 'flash' => 'Flash', 'expired' => 'Expired'] as $key => $label): ?>
            <a href="<?= e(url('admin/discounts' . ($key === 'all' ? '' : '?tab=' . $key))) ?>" class="<?= $tab === $key ? 'is-active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <a class="btn btn-gold" href="<?= e(url('admin/discounts/new')) ?>">Add discount</a>
</div>
<table class="data">
    <thead>
        <tr><th>Name</th><th>Offer</th><th>Scope</th><th>Window</th><th>Status</th><th></th></tr>
    </thead>
    <tbody>
        <?php if (!$discounts): ?>
            <tr><td colspan="6" class="empty">No discounts in this view.</td></tr>
        <?php endif; ?>
        <?php foreach ($discounts as $discount): ?>
            <tr>
                <td><?= e($discount['name']) ?><?php if ((int) $discount['is_flash'] === 1): ?> <span class="badge">Flash</span><?php endif; ?></td>
                <td><?= $discount['type'] === 'fixed' ? e(money($discount['value'])) : ((int) $discount['value'] . '%') ?></td>
                <td><?= e($discount['scope']) ?></td>
                <td><?= e(($discount['starts_at'] ?: 'Now') . ' → ' . ($discount['ends_at'] ?: 'Open')) ?></td>
                <td><?= e(DiscountService::state($discount)) ?></td>
                <td class="row-actions">
                    <a href="<?= e(url('admin/discounts/' . $discount['id'])) ?>">Edit</a>
                    <form method="post" action="<?= e(url('admin/discounts/' . $discount['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this discount?');">
                        <?= Csrf::field() ?>
                        <button class="linkish" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
