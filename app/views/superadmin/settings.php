<form class="stack-form admin-form" method="post" action="<?= e(url('superadmin/settings')) ?>">
    <?= Csrf::field() ?>
    <label>Full name
        <input type="text" name="full_name" value="<?= e($user['full_name'] ?? '') ?>">
    </label>
    <label>Email
        <input type="email" name="email" value="<?= e($user['email'] ?? '') ?>">
    </label>
    <?php if (SuperAuth::role() === 'owner'): ?>
        <label>Active shop target
            <input type="number" name="shop_target" min="1" value="<?= e((string) ($shop_target ?? 20)) ?>">
        </label>
    <?php endif; ?>
    <h2>Password</h2>
    <label>Current password
        <input type="password" name="current_password" autocomplete="current-password">
    </label>
    <label>New password
        <input type="password" name="new_password" minlength="8" autocomplete="new-password">
    </label>
    <label>Confirm new password
        <input type="password" name="confirm_password" minlength="8" autocomplete="new-password">
    </label>
    <button class="btn btn-gold" type="submit">Save settings</button>
</form>
