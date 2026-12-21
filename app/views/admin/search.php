<form class="admin-toolbar" method="get" action="<?= e(url('admin/search')) ?>">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search products, orders, customers">
    <button class="btn btn-ghost" type="submit">Search</button>
</form>
<?php if ($q === ''): ?>
    <p class="muted">Type a product name, SKU, order number, or customer.</p>
<?php else: ?>
    <div class="dash-row-4">
        <article class="dash-card">
            <h2>Products</h2>
            <?php if (!$products): ?><p class="muted">No products.</p><?php endif; ?>
            <?php foreach ($products as $product): ?>
                <p><a href="<?= e(url('admin/products/' . $product['id'] . '/edit')) ?>"><?= e($product['name']) ?></a></p>
            <?php endforeach; ?>
        </article>
        <article class="dash-card">
            <h2>Orders</h2>
            <?php if (!$orders): ?><p class="muted">No orders.</p><?php endif; ?>
            <?php foreach ($orders as $order): ?>
                <p><a href="<?= e(url('admin/orders/' . $order['id'])) ?>">#<?= (int) $order['id'] ?> · <?= e($order['customer_name']) ?></a></p>
            <?php endforeach; ?>
        </article>
    </div>
    <article class="dash-card" style="margin-top:16px">
        <h2>Customers</h2>
        <?php if (!$customers): ?><p class="muted">No customers.</p><?php endif; ?>
        <?php foreach ($customers as $customer): ?>
            <p><a href="<?= e(url('admin/customers/' . $customer['id'])) ?>"><?= e($customer['name']) ?></a></p>
        <?php endforeach; ?>
    </article>
<?php endif; ?>
