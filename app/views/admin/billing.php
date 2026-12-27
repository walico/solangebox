<?php
$status = (string) ($billing['billing_status'] ?? 'trial');
$open = $billing['open_invoice'] ?? null;
$upgradeOpen = $billing['open_upgrade'] ?? null;
$days = $status === 'trial' ? ($billing['trial_days_left'] ?? null) : ($billing['period_days_left'] ?? null);
$isOwner = (Auth::user()['role'] ?? '') === 'owner';
$currentId = (int) ($billing['plan_id'] ?? 0);
$currentPrice = (int) ($billing['price_monthly'] ?? 0);
$scheduledId = (int) ($billing['scheduled_plan_id'] ?? 0);
$scheduled = $scheduledId > 0 ? Plan::find($scheduledId) : null;
$catalog = Feature::catalog();
$billDate = static function ($value, string $fallback = '—'): string {
    if ($value === null || $value === '') return $fallback;
    $ts = strtotime((string) $value);
    return $ts ? date('j M Y', $ts) : (string) $value;
};
$currentUsage = $usage[$currentId] ?? (reset($usage) ?: ['users' => 0, 'products' => 0]);
$invoices = $billing['invoices'] ?? [];
$dueAmount = (int) ($open['amount'] ?? 0);
if ($upgradeOpen && (int) $upgradeOpen['id'] !== (int) ($open['id'] ?? 0)) {
    $dueAmount += (int) $upgradeOpen['amount'];
}
$endDate = $status === 'trial' ? ($billing['trial_ends_at'] ?? ($billing['current_period_end'] ?? null)) : ($billing['current_period_end'] ?? null);
?>
<div class="board-page rd-page billing-page">
    <header class="board-hero">
        <div>
            <h1>Billing</h1>
            <p>Manage your shop’s package, usage and invoices.</p>
        </div>
        <div class="board-hero-actions">
            <a class="btn btn-ghost board-ghost" href="#billing-invoices">View invoices</a>
            <a class="btn btn-terracotta board-export" href="#billing-plans">Compare packages</a>
        </div>
    </header>

    <nav class="board-tabs" aria-label="Billing sections">
        <a class="is-active" href="#billing-overview">Overview</a>
        <a href="#billing-plans">Packages <b><?= count($plans) ?></b></a>
        <a href="#billing-invoices">Invoices <b><?= count($invoices) ?></b></a>
    </nav>

    <?php if ($scheduled): ?>
        <div class="rd-notice ui-banner-info">
            <?= banner_icon('info') ?>
            <div><strong>Scheduled change</strong><p>Your shop moves to <?= e($scheduled['name']) ?> at the next period.</p></div>
            <?php if ($isOwner): ?>
                <form method="post" action="<?= e(url('admin/billing/downgrade/cancel')) ?>">
                    <?= Csrf::field() ?>
                    <button class="btn btn-ghost board-ghost" type="submit">Keep current package</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="rd-billing-overview" id="billing-overview">
        <section class="rd-card rd-subscription">
            <div class="rd-card-head">
                <span class="rd-eyebrow">Current subscription</span>
                <span class="rd-badge <?= in_array($status, ['active', 'trial'], true) ? 'rd-badge-primary' : 'is-pending' ?>"><?= e(ucfirst(str_replace('_', ' ', $status))) ?></span>
            </div>
            <div class="rd-subscription-main">
                <div>
                    <h2><?= e($billing['plan_name'] ?? 'Package') ?></h2>
                    <p><strong><?= e(platform_money($currentPrice)) ?></strong> / month</p>
                </div>
                <div class="rd-period">
                    <?php if ($days !== null): ?><strong><?= (int) $days ?> day<?= (int) $days === 1 ? '' : 's' ?> left</strong><?php endif; ?>
                    <?php if ($endDate): ?><span><?= $status === 'trial' ? 'Trial ends' : 'Period ends' ?> <?= e($billDate($endDate)) ?></span><?php endif; ?>
                </div>
            </div>
            <div class="rd-usage">
                <?php foreach (['users' => ['Users', 'max_users'], 'products' => ['Products', 'max_products']] as $usageKey => [$usageLabel, $limitKey]): ?>
                    <?php
                    $used = (int) ($currentUsage[$usageKey] ?? 0);
                    $max = (int) ($billing[$limitKey] ?? -1);
                    $pct = $max < 0 ? 0 : ($max === 0 ? ($used > 0 ? 100 : 0) : min(100, (int) round($used / $max * 100)));
                    ?>
                    <div>
                        <div class="rd-usage-label"><span><?= e($usageLabel) ?></span><strong><?= number_format($used) ?> / <?= $max < 0 ? 'Unlimited' : number_format($max) ?></strong></div>
                        <?php if ($max >= 0): ?>
                            <div class="rd-meter" role="progressbar" aria-label="<?= e($usageLabel) ?> used" aria-valuemin="0" aria-valuemax="<?= max(1, $max) ?>" aria-valuenow="<?= min($used, max(1, $max)) ?>"><i style="width:<?= $pct ?>%"></i></div>
                        <?php else: ?>
                            <div class="rd-meter" aria-hidden="true"></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="rd-card rd-due">
            <div class="rd-card-head"><h2>Amount due</h2></div>
            <div class="rd-due-total"><?= e(platform_money($dueAmount)) ?></div>
            <?php if ($upgradeOpen): ?>
                <div class="rd-due-item">
                    <div><strong>Upgrade <?= e($upgradeOpen['number']) ?></strong><span><?= e(platform_money($upgradeOpen['amount'])) ?></span><small>Features unlock after this invoice is paid.</small></div>
                    <?php if ($isOwner): ?>
                        <form method="post" action="<?= e(url('admin/billing/invoices/' . $upgradeOpen['id'] . '/pay')) ?>">
                            <?= Csrf::field() ?>
                            <button class="btn btn-gold" type="submit">Pay upgrade</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($open): ?>
                <div class="rd-due-item">
                    <div><strong><?= e($open['number']) ?></strong><span><?= e(platform_money($open['amount'])) ?></span><small>Due <?= e($billDate($open['due_at'] ?? null, 'soon')) ?></small></div>
                    <?php if ($isOwner): ?>
                        <form method="post" action="<?= e(url('admin/billing/invoices/' . $open['id'] . '/pay')) ?>">
                            <?= Csrf::field() ?>
                            <button class="btn btn-gold" type="submit">Pay invoice</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php elseif (!$upgradeOpen): ?>
                <p class="muted">No open invoice. Your shop stays available through the current trial or paid period.</p>
            <?php endif; ?>
            <?php if (!$isOwner && ($open || $upgradeOpen)): ?><p class="muted">Ask the shop owner to pay outstanding invoices.</p><?php endif; ?>
        </section>
    </div>

    <section class="rd-section" id="billing-plans">
        <div class="rd-section-head"><div><h2>Packages</h2><p>Choose the package that fits your shop.</p></div></div>
