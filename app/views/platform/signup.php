<?php
$platform_name = $platform_name ?? 'Solange';
$tenant_base_domain = $tenant_base_domain ?? 'localhost';
$previewSlug = old('slug', 'your-shop');
if ($previewSlug === '') {
    $previewSlug = 'your-shop';
}
?>
<form method="post" action="<?= e(url('signup')) ?>" class="stack-form" id="signup-form">
    <?= Csrf::field() ?>
    <label>Shop name
        <input type="text" name="shop_name" value="<?= e(old('shop_name')) ?>" required maxlength="80" autofocus placeholder="Acme Scents">
    </label>
    <label>Subdomain
        <input type="text" name="slug" id="signup-slug" value="<?= e(old('slug')) ?>" maxlength="40" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="acme">
        <span class="muted" style="display:block;margin-top:6px;font-size:0.85rem">
            Your shop will open at
            <strong id="signup-host"><?= e($previewSlug) ?>.<?= e($tenant_base_domain) ?></strong>
        </span>
    </label>
    <label>Admin username
        <input type="text" name="username" value="<?= e(old('username')) ?>" required maxlength="60" autocomplete="username">
    </label>
    <label>Password
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
    </label>
    <label>Confirm password
        <input type="password" name="password_confirm" required minlength="8" autocomplete="new-password">
    </label>
    <button class="btn btn-gold" type="submit">Create shop</button>
    <p class="muted" style="margin:0;font-size:0.85rem">
        Already have a shop? Open its domain and go to Admin to sign in.
    </p>
</form>
<script>
(() => {
    const name = document.querySelector('input[name="shop_name"]');
    const slug = document.getElementById('signup-slug');
    const host = document.getElementById('signup-host');
    const base = <?= json_encode($tenant_base_domain, JSON_UNESCAPED_SLASHES) ?>;
    let slugTouched = <?= old('slug') !== '' ? 'true' : 'false' ?>;

    const toSlug = (value) => value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 40)
        .replace(/-+$/g, '');

    const render = () => {
        const value = (slug.value || 'your-shop').trim() || 'your-shop';
        host.textContent = value + '.' + base;
    };

    slug?.addEventListener('input', () => {
        slugTouched = true;
        render();
    });
    name?.addEventListener('input', () => {
        if (!slugTouched && slug) {
            slug.value = toSlug(name.value);
        }
        render();
    });
    render();
})();
</script>
