<section class="hero-banner hero-light" id="hero">
    <div class="hero-slide is-on">
        <img class="hero-photo" src="<?= e(asset('images/kaleki-hero.jpg')) ?>" alt="Three Parfum by Kaleki bottles on a beige shelf">
        <div class="hero-shade"></div>
        <div class="hero-copy">
            <h1>Kaleki.</h1>
            <p class="hero-lead">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 9v8H9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span>Start your list with what’s on the shelf. Parfum by Kaleki, 50ml, ready to order.</span>
            </p>
        </div>
    </div>
    <div class="hero-slide">
        <img class="hero-photo" src="<?= e(asset('images/kaleki-hero.jpg')) ?>" alt="">
        <div class="hero-shade"></div>
        <div class="hero-copy">
            <h1>Send your list.</h1>
            <p class="hero-lead">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7l10 10M17 9v8H9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span>WhatsApp <?= e(whatsapp_number()) ?> and we will pack the scents you want from the shelf.</span>
            </p>
        </div>
    </div>
    <div class="hero-navs">
        <button class="hero-nav prev" type="button" data-hero="-1" aria-label="Previous">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
        <button class="hero-nav next" type="button" data-hero="1" aria-label="Next">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    </div>
    <div class="hero-cta">
        <a class="pill-btn" href="<?= e(url('shop')) ?>">
            Shop the shelf
            <span class="arrow" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M7 17L17 7M9 7h8v8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
        </a>
        <?php if (shop_addon_enabled('whatsapp')): ?>
        <a class="hero-more" href="<?= e(whatsapp_url('Hello Kaleki, here is my list: ')) ?>">WhatsApp <?= e(whatsapp_number()) ?></a>
        <?php endif; ?>
    </div>
</section>

<section class="section shop-cats" id="categories">
    <header class="shop-cats-head">
        <h2>Shop by scent</h2>
        <a class="view-all" href="<?= e(url('collections')) ?>">View all categories</a>
    </header>
    <div class="cat-row">
        <?php foreach ($categories as $category): ?>
            <a class="cat-tile" href="<?= e(url('category/' . $category['slug'])) ?>">
                <span class="cat-icon">
                    <?php require theme_path('partials/category-icon'); ?>
                </span>
                <span class="cat-name"><?= e($category['name']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="promo-row">
        <a class="promo-card promo-sale" href="<?= e(url('shop')) ?>">
            <div>
                <h3>On the shelf</h3>
                <p>Valaya Exclusif, Grand Soir, and Le Male Elixir Absolu. 50ml.</p>
                <span class="promo-link">Shop parfum</span>
            </div>
            <span class="promo-glyph" aria-hidden="true">50</span>
        </a>
        <a class="promo-card promo-fresh" href="<?= e(url('collections')) ?>">
            <div>
                <h3>For her, for him</h3>
                <p>Start with a signature, then add the rest of the list.</p>
                <span class="promo-link">Browse scents</span>
            </div>
            <span class="promo-glyph" aria-hidden="true">+</span>
        </a>
        <?php if (shop_addon_enabled('whatsapp')): ?>
        <a class="promo-card promo-member" href="<?= e(whatsapp_url('Hello Kaleki, here is my list: ')) ?>">
            <div>
                <p class="promo-kicker">Order</p>
                <h3>Send us your list.</h3>
                <p>WhatsApp <?= e(whatsapp_number()) ?> and we will pack what’s on the shelf.</p>
            </div>
            <span class="promo-percent" aria-hidden="true">→</span>
        </a>
        <?php endif; ?>
    </div>
</section>

<section class="section browse" id="browse">
    <header class="section-head center">
        <h2>What’s on the shelf.</h2>
    </header>
    <div class="filter-pills" role="tablist">
        <button type="button" class="filter-pill is-active" data-filter="all">All</button>
        <?php foreach ($categories as $category): ?>
            <button type="button" class="filter-pill" data-filter="<?= e($category['slug']) ?>"><?= e($category['name']) ?></button>
        <?php endforeach; ?>
    </div>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <?php require theme_path('partials/product-card'); ?>
        <?php endforeach; ?>
    </div>
    <p class="empty filter-empty" hidden>Nothing in this category yet.</p>
</section>

<?php if (shop_addon_enabled('whatsapp')): ?>
<section class="mid-banner">
    <img src="<?= e(asset('images/kaleki-hero.jpg')) ?>" alt="">
    <div class="mid-banner-shade"></div>
    <div class="mid-banner-copy">
        <p class="eyebrow">Parfum by Kaleki</p>
        <h2>Send us your list.</h2>
        <p>Tell us the scents you want. We reply on WhatsApp <?= e(whatsapp_number()) ?> and pack the order.</p>
        <a class="pill-btn" href="<?= e(whatsapp_url('Hello Kaleki, here is my list: ')) ?>">
            Order on WhatsApp
            <span class="arrow" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M7 17L17 7M9 7h8v8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
        </a>
    </div>
</section>
<?php endif; ?>

<?php if (shop_addon_enabled('blog') && !empty($posts)): ?>
<section class="section our-blog">
    <header class="shop-cats-head">
        <h2>From the shelf</h2>
        <a class="view-all" href="<?= e(url('blog')) ?>">View all</a>
    </header>
    <div class="blog-row">
        <?php foreach ($posts as $post): ?>
            <article class="blog-card">
                <a class="blog-media" href="<?= e(url('blog/' . $post['slug'])) ?>">
                    <img src="<?= e($post['image']) ?>" alt="">
                </a>
                <div class="blog-copy">
                    <p class="blog-date"><?= e($post['date']) ?></p>
                    <h3><a href="<?= e(url('blog/' . $post['slug'])) ?>"><?= e($post['title']) ?></a></h3>
                    <p><?= e($post['excerpt']) ?></p>
                    <a class="promo-link" href="<?= e(url('blog/' . $post['slug'])) ?>">Read more</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
