<?php
$p = $product ?? [];
$isEdit = !empty($p);
$defaultType = (string) ($p['product_type'] ?? setting('default_product_type', 'general'));
$presets = [
    'general' => ['option1' => 'Size', 'option2' => 'Colour', 'fields' => []],
    'fashion' => ['option1' => 'Size', 'option2' => 'Colour', 'fields' => []],
    'cosmetics' => ['option1' => 'Volume', 'option2' => 'Shade', 'fields' => ['expiry']],
    'electronics' => ['option1' => 'Storage', 'option2' => 'Colour', 'fields' => ['warranty']],
    'hardware' => ['option1' => 'Size', 'option2' => 'Finish', 'fields' => ['warranty']],
    'food' => ['option1' => 'Weight', 'option2' => 'Flavour', 'fields' => ['expiry']],
    'home' => ['option1' => 'Size', 'option2' => 'Material', 'fields' => []],
];
?>
<form class="stack-form admin-form" method="post" action="<?= e($isEdit ? url('admin/products/' . $p['id']) : url('admin/products')) ?>" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <div class="form-card">
        <h2>General</h2>
        <div class="form-grid">
            <label>Name
                <input type="text" name="name" required value="<?= e(old('name', $p['name'] ?? '')) ?>">
            </label>
            <label>Slug
                <input type="text" name="slug" value="<?= e(old('slug', $p['slug'] ?? '')) ?>" placeholder="auto from name">
            </label>
            <label>Product type
                <select name="product_type" data-product-type>
                    <?php foreach (product_types() as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= old('product_type', $defaultType) === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Brand
                <select name="brand_id">
                    <option value="">No brand</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?= (int) $brand['id'] ?>" <?= (int) old('brand_id', $p['brand_id'] ?? 0) === (int) $brand['id'] ? 'selected' : '' ?>><?= e($brand['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Category
                <select name="category_id" required>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (int) old('category_id', $p['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>>
                            <?= e(($category['parent_id'] ? '— ' : '') . $category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Status
                <select name="status">
                    <option value="active" <?= old('status', $p['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="hidden" <?= old('status', $p['status'] ?? '') === 'hidden' ? 'selected' : '' ?>>Hidden</option>
                </select>
            </label>
        </div>
        <label>Description
            <textarea name="description" rows="5"><?= e(old('description', $p['description'] ?? '')) ?></textarea>
        </label>
    </div>

    <div class="form-card">
        <h2>Pricing</h2>
        <div class="form-grid">
            <label>Price
                <input type="number" name="price" min="0" required value="<?= e((string) old('price', $p['price'] ?? '')) ?>">
            </label>
            <label>Sale price
                <input type="number" name="sale_price" min="0" value="<?= e((string) old('sale_price', $p['sale_price'] ?? '')) ?>">
            </label>
            <label>Cost price
                <input type="number" name="cost_price" min="0" value="<?= e((string) old('cost_price', $p['cost_price'] ?? '')) ?>">
            </label>
        </div>
    </div>

    <div class="form-card">
        <h2>Inventory</h2>
        <div class="form-grid">
            <label>SKU
                <input type="text" name="sku" value="<?= e(old('sku', $p['sku'] ?? '')) ?>">
            </label>
            <label>Barcode
                <input type="text" name="barcode" value="<?= e(old('barcode', $p['barcode'] ?? '')) ?>">
            </label>
            <label>Stock
                <input type="number" name="stock" min="0" value="<?= e((string) old('stock', $p['stock'] ?? 0)) ?>">
            </label>
            <label>Unit
                <select name="unit">
                    <?php foreach (product_units() as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= old('unit', $p['unit'] ?? 'pcs') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Weight (grams)
                <input type="number" name="weight_grams" min="0" value="<?= e((string) old('weight_grams', $p['weight_grams'] ?? '')) ?>">
            </label>
            <label data-type-field="expiry">Expiry date
                <input type="date" name="expiry_date" value="<?= e(old('expiry_date', $p['expiry_date'] ?? '')) ?>">
            </label>
            <label data-type-field="warranty">Warranty (months)
                <input type="number" name="warranty_months" min="0" value="<?= e((string) old('warranty_months', $p['warranty_months'] ?? '')) ?>">
            </label>
        </div>
    </div>

    <div class="form-card">
        <h2>Images</h2>
        <?php if ($images): ?>
            <div class="image-row">
                <?php foreach ($images as $image): ?>
                    <figure>
                        <img src="<?= e(uploaded($image['path'])) ?>" alt="">
                        <?php if ($isEdit): ?>
                            <button class="linkish" type="submit" formaction="<?= e(url('admin/products/' . $p['id'] . '/images/delete')) ?>" name="image_id" value="<?= (int) $image['id'] ?>">Remove</button>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <label>Add images
            <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
        </label>
    </div>

    <div class="form-card">
        <h2>Variants</h2>
        <div class="form-grid">
            <label>Option 1 label
                <input type="text" name="option1_label" value="<?= e(old('option1_label', $p['option1_label'] ?? 'Size')) ?>">
            </label>
            <label>Option 2 label
                <input type="text" name="option2_label" value="<?= e(old('option2_label', $p['option2_label'] ?? 'Colour')) ?>">
            </label>
        </div>
        <div id="variant-rows" class="repeat-rows">
            <?php
            $variantRows = $variants ?: [['size' => '', 'color' => '', 'sku' => '', 'barcode' => '', 'extra_price' => 0, 'stock' => 0]];
            foreach ($variantRows as $i => $variant):
            ?>
                <div class="repeat-row">
                    <input type="text" name="variants[<?= $i ?>][size]" placeholder="Option 1" value="<?= e((string) ($variant['size'] ?? '')) ?>">
                    <input type="text" name="variants[<?= $i ?>][color]" placeholder="Option 2" value="<?= e((string) ($variant['color'] ?? '')) ?>">
                    <input type="text" name="variants[<?= $i ?>][sku]" placeholder="SKU" value="<?= e((string) ($variant['sku'] ?? '')) ?>">
                    <input type="text" name="variants[<?= $i ?>][barcode]" placeholder="Barcode" value="<?= e((string) ($variant['barcode'] ?? '')) ?>">
                    <input type="number" name="variants[<?= $i ?>][extra_price]" placeholder="Extra" value="<?= e((string) ($variant['extra_price'] ?? 0)) ?>">
                    <input type="number" name="variants[<?= $i ?>][stock]" placeholder="Stock" value="<?= e((string) ($variant['stock'] ?? 0)) ?>">
                </div>
            <?php endforeach; ?>
        </div>
        <button class="btn btn-ghost" type="button" data-repeat="variant-rows">Add variant</button>
    </div>

    <div class="form-card">
        <h2>Specifications</h2>
        <div id="spec-rows" class="repeat-rows">
            <?php
            $specRows = $specs ?: [['label' => '', 'value' => '']];
            foreach ($specRows as $i => $spec):
            ?>
                <div class="repeat-row">
                    <input type="text" name="specs[<?= $i ?>][label]" placeholder="Label" value="<?= e($spec['label'] ?? '') ?>">
                    <input type="text" name="specs[<?= $i ?>][value]" placeholder="Value" value="<?= e($spec['value'] ?? '') ?>">
                </div>
            <?php endforeach; ?>
        </div>
        <button class="btn btn-ghost" type="button" data-repeat="spec-rows">Add spec</button>
    </div>

    <button class="btn btn-gold" type="submit"><?= $isEdit ? 'Save product' : 'Create product' ?></button>
</form>
<script>window.PRODUCT_TYPE_PRESETS = <?= json_encode($presets, JSON_UNESCAPED_UNICODE) ?>;</script>
