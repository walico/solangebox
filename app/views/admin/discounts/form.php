<?php $d = $discount ?? []; $isEdit = !empty($d); ?>
<form class="stack-form admin-form" method="post" action="<?= e($isEdit ? url('admin/discounts/' . $d['id']) : url('admin/discounts')) ?>">
    <?= Csrf::field() ?>
    <label>Name
        <input type="text" name="name" required value="<?= e($d['name'] ?? '') ?>">
    </label>
    <div class="form-grid">
        <label>Type
            <select name="type">
                <option value="percent" <?= ($d['type'] ?? '') === 'percent' ? 'selected' : '' ?>>Percent</option>
                <option value="fixed" <?= ($d['type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed amount</option>
            </select>
        </label>
        <label>Value
            <input type="number" name="value" min="0" required value="<?= e((string) ($d['value'] ?? 0)) ?>">
        </label>
        <label>Scope
            <select name="scope">
                <option value="all" <?= ($d['scope'] ?? 'all') === 'all' ? 'selected' : '' ?>>All products</option>
                <option value="category" <?= ($d['scope'] ?? '') === 'category' ? 'selected' : '' ?>>Category</option>
                <option value="product" <?= ($d['scope'] ?? '') === 'product' ? 'selected' : '' ?>>Product</option>
            </select>
        </label>
        <label>Category or product
            <select name="scope_id">
                <option value="">None</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= (int) ($d['scope_id'] ?? 0) === (int) $category['id'] && ($d['scope'] ?? '') === 'category' ? 'selected' : '' ?>>Category: <?= e($category['name']) ?></option>
                <?php endforeach; ?>
                <?php foreach ($products as $product): ?>
                    <option value="<?= (int) $product['id'] ?>" <?= (int) ($d['scope_id'] ?? 0) === (int) $product['id'] && ($d['scope'] ?? '') === 'product' ? 'selected' : '' ?>>Product: <?= e($product['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Starts
            <input type="datetime-local" name="starts_at" value="<?= e(str_replace(' ', 'T', substr((string) ($d['starts_at'] ?? ''), 0, 16))) ?>">
        </label>
        <label>Ends
            <input type="datetime-local" name="ends_at" value="<?= e(str_replace(' ', 'T', substr((string) ($d['ends_at'] ?? ''), 0, 16))) ?>">
        </label>
    </div>
    <label><input type="checkbox" name="is_flash" value="1" <?= !empty($d['is_flash']) ? 'checked' : '' ?>> Flash sale</label>
    <label><input type="checkbox" name="active" value="1" <?= !$isEdit || !empty($d['active']) ? 'checked' : '' ?>> Active</label>
    <button class="btn btn-gold" type="submit"><?= $isEdit ? 'Save discount' : 'Create discount' ?></button>
</form>
