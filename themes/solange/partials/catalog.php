<?php
$action = $action ?? url('shop');
$crumb = $crumb ?? 'Products';
$on_sale = !empty($on_sale);
$in_stock = !empty($in_stock);
$sort = $sort ?? 'name';
$products = $products ?? [];
$categories = $categories ?? Storefront::categories();
$category_counts = $category_counts ?? [];
$selected_categories = $selected_categories ?? [];
$min_price = (int) ($min_price ?? 0);
$max_price = (int) ($max_price ?? 0);
$price_ceil = (int) ($price_ceil ?? $max_price);
$shelf_card = true;
$productCount = count($products);
?>
<div class="catalog-wrap">
    <p class="catalog-crumb">
        <a href="<?= e(url()) ?>">Home</a>
        <span>/</span>
        <a href="<?= e(url('shop')) ?>">Shop</a>
        <span>/</span>
        <span><?= e($crumb) ?></span>
    </p>

    <div class="catalog">
    <form class="catalog-form" id="catalog-filters" method="get" action="<?= e($action) ?>">
        <?php if ($on_sale): ?>
            <input type="hidden" name="sale" value="1">
        <?php endif; ?>
        <button type="button" class="filter-backdrop" hidden aria-label="Close filters"></button>
        <div class="catalog-toolbar">
            <button type="button" class="filter-open" aria-expanded="false" aria-controls="catalog-panel">
                <svg viewBox="0 0 18 18" width="18" height="18" fill="currentColor" aria-hidden="true">
                    <path d="M2 4.5h14M2 9h14M2 13.5h14" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                    <circle cx="6.2" cy="4.5" r="1.7"/>
                    <circle cx="12" cy="9" r="1.7"/>
                    <circle cx="8" cy="13.5" r="1.7"/>
                </svg>
                Filter and sort
            </button>
            <p class="catalog-count"><?= (int) $productCount ?> product<?= $productCount === 1 ? '' : 's' ?></p>
        </div>
        <div class="catalog-panel" id="catalog-panel">
            <div class="filter-sheet-bar">
                <h2>Filter and sort</h2>
                <button type="button" class="filter-close" aria-label="Close">×</button>
            </div>
        <aside class="catalog-side">
            <section class="filter-block">
                <h3>Availability <span aria-hidden="true">⌃</span></h3>
                <label class="switch">
                    <input type="checkbox" name="in_stock" value="1" <?= $in_stock ? 'checked' : '' ?> onchange="this.form.submit()">
                    <span class="switch-ui" aria-hidden="true"></span>
                    In stock
                </label>
            </section>

            <section class="filter-block">
                <h3>Price <span aria-hidden="true">⌃</span></h3>
                <p class="filter-note">The highest price is <?= e(money($price_ceil)) ?></p>
                <div class="range-pair">
                    <input type="range" min="0" max="<?= $price_ceil ?>" value="<?= $min_price ?>" aria-label="Lowest price" oninput="document.getElementById('filter-min').value=this.value" onchange="this.form.submit()">
                    <input type="range" min="0" max="<?= $price_ceil ?>" value="<?= $max_price ?>" aria-label="Highest price" oninput="document.getElementById('filter-max').value=this.value" onchange="this.form.submit()">
                </div>
                <div class="price-boxes">
                    <label>
                        <span><?= e(setting('currency_symbol', 'MK')) ?></span>
                        <input id="filter-min" type="number" name="min" min="0" max="<?= $price_ceil ?>" value="<?= $min_price ?>" onchange="this.form.submit()">
                    </label>
                    <span class="price-dash">–</span>
                    <label>
                        <span><?= e(setting('currency_symbol', 'MK')) ?></span>
                        <input id="filter-max" type="number" name="max" min="0" max="<?= $price_ceil ?>" value="<?= $max_price ?>" onchange="this.form.submit()">
                    </label>
                </div>
            </section>

            <section class="filter-block">
                <h3>Category <span aria-hidden="true">⌃</span></h3>
                <?php foreach ($categories as $navCat): ?>
                    <label class="check">
                        <input type="checkbox" name="category[]" value="<?= e($navCat['slug']) ?>" <?= in_array($navCat['slug'], $selected_categories, true) ? 'checked' : '' ?> onchange="this.form.submit()">
                        <span><?= e($navCat['name']) ?></span>
                        <span class="check-count">(<?= (int) ($category_counts[$navCat['slug']] ?? 0) ?>)</span>
                    </label>
                <?php endforeach; ?>
            </section>
        </aside>
            <label class="sort-label">
                <span class="sort-heading">Sort</span>
                <select name="sort" onchange="this.form.submit()">
                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Alphabetically, A-Z</option>
                    <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Alphabetically, Z-A</option>
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
                </select>
            </label>
        </div>
    </form>

        <div class="catalog-main">
            <?php if (!$products): ?>
                <p class="empty">Nothing on the shelf for this filter.</p>
            <?php else: ?>
                <div class="product-grid catalog-grid">
                    <?php foreach ($products as $product): ?>
                        <?php require theme_path('partials/product-card'); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
