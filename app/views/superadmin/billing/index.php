<section class="kpi-row" style="margin-bottom:16px">
    <article class="dash-card"><p class="muted">Paying MRR</p><strong><?= e(platform_money($mrr)) ?></strong></article>
    <article class="dash-card"><p class="muted">Collected this month</p><strong><?= e(platform_money($collected)) ?></strong></article>
    <article class="dash-card"><p class="muted">Open invoices</p><strong><?= (int) $open_count ?></strong></article>
    <article class="dash-card"><p class="muted">Past due shops</p><strong><?= (int) $past_due ?></strong></article>
</section>
<div class="admin-toolbar">
    <form method="get" action="<?= e(url('superadmin/billing')) ?>">
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search invoices or shops">
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach (['open', 'paid', 'failed', 'void'] as $status): ?>
                <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-ghost" type="submit">Filter</button>
    </form>
</div>
<table class="data">
    <thead>
        <tr><th>Invoice</th><th>Shop</th><th class="num">Amount</th><th>Status</th><th>Due</th><th></th></tr>
    </thead>
    <tbody>
        <?php if (!$invoices): ?>
            <tr><td colspan="6" class="empty">No invoices match this view.</td></tr>
        <?php endif; ?>
        <?php foreach ($invoices as $invoice): ?>
            <tr>
                <td><?= e($invoice['number']) ?></td>
                <td><?= e($invoice['shop_name']) ?><br><span class="muted"><?= e($invoice['shop_slug']) ?></span></td>
                <td class="num"><?= e(platform_money($invoice['amount'])) ?></td>
                <td><span class="badge badge-<?= e($invoice['status'] === 'paid' ? 'paid' : ($invoice['status'] === 'open' ? 'pending' : 'failed')) ?>"><?= e($invoice['status']) ?></span></td>
                <td><?= e((string) ($invoice['due_at'] ?? '—')) ?></td>
                <td><a href="<?= e(url('superadmin/billing/' . $invoice['id'])) ?>">Open</a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
