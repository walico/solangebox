<div class="admin-toolbar">
    <p class="muted toolbar-note">Seat limits on a package apply to every shop on that plan.</p>
    <a class="btn btn-gold" href="<?= e(url('superadmin/plans/new')) ?>">Add package</a>
</div>
<table class="data">
    <thead>
        <tr><th>Package</th><th>Price</th><th>Users</th><th>Products</th><th>Shops</th><th>Status</th><th></th></tr>
    </thead>
    <tbody>
        <?php foreach ($plans as $plan): ?>
            <tr>
                <td><?= e($plan['name']) ?><br><span class="muted"><?= e($plan['slug']) ?></span></td>
                <td><?= e(platform_money($plan['price_monthly'])) ?></td>
                <td><?= ((int) $plan['max_users'] < 0) ? 'Unlimited' : (int) $plan['max_users'] ?></td>
                <td><?= ((int) $plan['max_products'] < 0) ? 'Unlimited' : (int) $plan['max_products'] ?></td>
                <td><?= Plan::shopCount((int) $plan['id']) ?></td>
                <td><?= (int) $plan['is_active'] === 1 ? 'Active' : 'Hidden' ?></td>
                <td><a href="<?= e(url('superadmin/plans/' . $plan['id'])) ?>">Edit</a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
