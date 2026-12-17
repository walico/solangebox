<?php
$qty = max(1, (int) ($add_qty ?? 1));
$addClass = (string) ($add_class ?? 'bag-btn');
$addText = (string) ($add_text ?? '');
$addStock = (int) ($product['stock'] ?? 0);
$addLabel = $addText !== '' ? $addText : 'Add ' . (string) ($product['name'] ?? 'product') . ' to cart';
?>
<form class="card-add" method="post" action="<?= e(url('cart/add')) ?>">
    <?= Csrf::field() ?>
    <input type="hidden" name="product_id" value="<?= (int) ($product['id'] ?? 0) ?>">
    <input type="hidden" name="qty" value="<?= $qty ?>">
    <input type="hidden" name="stay" value="1">
    <input type="hidden" name="return" value="<?= e(store_return()) ?>">
    <button class="<?= e($addClass) ?>" type="submit" <?= $addStock < 1 ? 'disabled' : '' ?> aria-label="<?= e($addLabel) ?>">
        <?php if ($addText !== ''): ?>
            <?= e($addText) ?>
        <?php else: ?>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 8h11l-1 11h-9l-1-11z" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9 8V7.2A3 3 0 0 1 12 4a3 3 0 0 1 3 3.2V8" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
        <?php endif; ?>
    </button>
</form>
