<?php
$p = $plan ?? [];
$isEdit = !empty($p);
$selected = Plan::modules($p ?: null);
$grouped = Feature::grouped();
?>
<form class="stack-form admin-form" method="post" action="<?= e($isEdit ? url('superadmin/plans/' . $p['id']) : url('superadmin/plans')) ?>">
    <?= Csrf::field() ?>
    <label>Name
        <input type="text" name="name" required value="<?= e($p['name'] ?? '') ?>">
    </label>
    <label>Slug
        <input type="text" name="slug" value="<?= e($p['slug'] ?? '') ?>" placeholder="auto from name">
    </label>
    <div class="form-grid">
        <label>Monthly price (MWK)
            <input type="number" name="price_monthly" min="0" value="<?= e((string) ($p['price_monthly'] ?? 0)) ?>">
        </label>
        <label>Max users (-1 for unlimited)
            <input type="number" name="max_users" value="<?= e((string) ($p['max_users'] ?? 2)) ?>">
        </label>
        <label>Max products (-1 for unlimited)
            <input type="number" name="max_products" value="<?= e((string) ($p['max_products'] ?? -1)) ?>">
        </label>
    </div>
    <h3>Modules</h3>
    <p class="muted">These unlock shop-admin screens. Display bullets below are for the public pricing page.</p>
    <?php foreach ($grouped as $group => $keys): ?>
        <p class="nav-label" style="margin-left:0"><?= e($group) ?></p>
        <div class="module-grid">
            <?php foreach ($keys as $key): ?>
                <?php $meta = $features[$key]; ?>
                <label class="module-check">
                    <input type="checkbox" name="modules[]" value="<?= e($key) ?>" <?= in_array($key, $selected, true) ? 'checked' : '' ?>>
                    <span>
                        <strong><?= e($meta['label']) ?></strong>
                        <small><?= e($meta['description']) ?></small>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
    <label>Pricing bullets (one per line)
        <textarea name="features" rows="6"><?= e(implode("\n", Plan::features($p ?: null))) ?></textarea>
    </label>
    <label><input type="checkbox" name="is_active" value="1" <?= !$isEdit || !empty($p['is_active']) ? 'checked' : '' ?>> Active</label>
    <button class="btn btn-gold" type="submit"><?= $isEdit ? 'Save package' : 'Create package' ?></button>
</form>
<?php if ($isEdit): ?>
    <form method="post" action="<?= e(url('superadmin/plans/' . $p['id'] . '/archive')) ?>" style="margin-top:16px">
        <?= Csrf::field() ?>
        <button class="btn btn-ghost" type="submit">Archive package</button>
    </form>
    <form method="post" action="<?= e(url('superadmin/plans/' . $p['id'] . '/delete')) ?>" style="margin-top:8px">
        <?= Csrf::field() ?>
        <button class="btn btn-ghost" type="submit">Delete package</button>
    </form>
<?php endif; ?>
