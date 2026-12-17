<?php
$drawerItems = Cart::items();
$drawerTotal = 0;
$drawerIds = [];
$drawerSlugs = [];
foreach ($drawerItems as $item) {
    $drawerTotal += (int) $item['line_total'];
    $drawerIds[] = (int) ($item['product']['id'] ?? 0);
    $drawerSlugs[] = (string) ($item['product']['category_slug'] ?? '');
}
$drawerSimilar = $drawerItems ? Storefront::similar($drawerIds, $drawerSlugs, 4) : [];
$drawerOpen = (string) ($_GET['added'] ?? '') === '1';
?>
<div class="cart-drawer" id="cart-drawer" <?= $drawerOpen ? '' : 'hidden' ?>>
    <button type="button" class="cart-drawer-backdrop" data-cart-close aria-label="Close cart"></button>
    <aside class="cart-drawer-panel" role="dialog" aria-modal="true" aria-labelledby="cart-drawer-title">
        <div class="cart-drawer-head">
            <h2 id="cart-drawer-title">Cart</h2>
            <button type="button" class="cart-drawer-close" data-cart-close aria-label="Close">×</button>
        </div>

        <?php if (!$drawerItems): ?>
            <p class="empty">Your cart is empty.</p>
            <a class="btn buy-now" href="<?= e(url('shop')) ?>">Continue shopping</a>
        <?php else: ?>
            <?php if ($drawerOpen): ?><p class="cart-drawer-note">Added to your cart.</p><?php endif; ?>
            <div class="cart-drawer-items">
                <?php foreach ($drawerItems as $item): ?>
                    <div class="cart-drawer-item">
                        <div class="cart-media">
                            <?php if ($item['image']): ?>
                                <img src="<?= e(uploaded($item['image'])) ?>" alt="">
                            <?php endif; ?>
                        </div>
                        <div>
                            <h3><a href="<?= e(url('product/' . $item['product']['slug'])) ?>"><?= e($item['product']['name']) ?></a></h3>
                            <?php if ($item['label']): ?><p class="muted"><?= e($item['label']) ?></p><?php endif; ?>
                            <p><?= (int) $item['qty'] ?> × <?= e(money($item['unit_price'])) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="cart-drawer-total">Total <strong><?= e(money($drawerTotal)) ?></strong></p>
            <div class="cart-drawer-actions">
                <a class="btn buy-add" href="<?= e(url('cart')) ?>">View cart</a>
                <a class="btn buy-now" href="<?= e(url('checkout')) ?>">Checkout</a>
            </div>

            <?php if ($drawerSimilar): ?>
                <div class="drawer-similar">
                    <h3>Similar products</h3>
                    <?php foreach ($drawerSimilar as $product): ?>
                        <?php
                        $image = $product['images'][0]['path'] ?? null;
                        $onSale = !empty($product['sale_price']) && (int) $product['sale_price'] < (int) $product['price'];
                        $amount = $onSale ? (int) $product['sale_price'] : (int) $product['price'];
                        ?>
                        <div class="drawer-similar-item">
                            <a class="cart-media" href="<?= e(url('product/' . $product['slug'])) ?>">
                                <?php if ($image): ?><img src="<?= e(uploaded($image)) ?>" alt=""><?php endif; ?>
                            </a>
                            <div>
                                <h3><a href="<?= e(url('product/' . $product['slug'])) ?>"><?= e($product['name']) ?></a></h3>
                                <p><?= e(money($amount)) ?></p>
                            </div>
                            <?php
                            $add_class = 'bag-btn';
                            $add_text = '';
                            require theme_path('partials/add-to-cart');
                            ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </aside>
</div>
