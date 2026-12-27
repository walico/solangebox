<form method="post" action="<?= e(url('admin/forgot')) ?>" class="stack-form">
    <?= Csrf::field() ?>
    <label>Username or email
        <input type="text" name="login" required>
    </label>
    <button class="btn btn-gold" type="submit">Send reset link</button>
    <p class="muted" style="margin:0;font-size:0.85rem"><a href="<?= e(url('admin/login')) ?>">Back to sign in</a></p>
</form>
