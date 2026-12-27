<section class="page-head">
    <div class="container">
        <p class="eyebrow">The house</p>
        <h1>About Kaleki</h1>
    </div>
</section>
<section class="section section-tight">
    <div class="container narrow">
        <p class="lede"><?= nl2br(e(setting('about'))) ?></p>
        <p>Each bottle is Parfum by Kaleki, 50ml, with a white cap and a gold collar. Start with what is on the shelf, or send a longer list and we will tell you what we can pack.</p>
        <?php if (shop_addon_enabled('whatsapp')): ?>
        <p><a class="promo-link" href="<?= e(whatsapp_url('Hello Kaleki, here is my list: ')) ?>">WhatsApp <?= e(whatsapp_number()) ?></a></p>
        <?php endif; ?>
    </div>
</section>
