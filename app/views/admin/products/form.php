<?php
$p = $product ?? [];
$isEdit = !empty($p);
$defaultType = (string) ($p['product_type'] ?? setting('default_product_type', 'general'));
$presets = [
    'general' => ['option1' => 'Size', 'option2' => 'Colour', 'fields' => ['expiry', 'warranty']],
    'fashion' => ['option1' => 'Size', 'option2' => 'Colour', 'fields' => ['expiry', 'warranty']],
    'cosmetics' => ['option1' => 'Volume', 'option2' => 'Shade', 'fields' => ['expiry', 'warranty']],
    'electronics' => ['option1' => 'Storage', 'option2' => 'Colour', 'fields' => ['expiry', 'warranty']],
    'hardware' => ['option1' => 'Size', 'option2' => 'Finish', 'fields' => ['expiry', 'warranty']],
    'food' => ['option1' => 'Weight', 'option2' => 'Flavour', 'fields' => ['expiry', 'warranty']],
    'home' => ['option1' => 'Size', 'option2' => 'Material', 'fields' => ['expiry', 'warranty']],
];
$raw = static fn (string $key, mixed $default = ''): string => (string) (old($key, $p[$key] ?? $default) ?? '');
$v = static fn (string $key, mixed $default = ''): string => e($raw($key, $default));
$currency = (string) setting('currency_symbol', 'MK');
$variantRows = old('variants', $variants ?: []);
$specRows = old('specs', $specs ?: []);
if (!is_array($variantRows) || !$variantRows) {
    $variantRows = [['size' => '', 'color' => '', 'sku' => '', 'barcode' => '', 'extra_price' => 0, 'stock' => 0]];
}
if (!is_array($specRows) || !$specRows) {
    $specRows = [['label' => '', 'value' => '']];
}
$variantRows = array_values($variantRows);
$specRows = array_values($specRows);
$saveLabel = $isEdit ? 'Save product' : 'Create product';
?>
<div class="board-page managed-page product-editor">
    <header class="board-hero">
        <div>
            <h1><?= $isEdit ? 'Edit product' : 'New product' ?></h1>
            <p><?= $isEdit ? e((string) $p['name']) : 'Add a product to your catalogue, register, and online store.' ?></p>
        </div>
        <div class="board-hero-actions">
            <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/products')) ?>">Back to catalogue</a>
        </div>
    </header>

    <form class="managed-form product-editor-layout" id="product-form" method="post" action="<?= e($isEdit ? url('admin/products/' . $p['id']) : url('admin/products')) ?>" enctype="multipart/form-data">
        <?= Csrf::field() ?>
        <input type="hidden" name="product_form" value="1">
        <div class="managed-form-main">
            <article class="board-card">
                <div class="board-card-head"><div><h2>General</h2><p>Basic information customers and staff see. Fields marked * are required.</p></div></div>
                <div class="managed-fields product-fields">
                    <label class="product-full"><span>Name <b class="product-required">*</b></span>
                        <input type="text" name="name" required value="<?= $v('name') ?>" placeholder="e.g. Ceramic mug">
                    </label>
                    <label>Product type
                        <select name="product_type" data-product-type>
                            <?php foreach (product_types() as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $raw('product_type', $defaultType) === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Slug
                        <input type="text" name="slug" value="<?= $v('slug') ?>" placeholder="Generated from name">
                    </label>
                    <label class="product-full">Description
                        <textarea name="description" rows="4" placeholder="Describe the product, its materials, and how to use it."><?= $v('description') ?></textarea>
                    </label>
                </div>
            </article>

            <article class="board-card">
                <div class="board-card-head"><div><h2>Pricing</h2><p>Set the selling price, an optional sale price, and your cost.</p></div></div>
                <div class="managed-fields product-fields">
                    <label><span>Price (<?= e($currency) ?>) <b class="product-required">*</b></span>
                        <input type="number" name="price" min="0" step="1" required value="<?= $v('price') ?>">
                    </label>
                    <label>Sale price (<?= e($currency) ?>)
                        <input type="number" name="sale_price" min="0" step="1" value="<?= $v('sale_price') ?>" placeholder="Optional">
                    </label>
                    <label>Cost price (<?= e($currency) ?>)
                        <input type="number" name="cost_price" min="0" step="1" value="<?= $v('cost_price') ?>" placeholder="Optional">
                    </label>
                </div>
                <p class="product-note" data-product-margin></p>
            </article>

            <article class="board-card">
                <div class="board-card-head"><div><h2>Inventory and shipping</h2><p>Track stock and identify the product at the register.</p></div></div>
                <div class="managed-fields product-fields">
                    <label>SKU
                        <input type="text" name="sku" value="<?= $v('sku') ?>" placeholder="<?= $isEdit ? '' : 'Generated from name if empty' ?>">
                    </label>
                    <label>Barcode
                        <input type="text" name="barcode" value="<?= $v('barcode') ?>">
                    </label>
                    <label><span>Stock <b class="product-required">*</b></span>
                        <input type="number" name="stock" min="0" step="1" required value="<?= $v('stock', 0) ?>">
                    </label>
                    <label>Reorder at
                        <input type="number" name="reorder_at" min="0" step="1" value="<?= $v('reorder_at') ?>" placeholder="Default: <?= (int) low_stock_threshold() ?>">
                    </label>
                    <label>Unit
                        <select name="unit">
                            <?php foreach (product_units() as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $raw('unit', 'pcs') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Weight (grams)
                        <input type="number" name="weight_grams" min="0" step="1" value="<?= $v('weight_grams') ?>">
                    </label>
                    <label>Expiry date
                        <input type="date" name="expiry_date" value="<?= $v('expiry_date') ?>">
                    </label>
                    <label>Warranty (months)
                        <input type="number" name="warranty_months" min="0" step="1" value="<?= $v('warranty_months') ?>">
                    </label>
                </div>
                <p class="product-note" data-variant-stock hidden>Stock is the total of all variants.</p>
            </article>

            <article class="board-card">
                <div class="board-card-head"><div><h2>Variants</h2><p>Optional. Add different sizes, colours, or other options.</p></div></div>
                <div class="managed-fields product-fields">
                    <label>Option 1 label
                        <input type="text" name="option1_label" value="<?= $v('option1_label', 'Size') ?>">
                    </label>
                    <label>Option 2 label
                        <input type="text" name="option2_label" value="<?= $v('option2_label', 'Colour') ?>">
                    </label>
                </div>
                <div id="variant-rows" class="product-rows">
                    <?php foreach ($variantRows as $i => $variant): ?>
                        <div class="product-row product-variant-row">
                            <?php foreach ([
                                'size' => [$raw('option1_label', 'Size') ?: 'Option 1', 'text'],
                                'color' => [$raw('option2_label', 'Colour') ?: 'Option 2', 'text'],
                                'sku' => ['SKU', 'text'],
                                'barcode' => ['Barcode', 'text'],
                                'extra_price' => ['Extra price', 'number'],
                                'stock' => ['Stock', 'number'],
                            ] as $key => [$label, $type]): ?>
                                <label><span data-variant-label="<?= e($key) ?>"><?= e($label) ?></span>
                                    <input type="<?= e($type) ?>" name="variants[<?= $i ?>][<?= e($key) ?>]" value="<?= e((string) ($variant[$key] ?? '')) ?>" <?= $type === 'number' ? 'min="0" step="1"' : '' ?>>
                                </label>
                            <?php endforeach; ?>
                            <button class="product-row-remove" type="button" data-remove-product-row aria-label="Remove variant" title="Remove variant"><?= admin_icon('delete') ?></button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="btn btn-ghost board-ghost" type="button" data-add-product-row="variant-rows">+ Add variant</button>
            </article>

            <article class="board-card">
                <div class="board-card-head"><div><h2>Specifications</h2><p>Optional details such as material, dimensions, or care instructions.</p></div></div>
                <div id="spec-rows" class="product-rows">
                    <?php foreach ($specRows as $i => $spec): ?>
                        <div class="product-row product-spec-row">
                            <label>Label
                                <input type="text" name="specs[<?= $i ?>][label]" value="<?= e((string) ($spec['label'] ?? '')) ?>" placeholder="e.g. Material">
                            </label>
                            <label>Value
                                <input type="text" name="specs[<?= $i ?>][value]" value="<?= e((string) ($spec['value'] ?? '')) ?>" placeholder="e.g. Cotton">
                            </label>
                            <button class="product-row-remove" type="button" data-remove-product-row aria-label="Remove specification" title="Remove specification"><?= admin_icon('delete') ?></button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="btn btn-ghost board-ghost" type="button" data-add-product-row="spec-rows">+ Add specification</button>
            </article>
        </div>

        <aside class="managed-form-side">
            <article class="board-card discount-preview">
                <span class="managed-sub">Preview</span>
                <div class="discount-preview-value" data-preview-product-price></div>
                <h2 data-preview-product-name></h2>
                <p class="muted" data-preview-product-meta></p>
            </article>


            <article class="board-card">
                <div class="board-card-head"><div><h2>Organisation</h2></div></div>
                <div class="product-side-fields">
                    <label>Status
                        <select name="status">
                            <option value="active" <?= $raw('status', 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="hidden" <?= $raw('status', 'active') === 'hidden' ? 'selected' : '' ?>>Hidden</option>
                        </select>
                    </label>
                    <p class="product-note" data-status-note>Active products are available on the register and online store.</p>
                    <label><span>Category <b class="product-required">*</b></span>
                        <select name="category_id" required>
                            <option value="">Choose a category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>" <?= (int) $raw('category_id', 0) === (int) $category['id'] ? 'selected' : '' ?>>
                                    <?= e(($category['parent_id'] ? '— ' : '') . $category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Brand / supplier
                        <select name="brand_id">
                            <option value="">No brand / supplier</option>
                            <?php foreach ($brands as $brand): ?>
                                <option value="<?= (int) $brand['id'] ?>" <?= (int) $raw('brand_id', 0) === (int) $brand['id'] ? 'selected' : '' ?>><?= e($brand['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </article>

            <article class="board-card">
                <div class="board-card-head"><div><h2>Images</h2><p>The first image is the main product image.</p></div></div>
                <div class="product-images" data-product-images>
                    <?php foreach ($images as $index => $image): ?>
                        <figure>
                            <img src="<?= e(uploaded($image['path'])) ?>" alt="<?= e((string) ($p['name'] ?? 'Product')) ?>">
                            <?php if ($index === 0): ?><figcaption>Main image</figcaption><?php endif; ?>
                            <?php if ($isEdit): ?>
                                <button class="product-image-remove" type="submit" form="product-image-delete" name="image_id" value="<?= (int) $image['id'] ?>" aria-label="Remove image" title="Remove image"><?= admin_icon('delete') ?></button>
                            <?php endif; ?>
                        </figure>
                    <?php endforeach; ?>
                </div>
                <div class="product-images" data-new-product-images></div>
                <div class="product-side-fields">
                    <label>Add images
                        <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
                    </label>
                    <p class="product-note">JPEG, PNG, WebP, or GIF.</p>
                </div>
            </article>

            <div class="managed-form-actions">
                <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/products')) ?>">Cancel</a>
                <button class="btn btn-terracotta" type="submit"><?= e($saveLabel) ?></button>
            </div>
            <?php if ($isEdit): ?>
                <button class="btn btn-ghost product-delete" type="submit" form="product-delete-form"><?= admin_icon('delete') ?> Delete product</button>
            <?php endif; ?>
        </aside>
    </form>

    <?php if ($isEdit): ?>
        <form id="product-image-delete" method="post" action="<?= e(url('admin/products/' . $p['id'] . '/images/delete')) ?>" hidden onsubmit="return confirm('Remove this image?');">
            <?= Csrf::field() ?>
        </form>
        <form id="product-delete-form" method="post" action="<?= e(url('admin/products/' . $p['id'] . '/delete')) ?>" hidden onsubmit="return confirm('Delete this product?');">
            <?= Csrf::field() ?>
        </form>
    <?php endif; ?>
</div>
<script>
window.PRODUCT_TYPE_PRESETS = <?= json_encode($presets, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
(() => {
    const form = document.getElementById('product-form');
    const field = name => form.elements.namedItem(name);
    const currency = <?= json_encode($currency, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const format = value => currency + ' ' + Number(value || 0).toLocaleString('en');
    let previewUrls = [];

    const update = () => {
        const price = Number(field('price').value || 0);
        const sale = field('sale_price').value;
        const cost = field('cost_price').value;
        const selling = sale !== '' && Number(sale) < price ? Number(sale) : price;
        field('sale_price').setCustomValidity(sale !== '' && Number(sale) >= price && field('price').value !== '' ? 'Sale price must be lower than the regular price.' : '');

        let hasVariants = false;
        let variantStock = 0;
        form.querySelectorAll('#variant-rows .product-row').forEach(row => {
            const size = row.querySelector('[name$="[size]"]').value.trim();
            const color = row.querySelector('[name$="[color]"]').value.trim();
            if (size || color) {
                hasVariants = true;
                variantStock += Math.max(0, parseInt(row.querySelector('[name$="[stock]"]').value || '0', 10) || 0);
            }
            row.querySelector('[data-variant-label="size"]').textContent = field('option1_label').value.trim() || 'Option 1';
            row.querySelector('[data-variant-label="color"]').textContent = field('option2_label').value.trim() || 'Option 2';
        });
        field('stock').readOnly = hasVariants;
        if (hasVariants) field('stock').value = String(variantStock);
        form.querySelector('[data-variant-stock]').hidden = !hasVariants;

        const margin = form.querySelector('[data-product-margin]');
        margin.textContent = cost !== '' && selling > 0
            ? 'Margin: ' + format(selling - Number(cost)) + ' (' + Math.round((selling - Number(cost)) / selling * 100) + '%)'
            : '';
        margin.hidden = margin.textContent === '';

        form.querySelector('[data-preview-product-name]').textContent = field('name').value.trim() || 'New product';
        form.querySelector('[data-preview-product-price]').textContent = format(selling);
        const category = field('category_id');
        const categoryName = category.value ? category.selectedOptions[0].textContent.trim().replace(/^—\s*/, '') : 'No category';
        form.querySelector('[data-preview-product-meta]').textContent = categoryName + ' · ' + (field('stock').value || '0') + ' in stock';
        form.querySelector('[data-status-note]').textContent = field('status').value === 'hidden'
            ? 'Hidden products are unavailable on the register and online store.'
            : 'Active products are available on the register and online store.';
    };

    form.querySelectorAll('[data-add-product-row]').forEach(button => {
        button.addEventListener('click', () => {
            const wrap = document.getElementById(button.dataset.addProductRow);
            const clone = wrap.querySelector('.product-row:last-child').cloneNode(true);
            let next = 0;
            wrap.querySelectorAll('input').forEach(input => {
                const match = input.name.match(/\[(\d+)\]/);
                if (match) next = Math.max(next, Number(match[1]) + 1);
            });
            clone.querySelectorAll('input').forEach(input => {
                input.name = input.name.replace(/\[\d+\]/, '[' + next + ']');
                input.value = /\[(extra_price|stock)\]$/.test(input.name) ? '0' : '';
            });
            wrap.appendChild(clone);
            clone.querySelector('input').focus();
            update();
        });
    });
    form.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-product-row]');
        if (!button) return;
        const row = button.closest('.product-row');
        if (row.parentElement.children.length === 1) {
            row.querySelectorAll('input').forEach(input => {
                input.value = /\[(extra_price|stock)\]$/.test(input.name) ? '0' : '';
            });
        } else {
            row.remove();
        }
        update();
    });

    field('images[]').addEventListener('change', event => {
        previewUrls.forEach(url => URL.revokeObjectURL(url));
        previewUrls = [];
        const wrap = form.querySelector('[data-new-product-images]');
        wrap.replaceChildren();
        [...event.target.files].forEach(file => {
            const figure = document.createElement('figure');
            const img = document.createElement('img');
            const url = URL.createObjectURL(file);
            previewUrls.push(url);
            img.src = url;
            img.alt = file.name;
            const caption = document.createElement('figcaption');
            caption.textContent = 'New image';
            figure.append(img, caption);
            wrap.appendChild(figure);
        });
    });

    form.addEventListener('input', update);
    form.addEventListener('change', update);
    field('product_type').addEventListener('change', () => setTimeout(update, 0));
    update();
})();
</script>
<?php clear_old(); ?>
