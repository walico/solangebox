<div class="new-menu">
    <?php if (Auth::can('pos.use') && feature('pos')): ?>
        <a href="<?= e(url('admin/pos')) ?>"><?= admin_icon('bag') ?><span>New sale</span><kbd>N</kbd></a>
    <?php endif; ?>
    <?php if (Auth::can('products.manage')): ?>
        <a href="<?= e(url('admin/products/new')) ?>"><?= admin_icon('products') ?><span>Product</span></a>
    <?php endif; ?>
    <?php if (Auth::can('customers.view') && feature('customers')): ?>
        <a href="<?= e(url('admin/customers?new=1')) ?>" data-new-member><?= admin_icon('customers') ?><span>Customer</span></a>
    <?php endif; ?>
    <?php if (Auth::can('finance.view') && feature('finance')): ?>
        <button type="button" data-cash-out><?= admin_icon('cash') ?><span>Pay cash out</span></button>
    <?php endif; ?>
    <?php if (Auth::can('pos.use') && feature('pos')): ?>
        <a href="<?= e(url('admin/payouts?tab=drawer')) ?>"><?= admin_icon('inventory') ?><span>Count the drawer</span></a>
    <?php endif; ?>
</div>
