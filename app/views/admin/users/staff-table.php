<?php
$staffTablePayroll = !empty($staff_table_payroll);
$staffTableUsers = $staffTablePayroll ? AdminUser::all() : $all_users;
$staffTablePresets = $staffTablePayroll ? Permissions::presets() : $presets;
$staffTableShop = (string) setting('shop_name', 'Shop');
$staffTableBlurbs = [
    'owner' => 'Full shop access',
    'manager' => 'Runs the floor and the books',
    'catalog' => 'Catalogue and stock',
    'orders' => 'Receipts and customers',
    'marketing' => 'Discounts and insights',
    'custom' => 'Custom access',
];
$staffTableFilter = 0;
$staffTableOwner = (Auth::user()['role'] ?? '') === 'owner';
?>
<div class="security-table-wrap">
    <table class="insight-table security-staff<?= $staffTablePayroll ? ' security-staff-payroll' : '' ?>">
        <colgroup>
            <col class="sec-col-person"><col class="sec-col-role"><col class="sec-col-shop"><col class="sec-col-email">
            <col class="sec-col-status"><col class="sec-col-actions">
        </colgroup>
        <thead>
            <tr>
                <th>Person</th><th>Role</th><th><?= $staffTablePayroll ? 'Start date' : 'Shop' ?></th><th><?= $staffTablePayroll && $staffTableOwner ? 'Salary' : 'Email' ?></th>
                <th>Account status</th>
                <th><span class="sr-only">Actions</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($staffTableUsers as $i => $member): ?>
                <?php
                $memberRole = (string) ($member['role'] ?? 'custom');
                $memberName = (string) ($member['full_name'] ?: $member['username']);
                $memberLogin = (int) ($member['login_enabled'] ?? 1) === 1;
                $searchText = implode(' ', [$memberName, $memberLogin ? $member['username'] : '', $member['email'] ?? '', $member['phone'] ?? '', $member['job_title'] ?? '', $memberRole, $staffTablePresets[$memberRole]['label'] ?? '']);
                $parts = preg_split('/\s+/u', trim($memberName)) ?: [$memberName];
                $memberInitials = mb_substr($parts[0] ?? '', 0, 1);
                if (count($parts) > 1) {
                    $memberInitials .= mb_substr($parts[count($parts) - 1], 0, 1);
                }
                $viewUrl = url('admin/users/' . $member['id'] . ($staffTablePayroll ? '?from=payroll' : ''));
                $editUrl = url('admin/users/' . $member['id'] . '?edit=1' . ($staffTablePayroll ? '&from=payroll' : ''));
                $since = (string) (($member['start_date'] ?? '') ?: ($member['created_at'] ?? date('Y-m-d')));
                $meta = !empty($member['job_title']) ? (string) $member['job_title'] : ($staffTableBlurbs[$memberRole] ?? 'Staff');
                if (!$memberLogin) {
                    $meta .= ' · No login';
                }
                ?>
                <tr data-staff-row data-staff-view="<?= e($viewUrl) ?>" data-person-id="<?= (int) $member['id'] ?>" data-role="<?= e($memberRole) ?>" data-search="<?= e(mb_strtolower($searchText)) ?>" <?= $staffTableFilter && $staffTableFilter !== (int) $member['id'] ? 'hidden' : '' ?>>
                    <td>
                        <a class="member-cell security-person" href="<?= e($viewUrl) ?>" title="View <?= e($memberName) ?>">
                            <span class="receipt-avatar avatar-tone-<?= $i % 6 ?>"><?= e(mb_strtoupper($memberInitials)) ?></span>
                            <span class="security-person-text">
                                <span class="security-person-name"><?= e($memberName) ?>
                                    <?php if ((int) $member['id'] === (int) Auth::id()): ?><b class="you-pill">You</b><?php endif; ?>
                                </span>
                                <?php if ($staffTablePayroll && !empty($member['email'])): ?><small class="staff-person-email"><?= e((string) $member['email']) ?></small><?php endif; ?>
                                <small data-person-meta data-since="<?= e(date('Y', strtotime($since) ?: time())) ?>"><?= e(!empty($member['job_title']) ? $meta : 'Since ' . date('Y', strtotime($since) ?: time()) . ' · ' . $meta) ?></small>
                            </span>
                        </a>
                    </td>
                    <td><?= e((string) ($staffTablePresets[$memberRole]['label'] ?? ucfirst($memberRole))) ?></td>
                    <td class="security-muted"><?= e($staffTablePayroll ? substr($since, 0, 10) : $staffTableShop) ?></td>
                    <?php if ($staffTablePayroll && $staffTableOwner): ?>
                        <td><?= e(money((int) ($member['salary'] ?? 0))) ?><br><small class="security-muted"><?= e(PayrollService::methodLabel((string) ($member['pay_method'] ?? 'cash'))) ?></small></td>
                    <?php else: ?>
                        <td class="security-muted security-email"><?= e((string) ($member['email'] ?: '—')) ?></td>
                    <?php endif; ?>
                    <td class="staff-account-status">
                        <?php $memberLocked = !empty($member['pin_locked']); ?>
                        <span class="staff-status <?= $memberLocked ? 'is-locked' : ((int) $member['is_active'] === 1 ? 'is-active' : 'is-inactive') ?>"><?= $memberLocked ? 'Locked' : ((int) $member['is_active'] === 1 ? 'Active' : 'Inactive') ?></span>
                        <?php if ($memberLocked && (int) $member['is_active'] !== 1): ?><small>Inactive</small><?php endif; ?>
                        <?php if (!$memberLogin): ?><small>No login</small><?php endif; ?>
                    </td>
                    <td class="security-actions">
                        <div class="payroll-row-actions staff-icon-actions">
                            <a class="table-icon-action" href="<?= e($editUrl) ?>" aria-label="Edit <?= e($memberName) ?>" title="Edit"><?= admin_icon('edit') ?></a>
                            <?php if ($memberLogin && Auth::can('users.manage')): ?>
                                <button class="table-icon-action" type="button" data-pin-open="<?= (int) $member['id'] ?>" data-pin-name="<?= e($memberName) ?>" data-pin-locked="<?= $memberLocked ? '1' : '0' ?>" aria-label="<?= $memberLocked ? 'Reset PIN and unlock ' : 'Reset PIN for ' ?><?= e($memberName) ?>" title="<?= $memberLocked ? 'Reset PIN and unlock account' : 'Reset PIN' ?>"><?= admin_icon('key') ?></button>
                            <?php else: ?>
                                <span class="staff-icon-placeholder" aria-hidden="true"></span>
                            <?php endif; ?>
                            <?php if ($staffTableOwner && $memberRole !== 'owner' && (int) $member['id'] !== (int) Auth::id()): ?>
                                <?php $statusAction = (int) $member['is_active'] === 1 ? 'Deactivate' : 'Reactivate'; ?>
                                <form method="post" action="<?= e(url('admin/payroll/employees/' . $member['id'] . '/status')) ?>">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="active" value="<?= (int) $member['is_active'] === 1 ? '0' : '1' ?>">
                                    <button class="table-icon-action<?= (int) $member['is_active'] === 1 ? ' is-delete' : '' ?>" type="submit" aria-label="<?= e($statusAction . ' ' . $memberName) ?>" title="<?= e($statusAction) ?>"><?= admin_icon((int) $member['is_active'] === 1 ? 'deactivate' : 'activate') ?></button>
                                </form>
                            <?php else: ?>
                                <span class="staff-icon-placeholder" aria-hidden="true"></span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr data-staff-empty hidden><td colspan="6" class="security-empty">No people match your search.</td></tr>
        </tbody>
    </table>
</div>
<script>
(() => {
    document.querySelectorAll('[data-staff-view]:not([data-staff-bound])').forEach((row) => {
        row.dataset.staffBound = '1';
        row.addEventListener('click', (event) => {
            if (event.target.closest('a, button, input, select, textarea, form, label')) return;
            if (window.getSelection && String(window.getSelection()).length) return;
            window.location.href = row.dataset.staffView;
        });
    });
})();
</script>
