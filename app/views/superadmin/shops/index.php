<div class="admin-toolbar">
    <form method="get" action="<?= e(url('superadmin/shops')) ?>">
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search shops">
        <select name="status">
            <option value="">All statuses</option>
            <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="disabled" <?= $filters['status'] === 'disabled' ? 'selected' : '' ?>>Suspended</option>
        </select>
        <select name="plan_id">
            <option value="">All packages</option>
            <?php foreach ($plans as $plan): ?>
                <option value="<?= (int) $plan['id'] ?>" <?= (int) $filters['plan_id'] === (int) $plan['id'] ? 'selected' : '' ?>><?= e($plan['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-ghost" type="submit">Filter</button>
    </form>
    <a class="btn btn-gold" href="<?= e(url('superadmin/shops/new')) ?>">Add shop</a>
</div>
<table class="data">
    <thead>
        <tr><th>Shop</th><th>Domain</th><th>Plan</th><th class="num">Seats</th><th>Status</th><th>Billing</th><th></th></tr>
    </thead>
    <tbody>
        <?php if (!$shops): ?>
            <tr><td colspan="7" class="empty">No shops match this view.</td></tr>
        <?php endif; ?>
        <?php foreach ($shops as $shop): ?>
            <tr>
                <td><?= e($shop['name']) ?><br><span class="muted"><?= e($shop['slug']) ?></span></td>
                <td><?= e($shop['host'] ?? '—') ?></td>
                <td><?= e($shop['plan_name'] ?? '—') ?></td>
                <td class="num"><?= (int) $shop['user_count'] ?> / <?= ((int) ($shop['max_users'] ?? 0) < 0) ? '∞' : (int) ($shop['max_users'] ?? 0) ?></td>
                <td><span class="badge badge-<?= e($shop['status']) ?>"><?= e($shop['status'] === 'disabled' ? 'suspended' : $shop['status']) ?></span></td>
                <td><span class="badge badge-<?= e(($shop['billing_status'] ?? '') === 'active' ? 'active' : 'pending') ?>"><?= e((string) ($shop['billing_status'] ?? '—')) ?></span></td>
                <td><a href="<?= e(url('superadmin/shops/' . $shop['id'])) ?>">Manage</a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
