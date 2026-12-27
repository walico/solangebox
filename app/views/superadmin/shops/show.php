<?php
$host = (string) ($shop['host'] ?? '');
$storeUrl = $host !== '' ? tenant_absolute_url($host, '') : '';
$adminUrl = $host !== '' ? tenant_absolute_url($host, 'admin/login') : '';
$owner = $shop['owner'] ?? ['admin_name' => '', 'email' => '', 'phone' => ''];
$protected = in_array((string) $shop['slug'], ['kaleki', 'no9-studio'], true);
?>
<div class="admin-split">
    <form class="stack-form" method="post" action="<?= e(url('superadmin/shops/' . $shop['id'])) ?>">
        <?= Csrf::field() ?>
        <h2>Package and status</h2>
        <label>Status
            <select name="status">
                <option value="active" <?= $shop['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="disabled" <?= $shop['status'] === 'disabled' ? 'selected' : '' ?>>Suspended</option>
            </select>
        </label>
        <label>Package
            <select name="plan_id">
                <?php foreach ($plans as $plan): ?>
                    <option value="<?= (int) $plan['id'] ?>" <?= (int) $shop['plan_id'] === (int) $plan['id'] ? 'selected' : '' ?>>
                        <?= e($plan['name']) ?> · <?= ((int) $plan['max_users'] < 0) ? 'unlimited' : (int) $plan['max_users'] ?> users
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <h3>Addons</h3>
        <?php foreach ($addons as $addon): ?>
            <label>
                <input type="checkbox" name="addons[<?= e($addon) ?>]" value="1" <?= !empty($shop['addons'][$addon]) ? 'checked' : '' ?>>
                <?= e(str_replace('_', ' ', $addon)) ?>
            </label>
        <?php endforeach; ?>
        <button class="btn btn-gold" type="submit">Save shop</button>
    </form>
    <article class="dash-card">
        <h2><?= e($shop['name']) ?></h2>
        <p>Domain: <?= e($host ?: '—') ?></p>
        <p>Users: <?= (int) $shop['user_count'] ?></p>
        <p>Created: <?= e($shop['created_at']) ?></p>
        <p>Owner: <?= e($owner['admin_name'] ?: '—') ?></p>
        <p>Email: <?= e($owner['email'] ?: '—') ?></p>
        <p>Phone: <?= e($owner['phone'] ?: '—') ?></p>
        <p>Billing: <span class="badge badge-<?= e(($billing['billing_status'] ?? '') === 'active' ? 'active' : 'pending') ?>"><?= e((string) ($billing['billing_status'] ?? '—')) ?></span></p>
        <?php if (!empty($billing['trial_ends_at'])): ?>
            <p>Trial ends: <?= e((string) $billing['trial_ends_at']) ?></p>
        <?php endif; ?>
        <?php if (!empty($billing['current_period_end'])): ?>
            <p>Period ends: <?= e((string) $billing['current_period_end']) ?></p>
        <?php endif; ?>
        <?php if ($storeUrl): ?>
            <p><a href="<?= e($storeUrl) ?>" target="_blank" rel="noopener">Open storefront</a></p>
            <p><a href="<?= e($adminUrl) ?>" target="_blank" rel="noopener">Open shop admin</a></p>
        <?php endif; ?>
        <form method="post" action="<?= e(url('superadmin/shops/' . $shop['id'] . '/impersonate')) ?>" style="margin-top:12px">
            <?= Csrf::field() ?>
            <button class="btn btn-gold" type="submit">Sign in as owner</button>
        </form>
        <p style="margin-top:12px"><a class="btn btn-ghost" href="<?= e(url('superadmin/shops/' . $shop['id'] . '/export')) ?>">Export database</a></p>
        <form method="post" action="<?= e(url('superadmin/shops/' . $shop['id'] . '/invoice')) ?>" style="margin-top:12px">
            <?= Csrf::field() ?>
            <button class="btn btn-ghost" type="submit">Issue invoice</button>
        </form>
        <form class="stack-form" method="post" action="<?= e(url('superadmin/shops/' . $shop['id'] . '/trial')) ?>" style="margin-top:12px">
            <?= Csrf::field() ?>
            <label>Extend trial (days)
                <input type="number" name="days" min="1" max="90" value="14">
            </label>
            <button class="btn btn-ghost" type="submit">Extend trial</button>
        </form>
        <?php if (!empty($billing['invoices'])): ?>
            <h3>Invoices</h3>
            <?php foreach ($billing['invoices'] as $invoice): ?>
                <p><a href="<?= e(url('superadmin/billing/' . $invoice['id'])) ?>"><?= e($invoice['number']) ?></a> · <?= e(platform_money($invoice['amount'])) ?> · <?= e($invoice['status']) ?></p>
            <?php endforeach; ?>
        <?php endif; ?>
    </article>
</div>

<?php if (SuperAuth::can('plans')): ?>
<div class="admin-split" style="margin-top:24px">
    <form class="stack-form" method="post" action="<?= e(url('superadmin/shops/' . $shop['id'] . '/package')) ?>">
        <?= Csrf::field() ?>
        <h2>Change package</h2>
        <label>Package
            <select name="plan_id">
                <?php foreach ($plans as $plan): ?>
                    <option value="<?= (int) $plan['id'] ?>" <?= (int) $shop['plan_id'] === (int) $plan['id'] ? 'selected' : '' ?>>
                        <?= e($plan['name']) ?> · <?= e(platform_money($plan['price_monthly'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>When to apply
            <select name="apply_mode">
                <option value="now">Apply immediately</option>
                <option value="invoice">Create an invoice (upgrade) or schedule for next period (downgrade)</option>
            </select>
        </label>
        <button class="btn btn-gold" type="submit">Update package</button>
    </form>
    <form class="stack-form" method="post" action="<?= e(url('superadmin/shops/' . $shop['id'] . '/features')) ?>">
        <?= Csrf::field() ?>
        <h2>Features</h2>
        <p class="muted">Default follows the package. Grant or revoke overrides that for this shop only.</p>
        <?php
        $plan = Plan::find((int) ($shop['plan_id'] ?? 0));
        $planModules = Plan::modules($plan);
        $grant = $overrides['grant'] ?? [];
        $revoke = $overrides['revoke'] ?? [];
        foreach ($features as $key => $meta):
            $mode = in_array($key, $grant, true) ? 'grant' : (in_array($key, $revoke, true) ? 'revoke' : 'default');
            $inherited = in_array($key, $planModules, true);
        ?>
            <label><?= e($meta['label']) ?>
                <select name="overrides[<?= e($key) ?>]">
                    <option value="default" <?= $mode === 'default' ? 'selected' : '' ?>>Default (<?= $inherited ? 'included' : 'not in package' ?>)</option>
                    <option value="grant" <?= $mode === 'grant' ? 'selected' : '' ?>>Grant</option>
                    <option value="revoke" <?= $mode === 'revoke' ? 'selected' : '' ?>>Revoke</option>
                </select>
            </label>
        <?php endforeach; ?>
        <button class="btn btn-gold" type="submit">Save features</button>
    </form>
</div>
<?php endif; ?>

<article class="dash-card" style="margin-top:24px">
    <h2>Demo data</h2>
    <p class="muted">Adds sample catalog, orders, POS sales, shipping, and expenses. Existing shop records stay. Remove only deletes rows marked as demo.</p>
    <div class="sandbox-actions">
        <form method="post" action="<?= e(url('superadmin/shops/' . $shop['id'] . '/demo')) ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="load">
            <button class="btn btn-gold" type="submit">Load demo data</button>
        </form>
        <form method="post" action="<?= e(url('superadmin/shops/' . $shop['id'] . '/demo')) ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="remove">
            <button class="btn btn-ghost" type="submit">Remove demo data</button>
        </form>
    </div>
</article>

<article class="dash-card" style="margin-top:24px">
    <h2>Staff</h2>
    <table class="data">
        <thead>
            <tr><th>User</th><th>Role</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach (($shop['staff'] ?? []) as $member): ?>
                <tr>
                    <td><?= e($member['full_name'] ?: $member['username']) ?><br><span class="muted"><?= e($member['username']) ?> · <?= e($member['email'] ?: 'no email') ?></span></td>
                    <td><?= e($member['role'] ?? 'staff') ?></td>
                    <td><?= !empty($member['pin_locked']) ? 'Locked' : ((int) ($member['is_active'] ?? 1) === 1 ? 'Active' : 'Inactive') ?></td>
                    <td>
                        <form method="post" action="<?= e(url('superadmin/shops/' . $shop['id'] . '/staff')) ?>" style="display:inline">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $member['id'] ?>">
                            <button class="btn btn-ghost" type="submit" name="action" value="reset">Send reset</button>
                            <?php if (($member['role'] ?? '') === 'owner' && !empty($member['pin_locked'])): ?>
                                <button class="btn btn-ghost" type="submit" name="action" value="unlock">Unlock owner</button>
                            <?php endif; ?>
                            <?php if (($member['role'] ?? '') !== 'owner'): ?>
                                <?php if ((int) ($member['is_active'] ?? 1) === 1): ?>
                                    <button class="btn btn-ghost" type="submit" name="action" value="deactivate">Deactivate</button>
                                <?php else: ?>
                                    <button class="btn btn-ghost" type="submit" name="action" value="activate">Activate</button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</article>

<article class="dash-card" style="margin-top:24px">
    <h2>Domains</h2>
    <table class="data">
        <thead>
            <tr><th>Host</th><th>Type</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach (($shop['domains'] ?? []) as $domain): ?>
                <tr>
                    <td><?= e($domain['host']) ?></td>
                    <td><?= !empty($domain['is_custom']) ? 'Custom' : 'Platform' ?></td>
                    <td><?= !empty($domain['verified']) ? 'Verified' : 'Pending' ?></td>
                    <td>
                        <?php if (!empty($domain['is_custom'])): ?>
                            <?php if (empty($domain['verified'])): ?>
                                <p class="muted">Add TXT <code><?= e((string) ($domain['verify_token'] ?? '')) ?></code></p>
                                <form method="post" action="<?= e(url('superadmin/shops/' . $shop['id'] . '/domains/verify')) ?>" style="display:inline">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="domain_id" value="<?= (int) $domain['id'] ?>">
                                    <button class="btn btn-ghost" type="submit">Verify</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('superadmin/shops/' . $shop['id'] . '/domains/remove')) ?>" style="display:inline">
                                <?= Csrf::field() ?>
                                <input type="hidden" name="domain_id" value="<?= (int) $domain['id'] ?>">
                                <button class="table-icon-action is-delete" type="submit" aria-label="Remove" title="Remove"><?= admin_icon('delete') ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if (!empty($shop['addons']['custom_domain'])): ?>
        <form class="stack-form" method="post" action="<?= e(url('superadmin/shops/' . $shop['id'] . '/domains')) ?>" style="margin-top:16px">
            <?= Csrf::field() ?>
            <label>Custom domain
                <input type="text" name="host" placeholder="shop.example.com" required>
            </label>
            <button class="btn btn-gold" type="submit">Add domain</button>
        </form>
    <?php else: ?>
        <p class="muted">Turn on the custom domain add-on to attach a shop domain.</p>
    <?php endif; ?>
</article>

<?php if (!$protected): ?>
<article class="dash-card" style="margin-top:24px">
    <h2>Delete shop</h2>
    <p class="muted">This removes the shop database, uploads, and platform records. Type the slug to confirm.</p>
    <form class="stack-form" method="post" action="<?= e(url('superadmin/shops/' . $shop['id'] . '/delete')) ?>">
        <?= Csrf::field() ?>
        <label>Shop slug
            <input type="text" name="confirm_slug" required placeholder="<?= e($shop['slug']) ?>">
        </label>
        <button class="btn btn-ghost" type="submit">Delete shop</button>
    </form>
</article>
<?php endif; ?>
