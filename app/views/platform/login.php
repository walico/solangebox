<section class="land-login">
    <div class="land-login-card">
        <p class="land-kicker">Log in</p>
        <h1>Welcome back</h1>
        <p class="land-lead">Sign in with your username and password.</p>
        <form method="post" action="<?= e(url('login')) ?>" class="land-login-form">
            <?= Csrf::field() ?>
            <label for="login-username">Username</label>
            <input id="login-username" class="land-login-input" type="text" name="username" value="<?= e(old('username')) ?>" autocomplete="username" autocapitalize="off" spellcheck="false" required>

            <label for="login-password">Password</label>
            <input id="login-password" class="land-login-input" type="password" name="password" autocomplete="current-password" required>

            <button class="platform-trial" type="submit">Log in</button>
        </form>
        <p class="land-login-foot"><a href="<?= e(url('forgot')) ?>">Forgot password?</a></p>
        <p class="land-login-foot">New here? <a href="<?= e(url('signup')) ?>">Start a free trial</a></p>
    </div>
</section>
