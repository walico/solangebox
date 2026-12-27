<?php
$meta = $feature ?? [];
$plan = $unlock_plan ?? null;
$owner = !empty($is_owner);
?>
<article class="dash-card locked-feature">
    <div class="locked-preview" aria-hidden="true">
        <span class="locked-lock"><?= admin_icon('lock') ?></span>
        <div class="locked-bars">
            <i></i><i></i><i></i>
        </div>
    </div>
    <p class="badge badge-pending">Locked</p>
    <h2><?= e($meta['label'] ?? 'This feature') ?></h2>
    <p><?= e($meta['description'] ?? 'This module is not included in the current package.') ?></p>
    <?php if ($plan): ?>
        <p>Available on <strong><?= e($plan['name']) ?></strong> · <?= e(platform_money($plan['price_monthly'])) ?> / month</p>
    <?php endif; ?>
    <?php if ($owner): ?>
        <p><a class="btn btn-gold" href="<?= e(url('admin/billing' . ($plan ? '?upgrade=' . (int) $plan['id'] : ''))) ?>">Upgrade now</a></p>
    <?php else: ?>
        <p class="muted">Ask your shop owner to upgrade the package.</p>
    <?php endif; ?>
</article>
