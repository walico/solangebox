<form method="post" action="<?= e(url('superadmin/login')) ?>" class="stack-form auth-form">
    <?= Csrf::field() ?>
    <label>Username
        <input type="text" name="username" value="<?= e(old('username')) ?>" required autofocus autocomplete="username">
    </label>
    <label>Password
        <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button class="btn btn-gold" type="submit">Sign in</button>
    <p class="muted" style="margin:0;font-size:0.85rem"><a href="<?= e(url('forgot')) ?>">Forgot password?</a></p>
</form>
