<?php
$platformName = $platform_name ?? 'ShopPane';
$tenantBase = $tenant_base_domain ?? 'localhost';
?>
<section class="land-login">
    <div class="land-login-card">
        <p class="land-kicker">Shop admin</p>
        <h1>Log in to your shop</h1>
        <p class="land-lead">Enter the shop web address you chose at setup. We will take you to that shop’s sign-in page.</p>
        <form method="post" action="<?= e(url('login')) ?>" class="land-login-form">
            <?= Csrf::field() ?>
            <label for="shop-address">Shop web address</label>
            <div class="land-login-row">
                <input id="shop-address" type="text" name="shop" value="<?= e(old('shop')) ?>" placeholder="your-shop" autocomplete="username" autocapitalize="off" spellcheck="false" required>
                <span>.<?= e($tenantBase) ?></span>
            </div>
            <button class="platform-trial" type="submit">Continue to log in</button>
        </form>
        <p class="land-login-foot">New here? <a href="<?= e(url('signup')) ?>">Start a free trial</a></p>
    </div>
</section>
