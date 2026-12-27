<?php if (($_GET['ready'] ?? '') === '1'): ?>
    <div class="flash flash-ok">Your shop is ready. Sign in with the admin account you just created.</div>
<?php endif; ?>
<form method="post" action="<?= e(url('admin/login')) ?>" class="stack-form">
    <?= Csrf::field() ?>
    <label>Username
        <input type="text" name="username" value="<?= e(old('username')) ?>" required autofocus>
    </label>
    <label>Password
        <input type="password" name="password" required>
    </label>
    <button class="btn btn-gold" type="submit">Sign in</button>
    <p class="muted" style="margin:0;font-size:0.85rem"><a href="<?= e(url('admin/forgot')) ?>">Forgot password?</a></p>
    <p class="muted" style="margin:0;font-size:0.85rem">
        Need a new shop?
        <a href="<?= e(url('signup')) ?>">Create one</a>
    </p>
</form>
