<?php $d = $discount ?? []; $isEdit = !empty($d); $registerDiscountTab = true; ?>
<div class="board-page managed-page discounts-page">
    <header class="board-hero">
        <div>
            <h1><?= $isEdit ? 'Edit discount' : 'New discount' ?></h1>
            <p>Set the offer, choose which products it covers, and schedule when it runs.</p>
        </div>
        <div class="board-hero-actions">
            <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/pos?tab=discounts')) ?>">Back to discounts</a>
        </div>
    </header>

    

    <form class="managed-form" id="discount-form" method="post" action="<?= e($isEdit ? url('admin/discounts/' . $d['id']) : url('admin/discounts')) ?>">
        <?= Csrf::field() ?>
        <div class="managed-form-main">
            <article class="board-card">
                <div class="board-card-head"><div><h2>Offer</h2><p>Cashiers use the discount name when applying it to a ticket.</p></div></div>
                <div class="managed-fields">
                    <label class="managed-full">Name
                        <input type="text" name="name" required placeholder="e.g. Weekend sale" value="<?= e($d['name'] ?? '') ?>">
                    </label>
                    <label>Type
                        <select name="type">
                            <option value="percent" <?= ($d['type'] ?? 'percent') === 'percent' ? 'selected' : '' ?>>Percent</option>
                            <option value="fixed" <?= ($d['type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed amount (<?= e(setting('currency_symbol', 'MK')) ?>)</option>
                        </select>
                    </label>
                    <label>Value
                        <input type="number" name="value" min="0" required value="<?= e((string) ($d['value'] ?? 0)) ?>">
                    </label>
                </div>
            </article>

            <article class="board-card">
                <div class="board-card-head"><div><h2>Applies to</h2><p>Apply this discount to the whole catalogue, one category, or one product.</p></div></div>
                <div class="managed-fields">
                    <label>Scope
                        <select name="scope">
                            <option value="all" <?= ($d['scope'] ?? 'all') === 'all' ? 'selected' : '' ?>>All products</option>
                            <option value="category" <?= ($d['scope'] ?? '') === 'category' ? 'selected' : '' ?>>Category</option>
                            <option value="product" <?= ($d['scope'] ?? '') === 'product' ? 'selected' : '' ?>>Product</option>
                        </select>
                    </label>
                    <label data-scope-target>Category or product
                        <select name="scope_id">
                            <option value="">None</option>
                            <optgroup label="Categories" data-scope-group="category">
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>" <?= (int) ($d['scope_id'] ?? 0) === (int) $category['id'] && ($d['scope'] ?? '') === 'category' ? 'selected' : '' ?>>Category: <?= e($category['name']) ?></option>
                            <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="Products" data-scope-group="product">
                            <?php foreach ($products as $product): ?>
                                <option value="<?= (int) $product['id'] ?>" <?= (int) ($d['scope_id'] ?? 0) === (int) $product['id'] && ($d['scope'] ?? '') === 'product' ? 'selected' : '' ?>>Product: <?= e($product['name']) ?></option>
                            <?php endforeach; ?>
                            </optgroup>
                        </select>
                    </label>
                </div>
            </article>

            <article class="board-card">
                <div class="board-card-head"><div><h2>Schedule</h2><p>Leave the dates empty to start immediately and run until you turn it off.</p></div></div>
                <div class="managed-fields">
                    <label>Starts
                        <input type="datetime-local" name="starts_at" value="<?= e(str_replace(' ', 'T', substr((string) ($d['starts_at'] ?? ''), 0, 16))) ?>">
                    </label>
                    <label>Ends
                        <input type="datetime-local" name="ends_at" value="<?= e(str_replace(' ', 'T', substr((string) ($d['ends_at'] ?? ''), 0, 16))) ?>">
                    </label>
                </div>
            </article>
        </div>

        <aside class="managed-form-side">
            <article class="board-card discount-preview">
                <span class="managed-sub">Preview</span>
                <div class="discount-preview-value" data-preview-value></div>
                <h2 data-preview-name></h2>
                <p class="muted" data-preview-scope></p>
            </article>
            <article class="board-card">
                <div class="board-card-head"><div><h2>Availability</h2></div></div>
                <div class="managed-checks">
                    <label><input type="checkbox" name="active" value="1" <?= !$isEdit || !empty($d['active']) ? 'checked' : '' ?>><span><b>Active</b><small>Enable this discount during its scheduled period.</small></span></label>
                    <label><input type="checkbox" name="is_flash" value="1" <?= !empty($d['is_flash']) ? 'checked' : '' ?>><span><b>Flash sale</b><small>Mark this offer as a limited-time sale.</small></span></label>
                </div>
            </article>
            <div class="managed-form-actions">
                <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/pos?tab=discounts')) ?>">Cancel</a>
                <button class="btn btn-terracotta" type="submit"><?= $isEdit ? 'Save discount' : 'Create discount' ?></button>
            </div>
        </aside>
    </form>
</div>
<script>
(() => {
    const form = document.getElementById('discount-form');
    const scope = form.elements.scope;
    const target = form.elements.scope_id;
    const type = form.elements.type;
    const value = form.elements.value;
    const currency = <?= json_encode((string) setting('currency_symbol', 'MK'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    function update() {
        form.querySelector('[data-scope-target]').hidden = scope.value === 'all';
        form.querySelectorAll('[data-scope-group]').forEach(group => {
            const off = group.dataset.scopeGroup !== scope.value;
            group.hidden = off;
            group.disabled = off;
        });
        target.required = scope.value !== 'all';
        const amount = Math.max(0, parseInt(value.value || '0', 10) || 0);
        form.querySelector('[data-preview-value]').textContent =
            (type.value === 'fixed' ? currency + ' ' + amount.toLocaleString('en') : amount + '%') + ' off';
        form.querySelector('[data-preview-name]').textContent = form.elements.namedItem('name').value.trim() || 'New discount';
        const selected = target.selectedOptions[0];
        form.querySelector('[data-preview-scope]').textContent = scope.value === 'all'
            ? 'All products'
            : (selected && selected.value ? selected.textContent : 'Choose a ' + scope.value);
    }
    scope.addEventListener('change', () => { target.value = ''; update(); });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
})();
</script>
