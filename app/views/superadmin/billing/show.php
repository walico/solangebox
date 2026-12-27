<div class="admin-split">
    <article class="dash-card">
        <h2><?= e($invoice['number']) ?></h2>
        <p>Shop: <a href="<?= e(url('superadmin/shops/' . $invoice['shop_id'])) ?>"><?= e($invoice['shop_name']) ?></a></p>
        <p>Amount: <?= e(platform_money($invoice['amount'])) ?></p>
        <p>Status: <span class="badge badge-<?= e($invoice['status'] === 'paid' ? 'paid' : 'pending') ?>"><?= e($invoice['status']) ?></span></p>
        <p>Period: <?= e((string) ($invoice['period_start'] ?? '—')) ?> – <?= e((string) ($invoice['period_end'] ?? '—')) ?></p>
        <p>Due: <?= e((string) ($invoice['due_at'] ?? '—')) ?></p>
        <?php if (!empty($invoice['paid_at'])): ?>
            <p>Paid: <?= e((string) $invoice['paid_at']) ?></p>
        <?php endif; ?>
    </article>
    <?php if ($invoice['status'] === 'open'): ?>
        <form class="stack-form" method="post" action="<?= e(url('superadmin/billing/' . $invoice['id'] . '/paid')) ?>">
            <?= Csrf::field() ?>
            <h2>Record payment</h2>
            <p class="muted">Use this when the shop paid by mobile money, bank transfer, or cash and you have confirmed it.</p>
            <button class="btn btn-gold" type="submit">Mark paid</button>
        </form>
    <?php endif; ?>
</div>
