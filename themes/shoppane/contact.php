<section class="page-banner">
    <img src="<?= e(asset('images/kaleki-hero.jpg')) ?>" alt="">
    <div class="page-banner-shade"></div>
    <div class="page-banner-copy">
        <p class="eyebrow">Get in touch</p>
        <h1>Contact Us</h1>
        <p>Send us your list on WhatsApp <?= e(whatsapp_number()) ?>, or write here and we will come back to you.</p>
    </div>
</section>

<section class="section contact-section">
    <div class="contact-layout">
        <div class="contact-form-card">
            <h2>Send a message</h2>
            <p class="muted">We usually reply within one working day. For an order, WhatsApp is faster.</p>
            <form class="stack-form" action="<?= e(url('contact')) ?>" method="post">
                <?= Csrf::field() ?>
                <label>
                    Name
                    <input type="text" name="name" value="<?= e((string) old('name')) ?>" required>
                </label>
                <div class="form-grid">
                    <label>
                        Email
                        <input type="email" name="email" value="<?= e((string) old('email')) ?>" required>
                    </label>
                    <label>
                        Phone
                        <input type="tel" name="phone" value="<?= e((string) old('phone')) ?>">
                    </label>
                </div>
                <label>
                    Topic
                    <select name="topic">
                        <?php
                        $topic = (string) old('topic', 'general');
                        $topics = [
                            'general' => 'General question',
                            'order' => 'A scent list',
                            'product' => 'A bottle on the shelf',
                            'delivery' => 'Delivery & returns',
                        ];
                        foreach ($topics as $value => $label):
                        ?>
                            <option value="<?= e($value) ?>" <?= $topic === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Message
                    <textarea name="message" rows="6" required><?= e((string) old('message')) ?></textarea>
                </label>
                <div class="buy-actions">
                    <button class="btn btn-gold" type="submit">Send message</button>
                    <?php if (shop_addon_enabled('whatsapp')): ?>
                    <a class="btn btn-ghost" href="<?= e(whatsapp_url('Hello Kaleki, here is my list: ')) ?>">WhatsApp your list</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <aside class="contact-aside">
            <article class="contact-card">
                <h3>Order</h3>
                <?php if (shop_addon_enabled('whatsapp')): ?>
                <p><a href="<?= e(whatsapp_url('Hello Kaleki, here is my list: ')) ?>">WhatsApp <?= e(whatsapp_number()) ?></a></p>
                <?php endif; ?>
                <p class="muted">Send the scent names and sizes. We confirm what is on the shelf.</p>
            </article>
            <article class="contact-card">
                <h3>Call or write</h3>
                <ul class="contact-list">
                    <li><a href="tel:<?= e(preg_replace('/\s+/', '', (string) setting('phone'))) ?>"><?= e(setting('phone')) ?></a></li>
                    <?php if (setting('email')): ?>
                        <li><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></li>
                    <?php endif; ?>
                    <li><a href="<?= e(facebook_url()) ?>" target="_blank" rel="noopener noreferrer">Facebook</a></li>
                </ul>
            </article>
            <article class="contact-card">
                <h3>Visit</h3>
                <p><?= e(setting('address')) ?></p>
                <p class="muted">Message us on WhatsApp to arrange a pickup or a delivery.</p>
            </article>
        </aside>
    </div>
</section>

<section class="mid-banner">
    <img src="<?= e(asset('images/kaleki-poster.jpg')) ?>" alt="">
    <div class="mid-banner-shade"></div>
    <div class="mid-banner-copy">
        <p class="eyebrow">The shelf</p>
        <h2>Start with what’s in.</h2>
        <p>Parfum by Kaleki. Three bottles to begin the list, and room for the scents you ask for.</p>
        <a class="pill-btn" href="<?= e(url('shop')) ?>">
            Shop now
            <span class="arrow" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M7 17L17 7M9 7h8v8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
        </a>
    </div>
</section>
