<section class="land-login">
    <div class="land-login-card">
        <p class="land-kicker">Account</p>
        <h1>Reset password</h1>
        <?php if (empty($valid)): ?>
            <p class="land-lead">That reset link is invalid or has expired.</p>
            <p class="land-login-foot"><a href="<?= e(url('forgot')) ?>">Request a new link</a></p>
        <?php else: ?>
            <form method="post" action="<?= e(url('reset')) ?>" class="land-login-form">
                <?= Csrf::field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <label for="reset-password">New password</label>
                <input id="reset-password" class="land-login-input" type="password" name="password" minlength="8" autocomplete="new-password" required>
                <label for="reset-confirm">Confirm password</label>
                <input id="reset-confirm" class="land-login-input" type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
                <button class="platform-trial" type="submit">Save password</button>
            </form>
        <?php endif; ?>
    </div>
</section>
