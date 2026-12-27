<?php
$tier = $tier ?? '';
$sort = $sort ?? 'recent';
$query = static function (array $overrides) use ($q, $tier, $sort): string {
    $params = array_filter(['q' => $q, 'tier' => $tier, 'sort' => $sort !== 'recent' ? $sort : ''], static fn ($v) => $v !== '');
    foreach ($overrides as $key => $value) {
        if ($value === '' || $value === null) {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }
    $qs = http_build_query($params);
    return 'admin/customers' . ($qs !== '' ? '?' . $qs : '');
};
$initials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= strtoupper(substr($part, 0, 1));
    }
    return $letters !== '' ? $letters : 'M';
};
?>
<div class="board-page members-page">
    <header class="board-hero">
        <div>
            <h1>Customers</h1>
            <p><?= (int) $customer_count ?> people on the books, with tiers and points.</p>
        </div>
        <div class="board-hero-actions">
            <button class="btn btn-terracotta board-export" type="button" data-member-open>New customer</button>
        </div>
    </header>
    <div class="member-tiers">
        <?php foreach ($tiers as $key => $info): ?>
            <article class="board-card member-tier is-<?= e($key) ?>">
                <span><?= e($info['label']) ?></span>
                <strong><?= (int) $tier_counts[$key]['count'] ?></strong>
                <div class="tier-share"><i style="width: <?= (int) $tier_counts[$key]['share'] ?>%"></i></div>
                <p><?= e($info['perks']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="board-range receipts-tools">
        <nav class="cat-pills">
            <a href="<?= e(url($query(['tier' => '']))) ?>" class="<?= $tier === '' ? 'is-active' : '' ?>">Every customer</a>
            <?php foreach ($tiers as $key => $info): ?>
                <a href="<?= e(url($query(['tier' => $key]))) ?>" class="<?= $tier === $key ? 'is-active' : '' ?>"><?= e($info['label']) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="receipts-tools-right">
            <a class="btn btn-ghost" href="<?= e(url($query(['sort' => $sort === 'spend' ? '' : 'spend']))) ?>"><?= $sort === 'spend' ? 'Recent first' : 'Biggest spenders' ?></a>
            <form class="board-search" method="get" action="<?= e(url('admin/customers')) ?>">
                <?php if ($tier !== ''): ?><input type="hidden" name="tier" value="<?= e($tier) ?>"><?php endif; ?>
                <?= admin_icon('search') ?>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name, phone or email">
            </form>
        </div>
    </div>
    <article class="board-card">
        <div class="board-card-head"><div><h2>Every customer</h2></div></div>
        <table class="insight-table">
            <thead>
                <tr><th>Customer</th><th>Tier</th><th class="num">Points</th><th class="num">Lifetime spend</th><th class="num">Visits</th><th>Last in</th></tr>
            </thead>
            <tbody>
                <?php if (!$customers): ?><tr><td colspan="6" class="empty">No customers match.</td></tr><?php endif; ?>
                <?php foreach ($customers as $i => $customer): ?>
                    <tr>
                        <td>
                            <a class="member-cell" href="<?= e(url('admin/customers/' . $customer['id'])) ?>">
                                <span class="receipt-avatar avatar-tone-<?= $i % 6 ?>"><?= e($initials((string) $customer['name'])) ?></span>
                                <span><?= e($customer['name']) ?><small><?= e($customer['phone'] ?: ($customer['email'] ?: 'No contact')) ?></small></span>
                            </a>
                        </td>
                        <td><span class="tier-pill is-<?= e($customer['tier'] ?? 'sprout') ?>"><?= e(ucfirst((string) ($customer['tier'] ?? 'sprout'))) ?></span></td>
                        <td class="num"><?= (int) ($customer['points'] ?? 0) ?></td>
                        <td class="num"><?= e(money((int) $customer['spent'])) ?></td>
                        <td class="num"><?= (int) $customer['order_count'] ?></td>
                        <td><?= e($customer['last_order_at'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </article>
</div>
<div class="board-page managed-page admin-form-page" id="member-modal" <?= isset($_GET['new']) ? '' : 'hidden' ?>>
    <div class="pay-card shortcuts-card">
        <div class="pay-head">
            <h2>New customer</h2>
            <button type="button" class="icon-btn" data-member-close aria-label="Close">×</button>
        </div>
        <form class="stack-form" method="post" action="<?= e(url('admin/customers')) ?>">
            <?= Csrf::field() ?>
            <label>Name <input type="text" name="name" required></label>
            <label>Phone <input type="text" name="phone"></label>
            <label>Email <input type="email" name="email"></label>
            <label>City <input type="text" name="city"></label>
            <button class="btn btn-ink" type="submit">Add customer</button>
        </form>
    </div>
</div>
