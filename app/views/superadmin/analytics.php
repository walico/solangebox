<?php $delta = $analytics['gmv_delta'] ?? ['value' => 0]; ?>
<section class="kpi-row">
    <article class="dash-card">
        <p class="muted">GMV this month</p>
        <h2><?= e(platform_money($analytics['gmv_this_month'] ?? 0)) ?></h2>
        <p><?= e((string) ($delta['value'] ?? 0)) ?>% vs last month</p>
    </article>
    <article class="dash-card">
        <p class="muted">Orders this month</p>
        <h2><?= number_format((int) ($analytics['orders_this_month'] ?? 0)) ?></h2>
    </article>
    <article class="dash-card">
        <p class="muted">Trial to paid</p>
        <h2><?= e((string) ($analytics['conversion_rate'] ?? 0)) ?>%</h2>
        <p><?= (int) ($analytics['converted'] ?? 0) ?> of <?= (int) ($analytics['ever_trial'] ?? 0) ?> trials converted</p>
    </article>
    <article class="dash-card">
        <p class="muted">Churn</p>
        <h2><?= e((string) ($analytics['churn_rate'] ?? 0)) ?>%</h2>
        <p><?= (int) ($analytics['past_due'] ?? 0) ?> past due · <?= (int) ($analytics['disabled'] ?? 0) ?> suspended</p>
    </article>
</section>

<div class="admin-split" style="margin-top:24px">
    <article class="dash-card">
        <h2>Revenue by package</h2>
        <table class="data">
            <thead><tr><th>Package</th><th class="num">Collected</th></tr></thead>
            <tbody>
                <?php if (empty($analytics['revenue_by_package'])): ?>
                    <tr><td colspan="2" class="empty">No paid invoices yet.</td></tr>
                <?php endif; ?>
                <?php foreach (($analytics['revenue_by_package'] ?? []) as $row): ?>
                    <tr>
                        <td><?= e($row['name']) ?></td>
                        <td class="num"><?= e(platform_money($row['amount'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </article>
    <article class="dash-card">
        <h2>Shop mix</h2>
        <p>Active paid shops: <?= (int) ($analytics['paid_shops'] ?? 0) ?></p>
        <p>On trial: <?= (int) ($analytics['trialing'] ?? 0) ?></p>
        <p>Platform GMV: <?= e(platform_money($analytics['gmv'] ?? 0)) ?></p>
        <p>Growth target: <?= (int) ($analytics['target']['amount'] ?? 20) ?> active shops</p>
    </article>
</div>
