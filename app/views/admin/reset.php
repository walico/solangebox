<?php if (empty($valid)): ?>
    <p class="muted">That reset link is invalid or has expired.</p>
    <p><a href="<?= e(url('admin/forgot')) ?>">Request a new link</a></p>
<?php else: ?>
    <form method="post" action="<?= e(url('admin/reset')) ?>" class="stack-form">
        <?= Csrf::field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label>New password
            <input type="password" name="password" minlength="8" required>
        </label>
        <label>Confirm password
            <input type="password" name="password_confirm" minlength="8" required>
        </label>
        <button class="btn btn-gold" type="submit">Save password</button>
    </form>
<?php endif; ?>
