<?php
$pinUser = Auth::user() ?: [];
$hasPin = !empty($pinUser['pin_hash']);
$legacyPin = $hasPin && !empty($pinUser['pin_legacy']);
$usePassword = !$hasPin || $legacyPin;
?>
<div class="board-page managed-page employee-editor own-pin-page">
    <header class="board-hero">
        <div>
            <h1><?= $hasPin ? 'Change PIN' : 'Set PIN' ?></h1>
            <p>Choose the 4-digit PIN you use to unlock the till.</p>
        </div>
        <div class="board-hero-actions">
            <a class="btn btn-ghost board-ghost" href="<?= e(url('admin')) ?>">Back</a>
        </div>
    </header>
    <form class="managed-form employee-editor-layout" method="post" action="<?= e(url('admin/account/pin')) ?>" data-own-pin>
        <?= Csrf::field() ?>
        <div class="managed-form-main">
            <article class="board-card">
                <div class="board-card-head">
                    <div>
                        <h2>Your PIN</h2>
                        <p><?= $legacyPin ? 'PINs now use 4 digits. Enter your account password to replace your previous PIN.' : ($hasPin ? 'Enter your current PIN, then choose a new one.' : 'Enter your account password to set your first PIN.') ?></p>
                    </div>
                </div>
                <div class="own-pin-fields">
                    <?php if ($usePassword): ?>
                        <label>Account password
                            <input type="password" name="current_secret" autocomplete="current-password" required>
                        </label>
                    <?php else: ?>
                        <label>Current PIN
                            <input type="password" name="current_secret" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" autocomplete="off" required data-four-digit>
                        </label>
                    <?php endif; ?>
                    <label>New PIN
                        <input type="password" name="new_pin" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" autocomplete="new-password" placeholder="4 digits" required data-four-digit>
                    </label>
                    <label>Confirm new PIN
                        <input type="password" name="confirm_pin" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" autocomplete="new-password" placeholder="Repeat 4 digits" required data-four-digit>
                    </label>
                </div>
            </article>
        </div>
        <aside class="managed-form-side">
            <article class="board-card">
                <div class="board-card-head"><div><h2>Account security</h2></div></div>
                <p class="employee-note">After 3 consecutive incorrect PIN attempts, your account is locked. An admin can reset your PIN to unlock it.</p>
                <p class="employee-note">If you forgot your current PIN, ask an admin to reset it.</p>
            </article>
            <div class="managed-form-actions">
                <a class="btn btn-ghost board-ghost" href="<?= e(url('admin')) ?>">Cancel</a>
                <button class="btn btn-terracotta" type="submit">Save PIN</button>
            </div>
        </aside>
    </form>
</div>
<script>
document.querySelectorAll('[data-own-pin] [data-four-digit]').forEach((input) => {
    input.addEventListener('input', () => {
        input.value = input.value.replace(/[^0-9]/g, '').slice(0, 4);
    });
});
</script>