<div class="plan-cards rd-plans">
    <?php foreach ($plans as $plan): ?>
        <?php
        $planId = (int) $plan['id'];
        $price = (int) $plan['price_monthly'];
        $modules = Plan::modules($plan);
        $isCurrent = $planId === $currentId;
        $isUpgrade = $price > $currentPrice;
        $isDowngrade = $price < $currentPrice;
        $planUsage = $usage[$planId] ?? ['over_users' => false, 'over_products' => false, 'users' => 0, 'products' => 0];
        $highlight = $upgrade_id === $planId;
        ?>
        <article id="plan-<?= $planId ?>" class="rd-card plan-card<?= $isCurrent ? ' is-current' : '' ?><?= $highlight ? ' is-highlight' : '' ?>">
            <div class="rd-card-head">
                <h2><?= e($plan['name']) ?></h2>
                <?php if ($isCurrent): ?><span class="rd-badge rd-badge-primary">Current package</span>
                <?php elseif ($scheduledId === $planId): ?><span class="rd-badge">Scheduled</span>
                <?php elseif ($highlight): ?><span class="rd-badge">Selected</span><?php endif; ?>
            </div>
            <p class="plan-price"><strong><?= e(platform_money($price)) ?></strong> / month</p>
            <p class="rd-plan-limits">
                <?= ((int) $plan['max_users'] < 0) ? 'Unlimited' : (int) $plan['max_users'] ?> users
                · <?= ((int) $plan['max_products'] < 0) ? 'Unlimited' : (int) $plan['max_products'] ?> products
            </p>
            <ul class="plan-features">
                <?php foreach ($catalog as $key => $meta): ?>
                    <?php if (in_array($key, Feature::addonKeys(), true) && !in_array($key, $modules, true)) { continue; } ?>
                    <li class="<?= in_array($key, $modules, true) ? 'is-on' : 'is-off' ?>">
                        <span class="rd-feature-icon" aria-hidden="true"><?= in_array($key, $modules, true) ? '✓' : '–' ?></span>
                        <span><?= e($meta['label']) ?><?php if (!in_array($key, $modules, true)): ?><span class="sr-only"> (not included)</span><?php endif; ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($isDowngrade && (!empty($planUsage['over_users']) || !empty($planUsage['over_products']))): ?>
                <p class="rd-warning">This shop currently has <?= (int) $planUsage['users'] ?> users and <?= (int) $planUsage['products'] ?> products, which is above this package limit.</p>
            <?php endif; ?>
            <?php if ($isOwner && !$isCurrent): ?>
                <form class="rd-plan-action" method="post" action="<?= e(url('admin/billing/plan')) ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="plan_id" value="<?= $planId ?>">
                    <?php if ($isUpgrade): ?>
                        <button class="btn btn-gold" type="submit">Upgrade to <?= e($plan['name']) ?></button>
                    <?php else: ?>
                        <button class="btn btn-ghost" type="submit">Downgrade next period</button>
                    <?php endif; ?>
                </form>
            <?php elseif (!$isOwner && !$isCurrent): ?>
                <p class="muted rd-plan-action">Ask the shop owner to change the package.</p>
            <?php elseif ($isCurrent): ?>
                <div class="rd-plan-action"><span class="rd-current-package">Your current package</span></div>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>

    </section>

    <?php $persistent_banner_types = ['payment']; require ROOT_PATH . '/app/views/admin/partials/persistent-banners.php'; ?>
    <section class="rd-card" id="billing-invoices">
        <div class="rd-card-head rd-invoice-head">
            <div><h2>Invoice history</h2><p class="muted">Subscription and upgrade invoices for your shop.</p></div>
            <?php if ($invoices): ?>
                <div class="range-pills rd-invoice-filters" role="group" aria-label="Filter invoices">
                    <button type="button" class="is-active" data-invoice-filter="all" aria-pressed="true">All</button>
                    <button type="button" data-invoice-filter="open" aria-pressed="false">Open</button>
                    <button type="button" data-invoice-filter="paid" aria-pressed="false">Paid</button>
                </div>
            <?php endif; ?>
        </div>
        <div class="rd-table-wrap">
            <table class="insight-table">
                <thead><tr><th>Invoice</th><th>Type</th><th>Period</th><th>Status</th><th class="num">Amount</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    <?php if (!$invoices): ?><tr><td colspan="6" class="empty">No invoices yet.</td></tr><?php endif; ?>
                    <?php foreach ($invoices as $invoice): ?>
                        <tr data-invoice-status="<?= e((string) $invoice['status']) ?>">
                            <td><strong><?= e($invoice['number']) ?></strong></td>
                            <td><?= e(ucfirst((string) ($invoice['type'] ?? 'period'))) ?></td>
                            <td><?= e($billDate($invoice['period_start'] ?? null)) ?> – <?= e($billDate($invoice['period_end'] ?? null)) ?></td>
                            <td><span class="rd-badge <?= $invoice['status'] === 'paid' ? 'is-good' : ($invoice['status'] === 'open' ? 'is-pending' : '') ?>"><?= e(ucfirst((string) $invoice['status'])) ?></span></td>
                            <td class="num"><strong><?= e(platform_money($invoice['amount'])) ?></strong></td>
                            <td class="num">
                                <?php if ($isOwner && $invoice['status'] === 'open'): ?>
                                    <a class="rd-link" href="<?= e(url('admin/billing/pay/' . $invoice['payment_token'])) ?>">Pay</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr data-invoice-empty hidden><td colspan="6" class="empty">No invoices match this filter.</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="rd-card">
        <div class="rd-card-head"><h2>How package changes work</h2></div>
        <div class="rd-explain">
            <div><h3>Upgrades</h3><p>Upgrade invoices are prorated for the days left in the current period. The new modules unlock as soon as payment is recorded.</p></div>
            <div><h3>Downgrades</h3><p>Downgrades wait until the next period so the shop keeps the current tools until then.</p></div>
        </div>
    </section>
</div>
<script>
(function () {
    const buttons = document.querySelectorAll('[data-invoice-filter]');
    buttons.forEach((button) => button.addEventListener('click', () => {
        const filter = button.dataset.invoiceFilter;
        let visible = 0;
        buttons.forEach((b) => {
            b.classList.toggle('is-active', b === button);
            b.setAttribute('aria-pressed', b === button ? 'true' : 'false');
        });
        document.querySelectorAll('[data-invoice-status]').forEach((row) => {
            row.hidden = filter !== 'all' && row.dataset.invoiceStatus !== filter;
            if (!row.hidden) visible++;
        });
        document.querySelector('[data-invoice-empty]').hidden = visible !== 0;
    }));
    const sections = document.querySelectorAll('.billing-page .board-tabs a');
    sections.forEach((link) => link.addEventListener('click', () => {
        sections.forEach((other) => other.classList.toggle('is-active', other === link));
    }));
})();
</script>
