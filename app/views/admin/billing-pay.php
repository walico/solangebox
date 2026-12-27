<article class="dash-card" style="max-width:520px">
    <p class="muted">Sandbox subscription payment</p>
    <h2><?= e($invoice['number']) ?></h2>
    <p>Amount due <strong><?= e(platform_money($invoice['amount'])) ?></strong></p>
    <p class="muted">Approve to activate the package, or fail to simulate a declined mobile-money or card payment.</p>
    <form method="post" action="<?= e(url('admin/billing/pay/' . $invoice['payment_token'])) ?>" class="sandbox-actions">
        <?= Csrf::field() ?>
        <button class="btn btn-gold" type="submit" name="result" value="success">Approve payment</button>
        <button class="btn btn-ghost" type="submit" name="result" value="fail">Fail payment</button>
    </form>
</article>
