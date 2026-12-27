<?php
$shop = setting('shop_name', 'Kaleki');
$tagline = setting('tagline', 'Start your list with what\'s on the shelf.');
$categories = $categories ?? Storefront::categories();
$success = flash('success');
$error = flash('error');
$returnPath = ltrim(current_path(), '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? $shop) === $shop ? $shop : ($title . ' · ' . $shop)) ?></title>
    <meta name="description" content="<?= e($tagline) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <?php ThemeService::renderHead(); ?>
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>">
</head>
<body class="store-body">
    <div class="sheet">
        <header class="site-header">
            <div class="topbar">
                <div class="brand-cluster">
                    <button class="icon-btn nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="Menu">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </button>
                    <a class="brand" href="<?= e(url()) ?>" aria-label="<?= e($shop) ?>">
                        <?php if ((string) setting('logo', '') !== ''): ?>
                            <img class="store-brand-logo" src="<?= e(uploaded((string) setting('logo', ''))) ?>" alt="<?= e((string) $shop) ?>" style="display:block;width:auto;max-width:180px;height:48px;object-fit:contain;object-position:left center">
                        <?php else: ?>
                            <span class="brand-wordmark">Kaleki</span>
                            <span class="brand-mark">K</span>
                        <?php endif; ?>
                    </a>
                </div>
                <div class="top-links">
                    <a class="icon-btn cart-link" href="<?= e(url('cart')) ?>" data-cart-open aria-label="Cart">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 8h11l-1 11h-9l-1-11z" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M9 8V7.2A3 3 0 0 1 12 4a3 3 0 0 1 3 3.2V8" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
                        <?php if (Cart::count() > 0): ?><span class="cart-count"><?= (int) Cart::count() ?></span><?php endif; ?>
                    </a>
                    <a class="icon-btn account-link" href="<?= e(url('about')) ?>" aria-label="Account">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M5.5 19.2c1.4-2.6 3.6-3.7 6.5-3.7s5.1 1.1 6.5 3.7" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                    </a>
                    <button class="icon-btn search-open" type="button" aria-label="Search" aria-controls="search-modal" aria-expanded="false">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.2" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="M16 16.5L20 20.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                    </button>
                </div>
            </div>
        </header>
            <nav class="site-nav" id="site-nav">
                <div class="drawer-head">
                    <button class="icon-btn nav-close" type="button" aria-label="Close menu">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </button>
                    <a href="<?= e(url()) ?>">
                        <span class="brand-wordmark"><?= e($shop) ?></span>
                    </a>
                </div>
                <div class="drawer-links">
                    <a href="<?= e(url()) ?>" class="<?= is_active('/') ? 'is-active' : '' ?>">Home</a>
                    <a href="<?= e(url('shop')) ?>" class="<?= is_active('shop') ? 'is-active' : '' ?>">Shop</a>
                    <a class="drawer-extra" href="<?= e(url('shop?sale=1')) ?>">Sale</a>
                    <a href="<?= e(url('collections')) ?>" class="<?= is_active('collections') || str_starts_with(current_path(), '/category/') ? 'is-active' : '' ?>">Collections</a>
                    <?php foreach ($categories as $navCat): ?>
                        <a class="drawer-extra <?= is_active('category/' . $navCat['slug']) ? 'is-active' : '' ?>" href="<?= e(url('category/' . $navCat['slug'])) ?>"><?= e($navCat['name']) ?></a>
                    <?php endforeach; ?>
                    <a href="<?= e(url('about')) ?>" class="<?= is_active('about') ? 'is-active' : '' ?>">About Us</a>
                    <?php if (shop_addon_enabled('blog')): ?>
                    <a href="<?= e(url('blog')) ?>" class="<?= is_active('blog') ? 'is-active' : '' ?>">Blog</a>
                    <?php endif; ?>
                    <a href="<?= e(url('contact')) ?>" class="<?= is_active('contact') ? 'is-active' : '' ?>">Contact Us</a>
                </div>
            </nav>
            <div class="nav-backdrop" hidden></div>
        <div class="search-modal" id="search-modal" hidden>
            <div class="search-modal-card" role="dialog" aria-modal="true" aria-labelledby="search-modal-title">
                <h2 id="search-modal-title">Search</h2>
                <form action="<?= e(url('search')) ?>" method="get">
                    <input type="search" name="q" placeholder="Search scents" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search">
                    <button class="btn btn-gold" type="submit">Search</button>
                </form>
                <button class="search-close" type="button" aria-label="Close search">&times;</button>
            </div>
        </div>

        <main>
            <?php if ($success || $error): ?>
                <div class="container flashes">
                    <?php if ($success): ?><div class="flash flash-ok"><?= e($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endif; ?>
                </div>
            <?php endif; ?>
            <?php require theme_path($content_template); ?>
        </main>

        <div class="site-end">
            <section class="newsletter" id="newsletter">
                <div class="newsletter-card">
                    <div class="newsletter-visual">
                        <img src="<?= e(asset('images/kaleki-hero.jpg')) ?>" alt="Parfum by Kaleki">
                    </div>
                    <div class="newsletter-copy">
                        <h2>The list</h2>
                        <p>Join the list and hear when a new scent lands on the shelf.</p>
                        <form class="newsletter-form" action="<?= e(url('newsletter')) ?>" method="post">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="return" value="<?= e($returnPath) ?>">
                            <label class="sr-only" for="newsletter-email">Your email</label>
                            <input id="newsletter-email" type="email" name="email" placeholder="Your Email" required>
                            <button type="submit">Send</button>
                        </form>
                    </div>
                </div>
            </section>

            <footer class="site-footer">
                <div class="container footer-grid">
                    <div class="footer-brand">
                        <a class="footer-word" href="<?= e(url()) ?>">Kaleki</a>
                    </div>
                    <div>
                        <h3>Quick Links</h3>
                        <ul>
                            <li><a href="<?= e(url('shop')) ?>">Shop</a></li>
                            <?php foreach ($categories as $footerCat): ?>
                                <li><a href="<?= e(url('category/' . $footerCat['slug'])) ?>"><?= e($footerCat['name']) ?></a></li>
                            <?php endforeach; ?>
                            <li><a href="<?= e(url('collections')) ?>">Collections</a></li>
                            <li><a href="<?= e(url('about')) ?>">About Us</a></li>
                            <li><a href="<?= e(url('delivery')) ?>">Delivery</a></li>
                        </ul>
                    </div>
                    <div>
                        <h3>Socials</h3>
                        <ul class="footer-social-list">
                            <li>
                                <a href="<?= e(instagram_url()) ?>" target="_blank" rel="noopener noreferrer">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8 3h8a5 5 0 0 1 5 5v8a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5V8a5 5 0 0 1 5-5zm8 1.8H8A3.2 3.2 0 0 0 4.8 8v8A3.2 3.2 0 0 0 8 19.2h8A3.2 3.2 0 0 0 19.2 16V8A3.2 3.2 0 0 0 16 4.8zM12 8.2A3.8 3.8 0 1 1 8.2 12 3.8 3.8 0 0 1 12 8.2zm0 1.6A2.2 2.2 0 1 0 14.2 12 2.2 2.2 0 0 0 12 9.8zM17.2 6.6a1 1 0 1 1-1 1 1 1 0 0 1 1-1z"/></svg>
                                    Instagram
                                </a>
                            </li>
                            <li>
                                <a href="<?= e(facebook_url()) ?>" target="_blank" rel="noopener noreferrer">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14.5 8.5V6.8c0-.7.5-1 1.1-1H17V3h-2.1C12.4 3 11 4.5 11 6.6v1.9H9v2.7h2V21h3.5v-9.8h2.3l.4-2.7h-2.7z"/></svg>
                                    Facebook
                                </a>
                            </li>
                            <?php if (shop_addon_enabled('whatsapp')): ?>
                            <li>
                                <a href="<?= e(whatsapp_url('Hello Kaleki, here is my list: ')) ?>">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12.1 3.2A8.7 8.7 0 0 0 4.6 16.3L3.4 20.6l4.4-1.2a8.7 8.7 0 0 0 4.3 1.1h.1a8.7 8.7 0 0 0 0-17.3zm5.1 12.3c-.2.6-1.2 1.1-1.7 1.2-.4.1-.9.1-1.5-.1-.3-.1-.7-.2-1.3-.5-2.2-1-3.6-3.2-3.7-3.3-.1-.2-.9-1.2-.9-2.3s.6-1.6.8-1.8c.2-.2.4-.3.6-.3h.4c.1 0 .3 0 .5.4.2.5.6 1.6.7 1.7.1.1.1.3 0 .4-.1.2-.2.3-.3.5l-.2.2c-.1.1-.2.2-.1.4.1.2.6 1 1.3 1.6.9.8 1.6 1 1.8 1.1.2.1.3.1.4-.1l.5-.6c.1-.2.3-.1.5-.1.2.1 1.3.6 1.5.7.2.1.3.2.4.3.1.2 0 .6-.2 1.2z"/></svg>
                                    WhatsApp
                                </a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <div class="footer-address">
                        <?php if (trim((string) setting('address')) !== ''): ?>
                            <p><?= nl2br(e((string) setting('address'))) ?></p>
                        <?php endif; ?>
                        <?php if (trim((string) setting('phone')) !== ''): ?>
                            <p><a href="tel:<?= e(preg_replace('/\s+/', '', (string) setting('phone'))) ?>"><?= e(setting('phone')) ?></a></p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="container footer-base">
                    <span>&copy; <?= date('Y') ?> <?= e($shop) ?>, All rights reserved.</span>
                    <?php if (shop_addon_enabled('whatsapp')): ?>
                    <a class="footer-chat" href="<?= e(whatsapp_url('Hello Kaleki, I need some help.')) ?>">
                        <span>Need Help? Chat with us!</span>
                        <span class="footer-wa" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path fill="currentColor" d="M12.1 3.2A8.7 8.7 0 0 0 4.6 16.3L3.4 20.6l4.4-1.2a8.7 8.7 0 0 0 4.3 1.1h.1a8.7 8.7 0 0 0 0-17.3zm5.1 12.3c-.2.6-1.2 1.1-1.7 1.2-.4.1-.9.1-1.5-.1-.3-.1-.7-.2-1.3-.5-2.2-1-3.6-3.2-3.7-3.3-.1-.2-.9-1.2-.9-2.3s.6-1.6.8-1.8c.2-.2.4-.3.6-.3h.4c.1 0 .3 0 .5.4.2.5.6 1.6.7 1.7.1.1.1.3 0 .4-.1.2-.2.3-.3.5l-.2.2c-.1.1-.2.2-.1.4.1.2.6 1 1.3 1.6.9.8 1.6 1 1.8 1.1.2.1.3.1.4-.1l.5-.6c.1-.2.3-.1.5-.1.2.1 1.3.6 1.5.7.2.1.3.2.4.3.1.2 0 .6-.2 1.2z"/></svg>
                        </span>
                    </a>
                    <?php endif; ?>
                </div>
            </footer>
        </div>
    </div>
    <?php require theme_path('partials/cart-drawer'); ?>
    <script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
