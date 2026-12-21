<?php
$host = (string) ($shop['host'] ?? '');
$storeUrl = $host !== '' ? tenant_absolute_url($host, '') : '';
$adminUrl = $host !== '' ? tenant_absolute_url($host, 'admin/login') : '';
?>
<div class="admin-split">
    <form class="stack-form" method="post" action="<?= e(url('superadmin/shops/' . $shop['id'])) ?>">
        <?= Csrf::field() ?>
        <h2>Package and status</h2>
        <label>Status
            <select name="status">
                <option value="active" <?= $shop['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="disabled" <?= $shop['status'] === 'disabled' ? 'selected' : '' ?>>Suspended</option>
            </select>
        </label>
        <label>Package
            <select name="plan_id">
                <?php foreach ($plans as $plan): ?>
                    <option value="<?= (int) $plan['id'] ?>" <?= (int) $shop['plan_id'] === (int) $plan['id'] ? 'selected' : '' ?>>
                        <?= e($plan['name']) ?> · <?= ((int) $plan['max_users'] < 0) ? 'unlimited' : (int) $plan['max_users'] ?> users
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <h3>Addons</h3>
        <?php foreach ($addons as $addon): ?>
            <label>
                <input type="checkbox" name="addons[<?= e($addon) ?>]" value="1" <?= !empty($shop['addons'][$addon]) ? 'checked' : '' ?>>
                <?= e(str_replace('_', ' ', $addon)) ?>
            </label>
        <?php endforeach; ?>
        <button class="btn btn-gold" type="submit">Save shop</button>
    </form>
    <article class="dash-card">
        <h2><?= e($shop['name']) ?></h2>
        <p>Domain: <?= e($host ?: '—') ?></p>
        <p>Users: <?= (int) $shop['user_count'] ?></p>
        <p>Created: <?= e($shop['created_at']) ?></p>
        <?php if ($storeUrl): ?>
            <p><a href="<?= e($storeUrl) ?>" target="_blank" rel="noopener">Open storefront</a></p>
            <p><a href="<?= e($adminUrl) ?>" target="_blank" rel="noopener">Open shop admin</a></p>
        <?php endif; ?>
    </article>
</div>
