<?php
$platformName = $platform_name ?? 'Solange';
$tenantBase = $tenant_base_domain ?? 'localhost';
$exampleUrl = $example_shop_url ?? tenant_absolute_url('kaleki.' . $tenantBase, '');
?>
<section class="platform-hero">
    <p class="detail-kicker">Multi-tenant commerce</p>
    <h1><?= e($platformName) ?> runs every shop from one system.</h1>
    <p class="lede">
        Each client gets their own storefront, products, and admin.
        Use the built-in Solange theme, or keep your own website and load the catalog through the API.
    </p>
    <div class="platform-actions">
        <a class="btn btn-gold" href="<?= e(url('signup')) ?>">Create your shop</a>
        <a class="btn btn-ghost" href="<?= e($exampleUrl) ?>">View Kaleki demo</a>
    </div>
</section>

<section class="platform-points">
    <article>
        <h2>One admin for each tenant</h2>
        <p>Clients sign in on their own domain and manage only their products, stock, orders, and settings.</p>
    </article>
    <article>
        <h2>Storefront or API</h2>
        <p>Launch with the shared theme, or point an existing website at the public product and order API.</p>
    </article>
    <article>
        <h2>Separate shop data</h2>
        <p>Every tenant has its own database and subdomain, like <code>your-shop.<?= e($tenantBase) ?></code>.</p>
    </article>
</section>
