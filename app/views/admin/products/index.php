<?php
$tab = $tab ?? 'products';
$q = (string) ($q ?? '');
$stock = (string) ($stock ?? '');
$sort = (string) ($sort ?? 'sold');
$categoryId = (int) ($category_id ?? 0);
$view = ($view ?? 'grid') === 'list' ? 'list' : 'grid';
$board = $board ?? ['products' => [], 'categories' => [], 'suppliers' => [], 'summary' => []];
$products = $board['products'] ?? [];
$filterCategories = $board['categories'] ?? [];
$allCategories = $categories ?? [];
$suppliers = $board['suppliers'] ?? [];
$summary = $board['summary'] ?? [];
$allCount = (int) ($summary['products'] ?? 0);
$openNew = !empty($open_new);

$query = static function (array $overrides) use ($tab, $q, $stock, $sort, $categoryId, $view): string {
    $params = array_filter([
        'tab' => $tab !== 'products' ? $tab : '',
        'q' => $q,
        'stock' => $stock,
        'sort' => $sort !== ($tab === 'stock' ? 'stock' : 'sold') ? $sort : '',
        'category_id' => $categoryId ?: '',
        'view' => $view !== 'grid' ? $view : '',
    ], static fn ($value) => $value !== '' && $value !== 0 && $value !== null);
    foreach ($overrides as $key => $value) {
        if ($value === '' || $value === 0 || $value === null) {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }
    $qs = http_build_query($params);
    return 'admin/products' . ($qs !== '' ? '?' . $qs : '');
};

$catIcon = static function (string $name): string {
    $key = strtolower($name);
    if (str_contains($key, 'fashion') || str_contains($key, 'textile') || str_contains($key, 'apparel')) {
        return 'textile';
    }
    if (str_contains($key, 'home') || str_contains($key, 'living') || str_contains($key, 'furniture')) {
        return 'sofa';
    }
    if (str_contains($key, 'pantry') || str_contains($key, 'food') || str_contains($key, 'bath')) {
        return 'drop';
    }
    if (str_contains($key, 'tech') || str_contains($key, 'light')) {
        return 'lamp';
    }
    if (str_contains($key, 'ceramic')) {
        return 'vase';
    }
    return 'grid';
};

$subtitle = (int) ($summary['products'] ?? 0) . ' products from ' . (int) ($summary['suppliers'] ?? 0) . ' suppliers · '
    . money((int) ($summary['stock_value'] ?? 0)) . ' on the shelves at cost · '
    . (int) ($summary['under_par'] ?? 0) . ' at or under par';
$tones = ['peach', 'sage', 'cream', 'sky', 'lilac', 'sand'];
?>
<div class="board-page catalogue-page">
    <header class="board-hero">
        <div>
            <h1>Catalogue</h1>
            <p><?= e($subtitle) ?></p>
        </div>
        <div class="board-hero-actions">
            <?php if ($tab === 'stock'): ?>
                <form method="post" action="<?= e(url('admin/products/reorder')) ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="return_tab" value="stock">
                    <button class="btn btn-ghost board-ghost" type="submit"><?= admin_icon('inventory') ?> Reorder all low</button>
                </form>
            <?php else: ?>
                <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/products?tab=stock')) ?>"><?= admin_icon('inventory') ?> Stock</a>
            <?php endif; ?>
            <a class="btn btn-terracotta" href="<?= e(url('admin/products/new')) ?>">+ New product</a>
        </div>
    </header>

    <nav class="board-tabs">
        <a href="<?= e(url('admin/products')) ?>" class="<?= $tab === 'products' ? 'is-active' : '' ?>">Products</a>
        <a href="<?= e(url('admin/products?tab=stock')) ?>" class="<?= $tab === 'stock' ? 'is-active' : '' ?>">Stock<?php if (!empty($summary['under_par'])): ?> <b><?= (int) $summary['under_par'] ?></b><?php endif; ?></a>
        <a href="<?= e(url('admin/products?tab=suppliers')) ?>" class="<?= $tab === 'suppliers' ? 'is-active' : '' ?>">Suppliers</a>
    </nav>

    <?php if ($tab === 'products'): ?>
        <div class="catalogue-tools">
            <div class="cat-pills catalogue-category-pills">
                <a href="<?= e(url($query(['category_id' => 0]))) ?>" class="<?= $categoryId === 0 ? 'is-active' : '' ?>"><?= admin_icon('grid') ?> All <b><?= $allCount ?></b></a>
                <?php foreach ($filterCategories as $category): ?>
                    <a href="<?= e(url($query(['category_id' => (int) $category['id']]))) ?>" class="<?= $categoryId === (int) $category['id'] ? 'is-active' : '' ?>">
                        <?= admin_icon($catIcon((string) $category['name'])) ?>
                        <?= e((string) $category['name']) ?>
                        <b><?= (int) $category['count'] ?></b>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="catalogue-tools-right">
                <form class="board-search" method="get" action="<?= e(url('admin/products')) ?>">
                    <?php if ($categoryId): ?><input type="hidden" name="category_id" value="<?= $categoryId ?>"><?php endif; ?>
                    <?= admin_icon('search') ?>
                    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name or SKU">
                </form>
                <form method="get" action="<?= e(url('admin/products')) ?>">
                    <?php if ($categoryId): ?><input type="hidden" name="category_id" value="<?= $categoryId ?>"><?php endif; ?>
                    <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                    <select name="sort" onchange="this.form.submit()">
                        <option value="sold" <?= $sort === 'sold' ? 'selected' : '' ?>>Best sellers</option>
                        <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
                        <option value="price" <?= $sort === 'price' ? 'selected' : '' ?>>Price</option>
                    </select>
                </form>
                <div class="view-toggle">
                    <a href="<?= e(url($query(['view' => 'grid']))) ?>" class="<?= $view === 'grid' ? 'is-active' : '' ?>" aria-label="Grid"><?= admin_icon('grid') ?></a>
                    <a href="<?= e(url($query(['view' => 'list']))) ?>" class="<?= $view === 'list' ? 'is-active' : '' ?>" aria-label="List"><?= admin_icon('inventory') ?></a>
                </div>
            </div>
        </div>

        <?php $persistent_banner_types = ['stock', 'payment']; require ROOT_PATH . '/app/views/admin/partials/persistent-banners.php'; ?>
        <?php if (!$products): ?>
            <p class="muted">No products match this view.</p>
        <?php elseif ($view === 'list'): ?>
            <article class="board-card">
                <table class="insight-table">
                    <thead><tr><th>Product</th><th>Category</th><th class="num">Price</th><th class="num">Margin</th><th class="num">Stock</th><th class="num">Sold, 14 days</th></tr></thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <?php
                            $stockNow = (int) $product['stock'];
                            $stockClass = $stockNow <= 0 ? 'is-out' : (!empty($product['low']) ? 'is-low' : 'is-ok');
                            $stockLabel = $stockNow <= 0 ? 'Sold out' : (!empty($product['low']) ? 'Low · ' . number_format($stockNow) . ' left' : number_format($stockNow) . ' in stock');
                            $sub = trim((string) ($product['sku'] ?? ''));
                            $desc = trim((string) ($product['description'] ?? ''));
                            if ($desc !== '') {
                                $sub = $sub !== '' ? $sub . ' · ' . $desc : $desc;
                            }
                            ?>
                            <tr>
                                <td>
                                    <a class="insight-product" href="<?= e(url('admin/products/' . $product['id'] . '/edit')) ?>">
                                        <?php if (!empty($product['image'])): ?>
                                            <img class="insight-thumb" src="<?= e(uploaded((string) $product['image'])) ?>" alt="">
                                        <?php else: ?>
                                            <span class="insight-thumb"><?= admin_icon($catIcon((string) ($product['category_name'] ?? ''))) ?></span>
                                        <?php endif; ?>
                                        <span>
                                            <b><?= e((string) $product['name']) ?></b>
                                            <small><?= e($sub !== '' ? $sub : '—') ?></small>
                                        </span>
                                    </a>
                                </td>
                                <td class="muted"><?= e((string) ($product['category_name'] ?? '—')) ?></td>
                                <td class="num"><?= e(money((int) ($product['display_price'] ?? $product['price']))) ?></td>
                                <td class="num"><?= $product['margin'] === null ? '—' : ((int) $product['margin'] . '%') ?></td>
                                <td class="num"><span class="list-stock-pill <?= $stockClass ?>"><?= e($stockLabel) ?></span></td>
                                <td class="num"><?= (int) $product['sold_14'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </article>
        <?php else: ?>
            <div class="catalogue-grid">
                <?php foreach ($products as $product): ?>
                    <?php
                    $stockNow = (int) $product['stock'];
                    $price = (int) ($product['display_price'] ?? $product['price']);
                    $blurb = trim((string) ($product['brand_name'] ?? ''));
                    if (!empty($product['description'])) {
                        $blurb = $blurb !== '' ? $blurb . ' · ' . trim((string) $product['description']) : trim((string) $product['description']);
                    } elseif (!empty($product['category_name'])) {
                        $blurb = $blurb !== '' ? $blurb . ' · ' . $product['category_name'] : (string) $product['category_name'];
                    }
                    ?>
                    <a class="catalogue-card" href="<?= e(url('admin/products/' . $product['id'] . '/edit')) ?>">
                        <div class="catalogue-photo">
                            <?php if (!empty($product['image'])): ?>
                                <img src="<?= e(uploaded((string) $product['image'])) ?>" alt="">
                            <?php else: ?>
                                <span><?= admin_icon($catIcon((string) ($product['category_name'] ?? ''))) ?></span>
                            <?php endif; ?>
                            <?php if ($stockNow <= 0): ?>
                                <em class="is-out">Sold out</em>
                            <?php elseif (!empty($product['low'])): ?>
                                <em class="is-low"><?= $stockNow ?> left</em>
                            <?php endif; ?>
                            <?php if (!empty($product['sku'])): ?><i><?= e((string) $product['sku']) ?></i><?php endif; ?>
                        </div>
                        <div class="catalogue-card-body">
                            <div>
                                <strong><?= e((string) $product['name']) ?></strong>
                                <small><?= e($blurb !== '' ? $blurb : 'On the shelf') ?></small>
                            </div>
                            <b><?= e(money($price)) ?></b>
                        </div>
                        <div class="catalogue-card-foot">
                            <span><?= $product['margin'] === null ? '—' : ((int) $product['margin'] . '% margin') ?></span>
                            <span><?= (int) $product['sold_14'] ?> sold, 14 days</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php elseif ($tab === 'stock'): ?>
        <section class="stock-kpis">
            <article><span>Stock value at cost</span><strong><?= e(money((int) ($summary['stock_value'] ?? 0))) ?></strong></article>
            <article><span>At or under par</span><strong class="is-warn"><?= (int) ($summary['under_par'] ?? 0) ?></strong></article>
            <article><span>On order</span><strong><?= (int) ($summary['on_order'] ?? 0) ?></strong></article>
            <article><span>Units on the shelves</span><strong><?= (int) ($summary['units'] ?? 0) ?></strong></article>
        </section>
        <?php $persistent_banner_types = ['stock', 'payment']; require ROOT_PATH . '/app/views/admin/partials/persistent-banners.php'; ?>
        <article class="board-card stock-card">
            <div class="board-card-head stock-head">
                <div>
                    <h2>Every product</h2>
                    <p>Bar fills at three times par · speed is the last 14 days · red cover runs out before a reorder could land</p>
                </div>
                <div class="range-pills">
                    <a href="<?= e(url($query(['stock' => '', 'tab' => 'stock']))) ?>" class="<?= $stock === '' ? 'is-active' : '' ?>">All <b><?= $allCount ?></b></a>
                    <a href="<?= e(url($query(['stock' => 'low', 'tab' => 'stock']))) ?>" class="<?= $stock === 'low' ? 'is-active' : '' ?>">Low <b><?= (int) ($summary['low'] ?? 0) ?></b></a>
                    <a href="<?= e(url($query(['stock' => 'out', 'tab' => 'stock']))) ?>" class="<?= $stock === 'out' ? 'is-active' : '' ?>">Sold out <b><?= (int) ($summary['out'] ?? 0) ?></b></a>
                    <a href="<?= e(url($query(['stock' => 'on_order', 'tab' => 'stock']))) ?>" class="<?= $stock === 'on_order' ? 'is-active' : '' ?>">On order <b>0</b></a>
                </div>
            </div>
            <table class="insight-table stock-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="num">On hand</th>
                        <th></th>
                        <th class="num">Par</th>
                        <th class="num">On order</th>
                        <th class="num">Per day</th>
                        <th class="num">Days of cover</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$products): ?>
                        <tr><td colspan="8" class="empty">Nothing in this stock view.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($products as $product): ?>
                        <?php
                        $onHand = (int) $product['stock'];
                        $par = max(1, (int) $product['par']);
                        $fill = min(100, (int) round(($onHand / ($par * 3)) * 100));
                        $cover = (int) $product['days_cover'];
                        $coverTone = $onHand <= 0 ? 'out' : ($cover <= 3 ? 'low' : 'ok');
                        $coverLabel = $onHand <= 0 ? 'Empty' : ($cover >= 99 ? '99+ days' : ($cover . ' days'));
                        ?>
                        <tr>
                            <td>
                                <a class="insight-product" href="<?= e(url('admin/products/' . $product['id'] . '/edit')) ?>">
                                    <?php if (!empty($product['image'])): ?>
                                        <img src="<?= e(uploaded((string) $product['image'])) ?>" alt="">
                                    <?php else: ?>
                                        <span class="insight-thumb"><?= admin_icon('bag') ?></span>
                                    <?php endif; ?>
                                    <span>
                                        <b><?= e((string) $product['name']) ?></b>
                                        <small><?= e((($product['sku'] ?? '') !== '' ? $product['sku'] : 'No SKU') . ' · ' . ($product['category_name'] ?? '')) ?></small>
                                    </span>
                                </a>
                            </td>
                            <td class="num"><?= $onHand ?></td>
                            <td><span class="stock-bar<?= $onHand <= $par ? ' is-low' : '' ?>"><i style="width:<?= $fill ?>%"></i></span></td>
                            <td class="num"><?= (int) $product['par'] ?></td>
                            <td class="num">—</td>
                            <td class="num"><?= e(number_format((float) $product['per_day'], 1)) ?></td>
                            <td class="num"><span class="cover-pill is-<?= e($coverTone) ?>"><?= e($coverLabel) ?></span></td>
                            <td class="stock-actions">
                                <form method="post" action="<?= e(url('admin/products/reorder')) ?>">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="return_tab" value="stock">
                                    <input type="hidden" name="brand_id" value="<?= (int) ($product['brand_id'] ?? 0) ?>">
                                    <button class="btn btn-ghost" type="submit">Reorder...</button>
                                </form>
                                <button class="btn btn-ghost" type="button" data-count-stock="<?= (int) $product['id'] ?>" data-count-name="<?= e((string) $product['name']) ?>" data-count-stock-value="<?= $onHand ?>">Count</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </article>

    <?php else: ?>
        <div class="supplier-grid">
            <?php if (!$suppliers): ?>
                <p class="muted">No suppliers yet. Add a brand to group products here.</p>
            <?php endif; ?>
            <?php foreach ($suppliers as $i => $supplier): ?>
                <article class="supplier-card">
                    <header>
                        <span class="supplier-avatar tone-<?= e($tones[$i % count($tones)]) ?>"><?= e((string) $supplier['initials']) ?></span>
                        <div>
                            <strong><?= e((string) $supplier['name']) ?></strong>
                            <small><?= e((string) $supplier['place']) ?> · since <?= e((string) $supplier['since']) ?></small>
                        </div>
                        <em class="<?= (int) $supplier['low'] > 0 ? 'is-low' : 'is-ok' ?>"><?= (int) $supplier['low'] > 0 ? ((int) $supplier['low'] . ' low') : 'Stocked' ?></em>
                    </header>
                    <dl>
                        <div><dt>Contact</dt><dd><?= e((string) $supplier['contact']) ?></dd></div>
                        <div><dt>Email</dt><dd><?= e($supplier['email'] !== '' ? (string) $supplier['email'] : '—') ?></dd></div>
                        <div><dt>Lead time</dt><dd><?= e((string) $supplier['lead']) ?></dd></div>
                        <div><dt>Terms</dt><dd><?= e((string) $supplier['terms']) ?></dd></div>
                    </dl>
                    <div class="supplier-thumbs">
                        <?php foreach (array_slice($supplier['products'], 0, 6) as $item): ?>
                            <span class="<?= !empty($item['low']) || !empty($item['out']) ? 'is-low' : '' ?>">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="<?= e(uploaded((string) $item['image'])) ?>" alt="">
                                <?php else: ?>
                                    <?= admin_icon('bag') ?>
                                <?php endif; ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                    <div class="supplier-stats">
                        <div><span>Units on order</span><b><?= (int) $supplier['on_order'] ?></b></div>
                        <div><span>Open order value</span><b><?= e(money((int) $supplier['open_value'])) ?></b></div>
                    </div>
                    <footer>
                        <?php if ($supplier['email'] !== ''): ?>
                            <a class="btn btn-ghost" href="mailto:<?= e((string) $supplier['email']) ?>"><?= admin_icon('mail') ?> Email order</a>
                        <?php else: ?>
                            <a class="btn btn-ghost" href="<?= e(url('admin/brands')) ?>"><?= admin_icon('mail') ?> Email order</a>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('admin/products/reorder')) ?>">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="return_tab" value="suppliers">
                            <input type="hidden" name="brand_id" value="<?= (int) $supplier['id'] ?>">
                            <button class="btn btn-terracotta" type="submit" <?= (int) $supplier['low'] === 0 ? 'disabled' : '' ?>>
                                <?= admin_icon('bag') ?> Reorder low items<?= (int) $supplier['low'] > 0 ? ' (' . (int) $supplier['low'] . ')' : '' ?>
                            </button>
                        </form>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="board-page managed-page admin-form-page" id="catalogue-new-modal" <?= $openNew ? '' : 'hidden' ?>>
    <div class="pay-card new-product-card">
        <div class="pay-head">
            <div>
                <h2>New product</h2>
                <p>It shows up on the register straight away.</p>
            </div>
            <button type="button" class="icon-btn" data-new-product-close aria-label="Close">×</button>
        </div>
        <form class="new-product-form" method="post" action="<?= e(url('admin/products')) ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="quick" value="1">
            <input type="hidden" name="status" value="active">
            <label>Name
                <input type="text" name="name" required placeholder="e.g. Tide mug" autofocus>
            </label>
            <label>Material or size
                <input type="text" name="description" placeholder="e.g. Glazed stoneware, 350 ml">
            </label>
            <div class="new-product-grid">
                <label>Category
                    <select name="category_id" required>
                        <?php foreach ($allCategories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>"><?= e((string) $category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Supplier
                    <select name="brand_id">
                        <option value="">No supplier</option>
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?= (int) $brand['id'] ?>"><?= e((string) $brand['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Price
                    <input type="number" name="price" min="0" step="1" value="0.00" required>
                </label>
                <label>Cost
                    <input type="number" name="cost_price" min="0" step="1" value="0.00">
                </label>
                <label>On the shelf
                    <input type="number" name="stock" min="0" value="6">
                </label>
                <label>Reorder at
                    <input type="number" name="reorder_at" min="0" value="3">
                </label>
            </div>
            <div class="new-product-actions">
                <button class="btn btn-ghost" type="button" data-new-product-close>Cancel</button>
                <button class="btn btn-terracotta" type="submit">Add product</button>
            </div>
        </form>
    </div>
</div>

<div class="board-page managed-page admin-form-page" id="catalogue-count-modal" hidden>
    <div class="pay-card new-product-card">
        <div class="pay-head">
            <div>
                <h2>Count stock</h2>
            </div>
            <button type="button" class="icon-btn" data-count-close aria-label="Close">×</button>
        </div>
        <form class="new-product-form" method="post" action="<?= e(url('admin/products/count')) ?>">
            <?= Csrf::field() ?>
            <p class="muted" data-count-title>Update the units on the shelf.</p>
            <input type="hidden" name="product_id" value="" data-count-id>
            <label>On the shelf
                <input type="number" name="stock" min="0" value="0" data-count-input>
            </label>
            <div class="new-product-actions">
                <button class="btn btn-ghost" type="button" data-count-close>Cancel</button>
                <button class="btn btn-terracotta" type="submit">Save count</button>
            </div>
        </form>
    </div>
</div>
