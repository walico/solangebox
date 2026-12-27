<div class="admin-split">
    <form class="stack-form" method="post" action="<?= e(url('admin/brands')) ?>">
        <?= Csrf::field() ?>
        <h2>Add brand</h2>
        <label>Name
            <input type="text" name="name" required>
        </label>
        <label>Slug
            <input type="text" name="slug" placeholder="auto from name">
        </label>
        <label>Sort
            <input type="number" name="sort_order" value="0">
        </label>
        <button class="btn btn-gold" type="submit">Add</button>
    </form>
    <div>
        <table class="data">
            <thead>
                <tr><th>Name</th><th>Slug</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (!$brands): ?>
                    <tr><td colspan="3" class="empty">No brands yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($brands as $brand): ?>
                    <tr>
                        <td>
                            <form method="post" action="<?= e(url('admin/brands/' . $brand['id'])) ?>" class="inline-edit">
                                <?= Csrf::field() ?>
                                <input type="text" name="name" value="<?= e($brand['name']) ?>">
                                <input type="text" name="slug" value="<?= e($brand['slug']) ?>">
                                <input type="hidden" name="sort_order" value="<?= (int) $brand['sort_order'] ?>">
                                <button class="btn btn-ghost" type="submit">Save</button>
                            </form>
                        </td>
                        <td><?= e($brand['slug']) ?></td>
                        <td>
                            <form method="post" action="<?= e(url('admin/brands/' . $brand['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this brand?');">
                                <?= Csrf::field() ?>
                                <button class="table-icon-action is-delete" type="submit" aria-label="Delete" title="Delete"><?= admin_icon('delete') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
