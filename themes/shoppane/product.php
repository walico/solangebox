<?php
$price = (int) ($product['display_price'] ?? (!empty($product['sale_price']) ? $product['sale_price'] : $product['price']));
$onSale = !empty($product['on_sale']) || $price < (int) $product['price'];
$main = $images[0]['path'] ?? null;
$stock = (int) ($product['stock'] ?? 0);
$address = trim(preg_replace('/\s+/', ' ', (string) setting('address')) ?? '');
$pickup = $address !== '' ? $address : (string) setting('shop_name', 'Kaleki');
$shop = (string) setting('shop_name', 'Kaleki');
$similar = $similar ?? [];
?>
<section class="section product-page">
    <div class="container product-layout">
        <div class="gallery">
            <div class="gallery-main">
                <?php if ($main): ?>
                    <img id="gallery-main" src="<?= e(uploaded($main)) ?>" alt="<?= e($product['name']) ?>">
                <?php else: ?>
                    <div class="media-fallback large"><?= e(substr($product['name'], 0, 1)) ?></div>
                <?php endif; ?>
            </div>
            <?php if (count($images) > 1): ?>
                <div class="gallery-thumbs">
                    <?php foreach ($images as $image): ?>
                        <button type="button" class="thumb" data-src="<?= e(uploaded($image['path'])) ?>">
                            <img src="<?= e(uploaded($image['path'])) ?>" alt="">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="buy-panel">
            <h1><?= e($product['name']) ?></h1>
            <p class="buy-price">
                <?php if ($onSale): ?>
                    <span class="buy-was"><?= e(money($product['price'])) ?></span>
                <?php endif; ?>
                <span><?= e(money($price)) ?></span>
                <?php if (!empty($product['is_flash']) && !empty($product['flash_ends_at'])): ?>
                    <span class="muted">Flash sale ends <?= e($product['flash_ends_at']) ?></span>
                <?php endif; ?>
            </p>
            <p class="star-row" aria-label="5 stars">
                <span aria-hidden="true">★★★★★</span>
            </p>

            <form method="post" action="<?= e(url('cart/add')) ?>" class="buy-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <input type="hidden" name="return" value="<?= e(store_return()) ?>">

                <?php if ($variants): ?>
                    <label>
                        Option
                        <select name="variant_id" required>
                            <option value="">Choose <?= e(option_prompt($product)) ?></option>
                            <?php foreach ($variants as $variant): ?>
                                <?php
                                $label = variant_label($variant);
                                $extra = (int) $variant['extra_price'];
                                $priceNote = $extra > 0 ? ' (+' . money($extra) . ')' : '';
                                ?>
                                <option value="<?= (int) $variant['id'] ?>">
                                    <?= e($label) ?><?= e($priceNote) ?>
                                    <?= (int) $variant['stock'] < 1 ? ' — out of stock' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>

                <p class="qty-caption">Quantity</p>
                <div class="qty-stepper">
                    <button type="button" data-qty="-1" aria-label="Decrease quantity">−</button>
                    <input type="number" name="qty" min="1" <?= $stock > 0 ? 'max="' . $stock . '"' : '' ?> value="1" aria-label="Quantity">
                    <button type="button" data-qty="1" aria-label="Increase quantity">+</button>
                </div>

                <div class="buy-actions">
                    <button class="btn buy-add" type="submit" name="stay" value="1" <?= $stock < 1 ? 'disabled' : '' ?>>
                        <?= $stock < 1 ? 'Out of stock' : 'Add to cart' ?>
                    </button>
                    <button class="btn buy-now" type="submit" name="buy_now" value="1" <?= $stock < 1 ? 'disabled' : '' ?>>Buy it now</button>
                </div>
            </form>

            <div class="pickup-card">
                <span class="pickup-check" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M5 12.5l4.2 4.2L19 7.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <div>
                    <strong>Pickup available at <?= e($pickup) ?></strong>
                    <p>Usually ready in 1 hour</p>
                    <a href="<?= e(url('contact')) ?>">View store information</a>
                </div>
            </div>

            <?php if (shop_addon_enabled('whatsapp')): ?>
            <a class="wa-buy" href="<?= e(whatsapp_url('Hello ' . $shop . ', I would like ' . $product['name'] . '.')) ?>">
                <span class="wa-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12.1 3.2A8.7 8.7 0 0 0 4.6 16.3L3.4 20.6l4.4-1.2a8.7 8.7 0 0 0 4.3 1.1h.1a8.7 8.7 0 0 0 0-17.3zm5.1 12.3c-.2.6-1.2 1.1-1.7 1.2-.4.1-.9.1-1.5-.1-.3-.1-.7-.2-1.3-.5-2.2-1-3.6-3.2-3.7-3.3-.1-.2-.9-1.2-.9-2.3s.6-1.6.8-1.8c.2-.2.4-.3.6-.3h.4c.1 0 .3 0 .5.4.2.5.6 1.6.7 1.7.1.1.1.3 0 .4-.1.2-.2.3-.3.5l-.2.2c-.1.1-.2.2-.1.4.1.2.6 1 1.3 1.6.9.8 1.6 1 1.8 1.1.2.1.3.1.4-.1l.5-.6c.1-.2.3-.1.5-.1.2.1 1.3.6 1.5.7.2.1.3.2.4.3.1.2 0 .6-.2 1.2z"/></svg>
                </span>
                <span>
                    <span class="wa-shop"><?= e($shop) ?> <span class="wa-online">Online</span></span>
                    <strong>Need Help? Buy on WhatsApp</strong>
                </span>
            </a>
            <?php endif; ?>

            <h2>About this product</h2>
            <?php if (trim((string) ($product['description'] ?? '')) !== ''): ?>
                <div class="about-copy"><?= nl2br(e($product['description'])) ?></div>
            <?php endif; ?>
            <?php foreach ($specs as $spec): ?>
                <p class="spec-line"><strong><?= e($spec['label']) ?>:</strong> <?= e($spec['value']) ?></p>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($similar): ?>
    <section class="similar">
        <h2>Similar products</h2>
        <div class="product-grid similar-grid">
            <?php foreach ($similar as $product): ?>
                <?php $shelf_card = false; require theme_path('partials/product-card'); ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
