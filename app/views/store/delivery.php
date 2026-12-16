<section class="page-head">
    <div class="container">
        <p class="eyebrow">Help</p>
        <h1>Delivery &amp; returns</h1>
    </div>
</section>
<section class="section section-tight">
    <div class="container narrow">
        <p class="lede">Orders are packed and sent across Malawi. You will get a WhatsApp message when your parcel is on the way.</p>
        <p>Most city orders arrive within 1–3 days. Returns are accepted within 7 days if the bottle is unused, sealed, and in its original condition. Message <?= e(whatsapp_number()) ?><?php if (setting('email')): ?> or write to <?= e(setting('email')) ?><?php endif; ?> and we will help you from there.</p>
        <p><a class="promo-link" href="<?= e(url('contact')) ?>">Contact us</a></p>
    </div>
</section>
