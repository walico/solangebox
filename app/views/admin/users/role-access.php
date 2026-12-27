<?php
$rolePermissionLabels = [];
foreach (Permissions::groups() as $group) {
    foreach ($group as $permission => [$label, $description]) {
        $rolePermissionLabels[$permission] = $label;
    }
}
?>
<article class="board-card security-card" id="staff-roles">
    <div class="security-card-head">
        <div>
            <h2>Roles</h2>
            <p>Create roles and choose the access rights for each one.</p>
        </div>
        <a class="security-add" href="<?= e(url('admin/users/roles/new')) ?>"><?= admin_icon('plus') ?> Add role</a>
    </div>
    <div class="security-table-wrap">
        <table class="insight-table roles-table">
            <thead>
                <tr><th scope="col">Role</th><th scope="col">Access rights</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
            </thead>
            <tbody>
                <?php foreach ($presets as $key => $preset): ?>
                    <tr>
                        <td class="roles-name">
                            <a href="<?= e(url('admin/users/roles/' . $key)) ?>"><strong><?= e($preset['label']) ?></strong></a>
                            <?php if (!empty($preset['description'])): ?><small><?= e($preset['description']) ?></small><?php endif; ?>
                        </td>
                        <td>
                            <div class="role-rights">
                                <?php if ($key === 'owner'): ?>
                                    <span>Full access, including payroll and billing</span>
                                <?php else: ?>
                                    <?php foreach ($rolePermissionLabels as $permission => $label): ?>
                                        <?php if (in_array($permission, $preset['permissions'], true)): ?><span><?= e($label) ?></span><?php endif; ?>
                                    <?php endforeach; ?>
                                    <?php if (!$preset['permissions']): ?><span>No access rights</span><?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="roles-action">
                            <?php if ($key !== 'owner'): ?>
                                <a class="table-icon-action" href="<?= e(url('admin/users/roles/' . $key)) ?>" aria-label="Edit <?= e($preset['label']) ?>" title="Edit"><?= admin_icon('edit') ?></a>
                            <?php else: ?>
                                <span class="security-owner-lock" title="Owner always has full access" aria-label="Owner always has full access" role="img"><?= $secIcon('lock') ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</article>

<article class="board-card security-card roles-access-card">
    <div class="security-card-head">
        <div>
            <h2>Access rights</h2>
            <p>Available access rights and the roles that include them.</p>
        </div>
    </div>
    <div class="security-table-wrap">
        <table class="insight-table roles-table">
            <thead><tr><th scope="col">Access right</th><th scope="col">Roles</th></tr></thead>
            <?php foreach (Permissions::groups() as $groupName => $group): ?>
                <tbody>
                    <tr class="role-group-row"><th colspan="2" scope="rowgroup"><?= e($groupName) ?></th></tr>
                    <?php foreach ($group as $permission => [$label, $description]): ?>
                        <tr>
                            <td class="roles-name"><strong><?= e($label) ?></strong><small><?= e($description) ?></small></td>
                            <td>
                                <div class="role-rights">
                                    <?php foreach ($presets as $key => $preset): ?>
                                        <?php if (in_array($permission, $preset['permissions'], true)): ?>
                                            <a href="<?= e(url('admin/users/roles/' . $key)) ?>"><?= e($preset['label']) ?></a>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            <?php endforeach; ?>
        </table>
    </div>
</article>
