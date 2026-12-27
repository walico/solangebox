<form class="stack-form admin-form" method="post" action="<?= e(url('superadmin/shops')) ?>">
    <?= Csrf::field() ?>
    <label>Shop name
        <input type="text" name="shop_name" required maxlength="80" value="<?= e(old('shop_name')) ?>">
    </label>
    <label>Subdomain
        <input type="text" name="slug" maxlength="40" value="<?= e(old('slug')) ?>" placeholder="auto from shop name">
    </label>
    <label>Owner name
        <input type="text" name="admin_name" required maxlength="80" value="<?= e(old('admin_name')) ?>">
    </label>
    <label>Owner email
        <input type="email" name="email" required value="<?= e(old('email')) ?>">
    </label>
    <label>Owner phone
        <input type="text" name="phone" required value="<?= e(old('phone')) ?>">
    </label>
    <label>Username
        <input type="text" name="username" required maxlength="60" value="<?= e(old('username')) ?>">
    </label>
    <label>Password
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
    </label>
    <label>Confirm password
        <input type="password" name="password_confirm" required minlength="8" autocomplete="new-password">
    </label>
    <label>Package
        <select name="plan">
            <?php foreach ($plans as $plan): ?>
                <option value="<?= e($plan['slug']) ?>" <?= old('plan', 'starter') === $plan['slug'] ? 'selected' : '' ?>><?= e($plan['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="btn btn-gold" type="submit">Create shop</button>
</form>
