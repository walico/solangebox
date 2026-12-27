<div class="admin-toolbar">
    <p class="muted toolbar-note">Seat limits on a package apply to every shop on that plan. Tick a feature to include it in that package.</p>
    <a class="btn btn-gold" href="<?= e(url('superadmin/plans/new')) ?>">Add package</a>
</div>
<table class="data">
    <thead>
        <tr><th>Package</th><th class="num">Price</th><th class="num">Users</th><th class="num">Products</th><th class="num">Shops</th><th>Status</th><th></th></tr>
    </thead>
    <tbody>
        <?php foreach ($plans as $plan): ?>
            <tr>
                <td><?= e($plan['name']) ?><br><span class="muted"><?= e($plan['slug']) ?></span></td>
                <td class="num"><?= e(platform_money($plan['price_monthly'])) ?></td>
                <td class="num"><?= ((int) $plan['max_users'] < 0) ? 'Unlimited' : (int) $plan['max_users'] ?></td>
                <td class="num"><?= ((int) $plan['max_products'] < 0) ? 'Unlimited' : (int) $plan['max_products'] ?></td>
                <td class="num"><?= Plan::shopCount((int) $plan['id']) ?></td>
                <td><?= (int) $plan['is_active'] === 1 ? 'Active' : 'Hidden' ?></td>
                <td>
                    <a class="table-icon-action" href="<?= e(url('superadmin/plans/' . $plan['id'])) ?>" aria-label="Edit" title="Edit"><?= admin_icon('edit') ?></a>
                    <?php if (Plan::shopCount((int) $plan['id']) === 0): ?>
                        · <?= (int) $plan['is_active'] === 1 ? 'can archive' : 'archived' ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<article class="dash-card" style="margin-top:24px">
    <div class="dash-card-head">
        <h2>Feature matrix</h2>
    </div>
    <p class="muted">Shops on a package get every ticked module. Add-ons such as Blog can still be turned on per shop.</p>
    <form method="post" action="<?= e(url('superadmin/plans/matrix')) ?>">
        <?= Csrf::field() ?>
        <table class="data feature-matrix">
            <thead>
                <tr>
                    <th>Feature</th>
                    <?php foreach ($plans as $plan): ?>
                        <th><?= e($plan['name']) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($features as $key => $meta): ?>
                    <tr>
                        <td>
                            <strong><?= e($meta['label']) ?></strong>
                            <br><span class="muted"><?= e($meta['group']) ?></span>
                        </td>
                        <?php foreach ($plans as $plan): ?>
                            <?php $on = in_array($key, Plan::modules($plan), true); ?>
                            <td>
                                <label class="matrix-check">
                                    <input type="checkbox" name="modules[<?= (int) $plan['id'] ?>][]" value="<?= e($key) ?>" <?= $on ? 'checked' : '' ?>>
                                    <span class="sr-only"><?= e($meta['label'] . ' on ' . $plan['name']) ?></span>
                                </label>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p style="margin-top:16px"><button class="btn btn-gold" type="submit">Save matrix</button></p>
    </form>
</article>
