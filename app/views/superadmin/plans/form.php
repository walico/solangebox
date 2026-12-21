<?php $p = $plan ?? []; $isEdit = !empty($p); ?>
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
    <label><input type="checkbox" name="is_active" value="1" <?= !$isEdit || !empty($p['is_active']) ? 'checked' : '' ?>> Active</label>
    <button class="btn btn-gold" type="submit"><?= $isEdit ? 'Save package' : 'Create package' ?></button>
</form>
