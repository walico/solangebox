<section class="land-login">
    <div class="land-login-card">
        <p class="land-kicker">Account</p>
        <h1>Forgot password</h1>
        <p class="land-lead">Enter your username or email. If the account exists, we send a reset link.</p>
        <form method="post" action="<?= e(url('forgot')) ?>" class="land-login-form">
            <?= Csrf::field() ?>
            <label for="forgot-login">Username or email</label>
            <input id="forgot-login" class="land-login-input" type="text" name="login" autocomplete="username" required>
            <button class="platform-trial" type="submit">Send reset link</button>
        </form>
        <p class="land-login-foot"><a href="<?= e(url('login')) ?>">Back to log in</a></p>
    </div>
</section>
