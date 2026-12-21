<?php $platformName = $platform_name ?? (string) config('platform.name', 'ShopPane'); ?>
<section class="land-login">
    <div class="land-login-card">
        <p class="land-kicker">Not found</p>
        <h1>That page is not on the <?= e($platformName) ?> site.</h1>
        <p class="land-lead">Go back to the home page, log in to your shop, or start a free trial.</p>
        <div class="land-actions">
            <a class="platform-trial" href="<?= e(url('signup')) ?>">Start free trial</a>
            <a class="platform-ghost" href="<?= e(url()) ?>"><?= e($platformName) ?> home</a>
        </div>
    </div>
</section>
