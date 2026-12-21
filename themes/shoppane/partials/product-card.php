<?php
$images = $product['images'] ?? [];
$image = $images[0]['path'] ?? null;
$display = (int) ($product['display_price'] ?? (!empty($product['sale_price']) ? $product['sale_price'] : $product['price']));
$onSale = !empty($product['on_sale']) || $display < (int) $product['price'];
$blurb = trim((string) ($product['description'] ?? ''));
if (strlen($blurb) > 110) {
    $blurb = rtrim(substr($blurb, 0, 110)) . '...';
}
$filter = $product['filter'] ?? ($product['category_slug'] ?? '');
$shelf = !empty($shelf_card);
$stock = (int) ($product['stock'] ?? 0);
$save = 0;
if ($onSale && (int) $product['price'] > 0) {
    $save = (int) round(((int) $product['price'] - $display) / (int) $product['price'] * 100);
}
?>
<article class="product-card<?= $shelf ? ' is-shelf' : '' ?>" data-category="<?= e($filter) ?>" data-sale="<?= $onSale ? '1' : '0' ?>">
    <div class="card-visual">
    <a class="card-media" href="<?= e(url('product/' . $product['slug'])) ?>">
        <?php if ($stock < 1): ?>
            <span class="card-flag sold">Sold out</span>
        <?php elseif ($onSale && !empty($product['is_flash'])): ?>
            <span class="card-flag save">Flash</span>
        <?php elseif ($onSale && $save > 0): ?>
            <span class="card-flag save">Save <?= $save ?>%</span>
        <?php endif; ?>
        <?php if ($image): ?>
            <img src="<?= e(uploaded($image)) ?>" alt="<?= e($product['name']) ?>">
        <?php else: ?>
            <div class="media-fallback"><?= e(substr($product['name'], 0, 1)) ?></div>
        <?php endif; ?>
    </a>
    <?php if ($shelf): ?>
        <?php $add_class = 'bag-btn'; $add_text = ''; require theme_path('partials/add-to-cart'); ?>
    <?php endif; ?>
    </div>
    <div class="card-body">
        <h3><a href="<?= e(url('product/' . $product['slug'])) ?>"><?= e($product['name']) ?></a></h3>
        <?php if (!$shelf && $blurb !== ''): ?><p class="card-blurb"><?= e($blurb) ?></p><?php endif; ?>
        <?php if ($shelf): ?>
            <p class="shelf-price<?= $onSale ? ' is-sale' : '' ?>">
                <?php if ($onSale): ?>
                    <span class="shelf-was"><?= e(money($product['price'])) ?></span>
                    <span class="shelf-now"><?= e(money($display)) ?></span>
                <?php else: ?>
                    <?= e(money($product['price'])) ?>
                <?php endif; ?>
            </p>
            <?php if ($stock > 0 && $stock <= low_stock_threshold()): ?>
                <p class="shelf-stock"><i aria-hidden="true"></i> <?= $stock ?> in stock</p>
            <?php endif; ?>
        <?php else: ?>
            <div class="card-meta">
                <span class="price-pill"><?php if ($onSale): ?><s><?= e(money($product['price'])) ?></s> <?php endif; ?><?= e(money($display)) ?></span>
                <div class="card-actions">
                    <button class="wish-btn" type="button" aria-label="Save <?= e($product['name']) ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19s-7-4.4-7-9a4 4 0 0 1 7-2 4 4 0 0 1 7 2c0 4.6-7 9-7 9z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                    </button>
                    <?php $add_class = 'bag-btn'; $add_text = ''; require theme_path('partials/add-to-cart'); ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</article>
