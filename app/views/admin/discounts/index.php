<?php
$registerDiscountTab = true;
$formatDate = static fn ($value): string => $value ? date('j M Y, H:i', strtotime((string) $value)) : '';
?>
<div class="board-page managed-page discounts-page">
    <header class="board-hero">
        <div>
            <h1>Register</h1>
            <p>Create and manage discounts and flash sales for the register and online shop.</p>
        </div>
        <div class="board-hero-actions">
            <?php if (Auth::can('pos.use') && feature('pos')): ?>
                <a class="btn btn-ghost board-ghost" href="<?= e(url('admin/pos')) ?>">Back to register</a>
            <?php endif; ?>
            <a class="btn btn-terracotta board-export" href="<?= e(url('admin/discounts/new')) ?>">+ New discount</a>
        </div>
    </header>

    

    <section class="stock-kpis" aria-label="Discount summary">
        <article><span>Active</span><strong><?= number_format($counts['active']) ?></strong></article>
        <article><span>Flash sales</span><strong><?= number_format($counts['flash']) ?></strong></article>
        <article><span>Scheduled</span><strong><?= number_format($counts['scheduled']) ?></strong></article>
        <article><span>Expired or inactive</span><strong><?= number_format($counts['expired']) ?></strong></article>
    </section>

    <article class="board-card">
        <div class="board-card-head managed-card-head">
            <div>
                <h2>Discounts</h2>
                <p>Active discounts apply automatically to matching products. Cashiers can also enter a discount name on a ticket.</p>
            </div>
        </div>
        <div class="managed-tools">
            <nav class="cat-pills" aria-label="Discount filters">
                <?php foreach (['all' => 'All', 'active' => 'Active', 'scheduled' => 'Scheduled', 'flash' => 'Flash sales', 'expired' => 'Expired'] as $key => $label): ?>
                    <a href="<?= e(url('admin/pos?tab=discounts' . ($key === 'all' ? '' : '&filter=' . $key))) ?>" class="<?= $tab === $key ? 'is-active' : '' ?>"><?= e($label) ?> <b><?= number_format($counts[$key]) ?></b></a>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="managed-table-wrap">
            <table class="insight-table">
                <thead>
                    <tr><th>Discount</th><th class="num">Offer</th><th>Applies to</th><th>Valid period</th><th class="num">Used</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody>
                    <?php if (!$discounts): ?>
                        <tr><td colspan="7" class="managed-empty">
                            <span class="managed-empty-icon"><?= admin_icon('discounts') ?></span>
                            <strong>No discounts in this view</strong>
                            <p>Choose another filter or create a new discount.</p>
                        </td></tr>
                    <?php endif; ?>
                    <?php foreach ($discounts as $discount): ?>
                        <?php
                        $state = DiscountService::state($discount);
                        $stateLabel = !(int) $discount['active'] ? 'Inactive' : ['active' => 'Active', 'scheduled' => 'Scheduled', 'flash' => 'Flash sale', 'expired' => 'Expired'][$state];
                        $scope = (string) $discount['scope'];
                        $scopeId = (int) ($discount['scope_id'] ?? 0);
                        $scopeLabel = $scope === 'category' ? (string) ($categories[$scopeId] ?? 'Deleted category')
                            : ($scope === 'product' ? (string) ($products[$scopeId] ?? 'Deleted product') : 'All products');
                        ?>
                        <tr>
                            <td>
                                <a class="insight-product" href="<?= e(url('admin/discounts/' . $discount['id'])) ?>">
                                    <span class="insight-thumb managed-thumb"><?= admin_icon('discounts') ?></span>
                                    <span><b><?= e($discount['name']) ?></b><small><?= (int) $discount['is_flash'] === 1 ? 'Flash sale' : ($discount['type'] === 'fixed' ? 'Fixed amount' : 'Percentage') ?></small></span>
                                </a>
                            </td>
                            <td class="num"><strong><?= $discount['type'] === 'fixed' ? e(money($discount['value'])) : ((int) $discount['value'] . '%') ?></strong></td>
                            <td><?= e($scopeLabel) ?><?php if ($scope !== 'all'): ?><small class="managed-sub"><?= $scope === 'category' ? 'Category' : 'Product' ?></small><?php endif; ?></td>
                            <td>
                                <?= e($discount['starts_at'] ? $formatDate($discount['starts_at']) : 'Starts immediately') ?>
                                <small class="managed-sub"><?= e($discount['ends_at'] ? 'Until ' . $formatDate($discount['ends_at']) : 'No end date') ?></small>
                            </td>
                            <td class="num"><?= number_format((int) ($discount['usage_count'] ?? 0)) ?></td>
                            <td><span class="managed-status is-<?= e($state) ?>"><?= e($stateLabel) ?></span></td>
                            <td>
                                <div class="managed-actions">
                                    <a class="table-icon-action" href="<?= e(url('admin/discounts/' . $discount['id'])) ?>" aria-label="Edit" title="Edit"><?= admin_icon('edit') ?></a>
                                    <form method="post" action="<?= e(url('admin/discounts/' . $discount['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this discount?');">
                                        <?= Csrf::field() ?>
                                        <button class="table-icon-action is-delete" type="submit" aria-label="Delete" title="Delete"><?= admin_icon('delete') ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>
</div>
