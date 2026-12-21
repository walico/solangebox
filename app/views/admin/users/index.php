<?php
$limitLabel = $limit < 0 ? 'unlimited' : (string) $limit;
$pct = $limit > 0 ? min(100, (int) round(($used / $limit) * 100)) : 0;
?>
<div class="dash-card" style="margin-bottom:16px">
    <strong><?= (int) $used ?> of <?= e($limitLabel) ?> seats used on <?= e($plan['name'] ?? 'this') ?> Plan</strong>
    <?php if ($limit > 0): ?>
        <div class="seat-bar"><span style="width: <?= $pct ?>%"></span></div>
    <?php endif; ?>
    <?php if ($limit > 0 && $used >= $limit): ?>
        <p class="muted">This package is full. Deactivate a user or ask the platform owner to upgrade the package.</p>
    <?php endif; ?>
</div>
<div class="admin-toolbar">
    <p class="muted toolbar-note">Assign a role preset or pick access rights for each person.</p>
    <?php if ($limit < 0 || $used < $limit): ?>
        <a class="btn btn-gold" href="<?= e(url('admin/users/new')) ?>">Add user</a>
    <?php endif; ?>
</div>
<table class="data">
    <thead>
        <tr><th>User</th><th>Role</th><th>Status</th><th></th></tr>
    </thead>
    <tbody>
        <?php foreach ($users as $member): ?>
            <tr>
                <td>
                    <?= e($member['full_name'] ?: $member['username']) ?>
                    <br><span class="muted"><?= e($member['username']) ?></span>
                </td>
                <td><?= e(ucfirst((string) $member['role'])) ?></td>
                <td><?= (int) $member['is_active'] === 1 ? 'Active' : 'Inactive' ?></td>
                <td class="row-actions">
                    <a href="<?= e(url('admin/users/' . $member['id'])) ?>">Edit</a>
                    <?php if (($member['role'] ?? '') !== 'owner'): ?>
                        <form method="post" action="<?= e(url('admin/users/' . $member['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this user?');">
                            <?= Csrf::field() ?>
                            <button class="linkish" type="submit">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
