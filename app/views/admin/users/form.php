<?php
$m = $member ?? [];
$isEdit = !empty($m);
$locked = $isEdit && empty($employee_editing);
$role = (string) old('role', $m['role'] ?? '');
$selected = Permissions::normalize($presets[$role]['permissions'] ?? ($m['permissions_json'] ?? []));
$presetJson = [];
foreach ($presets as $key => $preset) {
    $presetJson[$key] = $preset['permissions'];
}
$fromPayroll = !empty($from_payroll);
$isOwnerMember = ($m['role'] ?? '') === 'owner';
$viewerIsOwner = (Auth::user()['role'] ?? '') === 'owner';
$defaultLogin = $isEdit ? (int) ($m['login_enabled'] ?? 1) : (($fromPayroll || !$can_add) ? 0 : 1);
$loginEnabled = $isOwnerMember ? 1 : ((string) old('login_enabled', (string) $defaultLogin) === '1' ? 1 : 0);
$previouslyNoLogin = $isEdit && (int) ($m['login_enabled'] ?? 1) === 0;
$needsPassword = !$isEdit || $previouslyNoLogin;
$defaultUsername = $previouslyNoLogin ? '' : (string) ($m['username'] ?? '');
$defaultStart = (string) (($m['start_date'] ?? '') ?: ($isEdit ? substr((string) ($m['created_at'] ?? date('Y-m-d')), 0, 10) : date('Y-m-d')));
if ($isEdit && !isset($presets[(string) $m['role']])) {
    $presetJson[(string) $m['role']] = Permissions::normalize($m['permissions_json'] ?? []);
}
$backUrl = url('admin/payroll?tab=employees');
$detailUrl = $isEdit ? url('admin/users/' . $m['id'] . ($fromPayroll ? '?from=payroll' : '')) : $backUrl;
$editUrl = $isEdit ? url('admin/users/' . $m['id'] . '?edit=1' . ($fromPayroll ? '&from=payroll' : '')) : '';
?>
<div class="board-page managed-page employee-editor<?= $locked ? ' is-locked' : '' ?>">
    <header class="board-hero">
        <div>
            <h1 data-employee-title><?= $isEdit ? ($locked ? 'Employee details' : 'Edit employee') : 'New employee' ?></h1>
            <p><?= $isEdit ? e((string) (($m['full_name'] ?? '') ?: ($m['username'] ?? ''))) : 'Add an employee, set their employment details, and choose their access.' ?></p>
        </div>
        <div class="board-hero-actions">
            <a class="btn btn-ghost board-ghost" href="<?= e($backUrl) ?>">Back to employees</a>
            <?php if ($isEdit): ?>
                <a class="btn btn-terracotta" href="<?= e($editUrl) ?>" data-employee-edit <?= $locked ? '' : 'hidden' ?>><?= admin_icon('edit') ?> Edit</a>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($isEdit && !empty($m['pin_locked'])): ?>
        <div class="flash flash-err"><?= banner_icon('danger') ?>This account is locked after 3 failed PIN attempts. Reset the employee's PIN from the Staff page to unlock it.</div>
    <?php endif; ?>

    <?php if (!$isEdit && !$can_add): ?>
        <div class="flash flash-err"><?= banner_icon('danger') ?>This package has no login seats left. You can still add an employee without login access.</div>
    <?php endif; ?>

    <form class="managed-form employee-editor-layout" method="post" action="<?= e($isEdit ? url('admin/users/' . $m['id']) : url('admin/users')) ?>" data-staff-form>
        <?= Csrf::field() ?>
        <?php if ($fromPayroll): ?><input type="hidden" name="from" value="payroll"><?php endif; ?>
        <fieldset class="employee-fieldset" data-employee-fieldset <?= $locked ? 'disabled' : '' ?>>
        <div class="managed-form-main">
            <article class="board-card">
                <div class="board-card-head"><div><h2>General</h2><p>The employee's personal and contact information.</p></div></div>
                <div class="managed-fields">
                    <label class="managed-full">Full name
                        <input type="text" name="full_name" placeholder="e.g. Mary Banda" value="<?= e((string) old('full_name', $m['full_name'] ?? '')) ?>">
                    </label>
                    <label>Email
                        <input type="email" name="email" value="<?= e((string) old('email', $m['email'] ?? '')) ?>">
                    </label>
                    <label>Phone
                        <input type="tel" name="phone" value="<?= e((string) old('phone', $m['phone'] ?? '')) ?>">
                    </label>
                </div>
            </article>

            <article class="board-card">
                <div class="board-card-head"><div><h2>Employment<?= $viewerIsOwner ? ' and pay' : '' ?></h2><p><?= $viewerIsOwner ? 'Set the job title, start date, and monthly payment details.' : 'Set the employee\'s job title and start date.' ?></p></div></div>
                <div class="managed-fields">
                    <label>Job title
                        <input type="text" name="job_title" value="<?= e((string) old('job_title', $m['job_title'] ?? '')) ?>">
                    </label>
                    <label>Start date
                        <input type="date" name="start_date" required value="<?= e((string) old('start_date', $defaultStart)) ?>">
                    </label>
                    <?php if ($viewerIsOwner): ?>
                        <label>Monthly salary (<?= e((string) setting('currency_symbol', 'MK')) ?>)
                            <input type="number" name="salary" min="0" step="1" required value="<?= e((string) old('salary', (string) ($m['salary'] ?? '0'))) ?>">
                        </label>
                        <label>Payment method
                            <select name="pay_method">
                                <?php foreach (PayrollService::METHODS as $method): ?>
                                    <option value="<?= e($method) ?>" <?= (string) old('pay_method', (string) ($m['pay_method'] ?? 'cash')) === $method ? 'selected' : '' ?>><?= e(PayrollService::methodLabel($method)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    <?php endif; ?>
                </div>
            </article>

            <article class="board-card" data-login-section <?= $loginEnabled ? '' : 'hidden' ?>>
                <div class="board-card-head"><div><h2>Login</h2><p><?= $needsPassword ? 'Create the username and password this employee will use to sign in.' : 'Manage the username and password this employee uses to sign in.' ?></p></div></div>
                <div class="managed-fields">
                    <label data-login-field <?= $loginEnabled ? '' : 'hidden' ?>>Username
                        <input type="text" name="username" autocomplete="off" <?= $loginEnabled ? 'required' : 'disabled' ?> value="<?= e((string) old('username', $defaultUsername)) ?>">
                    </label>
                    <label data-login-field <?= $loginEnabled ? '' : 'hidden' ?>>Password
                        <input type="password" name="password" autocomplete="new-password" minlength="8" <?= $loginEnabled && $needsPassword ? 'required' : '' ?> <?= $loginEnabled ? '' : 'disabled' ?> placeholder="<?= $needsPassword ? 'At least 8 characters' : 'Leave blank to keep' ?>">
                    </label>
                </div>
            </article>

            <article class="board-card">
                <div class="board-card-head"><div><h2>Access rights</h2><p><?= $isOwnerMember ? 'The owner has access to every part of the shop.' : 'Access rights come from the employee\'s role.' ?></p></div></div>
                <div class="employee-inherited-rights">
                    <?php foreach ($catalog as $key => $label): ?>
                        <div class="employee-inherited-right" data-employee-right="<?= e($key) ?>" data-enabled="<?= in_array($key, $selected, true) || $isOwnerMember ? '1' : '0' ?>">
                            <span><?= e($label) ?></span>
                            <small><?= in_array($key, $selected, true) || $isOwnerMember ? 'Allowed' : 'No access' ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>
        </div>

        <aside class="managed-form-side">
            <article class="board-card discount-preview">
                <span class="managed-sub">Preview</span>
                <div class="discount-preview-value employee-preview-value" data-preview-employee-name></div>
                <h2 data-preview-employee-job></h2>
                <p class="muted" data-preview-employee-meta></p>
            </article>

            <article class="board-card">
                <div class="board-card-head"><div><h2>Role and access</h2></div></div>
                <div class="employee-side-fields">
                    <label>Status
                        <select name="is_active" <?= $isOwnerMember ? 'disabled' : '' ?>>
                            <option value="1" <?= (string) old('is_active', (string) ($m['is_active'] ?? '1')) === '1' ? 'selected' : '' ?>>Active</option>
                            <option value="0" <?= (string) old('is_active', (string) ($m['is_active'] ?? '1')) === '0' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </label>
                    <label>Login access
                        <select name="login_enabled" data-login-access <?= $isOwnerMember ? 'disabled' : '' ?>>
                            <option value="1" <?= $loginEnabled === 1 ? 'selected' : '' ?>>Can sign in</option>
                            <option value="0" <?= $loginEnabled === 0 ? 'selected' : '' ?>>No login access</option>
                        </select>
                    </label>
                    <label>Role
                        <select name="role" data-role-preset required <?= $isOwnerMember ? 'disabled' : '' ?>>
                            <?php if (!$isOwnerMember && (!$isEdit || $role === '')): ?>
                                <option value="" <?= $role === '' ? 'selected' : '' ?>>Choose a role</option>
                            <?php endif; ?>
                            <?php if ($isEdit && !isset($presets[(string) $m['role']])): ?>
                                <option value="<?= e((string) $m['role']) ?>" <?= $role === (string) $m['role'] ? 'selected' : '' ?>><?= e(ucfirst((string) $m['role'])) ?></option>
                            <?php endif; ?>
                            <?php foreach ($presets as $key => $preset): ?>
                                <?php if ($key === 'owner' && !$isOwnerMember) continue; ?>
                                <option value="<?= e($key) ?>" <?= $role === $key ? 'selected' : '' ?>><?= e($preset['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <p class="employee-note" data-preview-employee-permissions></p>
                    <a class="employee-note" data-employee-manage-roles href="<?= e(url('admin/users?tab=roles')) ?>" <?= $locked ? 'hidden' : '' ?>>Manage roles</a>
                </div>
            </article>

            <?php if ($isOwnerMember): ?>
                <input type="hidden" name="role" value="owner">
                <input type="hidden" name="is_active" value="1">
                <input type="hidden" name="login_enabled" value="1">
            <?php endif; ?>

            <div class="managed-form-actions" data-employee-actions <?= $locked ? 'hidden' : '' ?>>
                <?php if ($isEdit): ?>
                    <a class="btn btn-ghost board-ghost" href="<?= e($detailUrl) ?>">Cancel</a>
                <?php else: ?>
                    <a class="btn btn-ghost board-ghost" href="<?= e($backUrl) ?>">Cancel</a>
                <?php endif; ?>
                <button class="btn btn-terracotta" type="submit"><?= $isEdit ? 'Save employee' : 'Create employee' ?></button>
            </div>
        </aside>
        </fieldset>
    </form>
</div>
<script>
window.ADMIN_ROLE_PRESETS = <?= json_encode($presetJson, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
(() => {
    const form = document.querySelector('[data-staff-form]');
    const access = form.querySelector('[data-login-access]');
    const name = form.querySelector('[name="full_name"]');
    const needsPassword = <?= $needsPassword ? 'true' : 'false' ?>;
    const isOwner = <?= $isOwnerMember ? 'true' : 'false' ?>;
    let locked = <?= $locked ? 'true' : 'false' ?>;
    const sync = () => {
        const enabled = access.value === '1';
        form.querySelector('[data-login-section]').hidden = !enabled;
        form.querySelectorAll('[data-login-field]').forEach((field) => {
            field.hidden = !enabled;
            const input = field.querySelector('input');
            input.disabled = !enabled;
            input.required = enabled && (input.name === 'username' || needsPassword);
        });
        name.required = !enabled;
        form.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach((input) => {
            const isLogin = input.name === 'username' || input.name === 'password';
            const ownerLocked = isOwner && ['is_active', 'login_enabled', 'role'].includes(input.name);
            input.disabled = locked || ownerLocked || (isLogin && !enabled);
        });
    };
    const update = () => {
        const username = form.querySelector('[name="username"]');
        const job = form.querySelector('[name="job_title"]').value.trim();
        const role = form.querySelector('select[name="role"]');
        const active = form.querySelector('select[name="is_active"]').value === '1';
        const roleName = role.selectedOptions[0] ? role.selectedOptions[0].textContent.trim() : '';
        const permissions = [...form.querySelectorAll('[data-employee-right]')];
        const granted = window.ADMIN_ROLE_PRESETS[role.value] || [];
        permissions.forEach((right) => {
            const enabled = isOwner || granted.includes(right.dataset.employeeRight);
            right.dataset.enabled = enabled ? '1' : '0';
            right.querySelector('small').textContent = enabled ? 'Allowed' : 'No access';
        });
        const count = permissions.filter(right => right.dataset.enabled === '1').length;
        form.querySelector('[data-preview-employee-name]').textContent =
            name.value.trim() || (access.value === '1' && username.value.trim()) || 'New employee';
        form.querySelector('[data-preview-employee-job]').textContent = job || roleName;
        form.querySelector('[data-preview-employee-meta]').textContent =
            [job ? roleName : '', <?= $isEdit && !empty($m['pin_locked']) ? "'Locked'" : "(active ? 'Active' : 'Inactive')" ?>, access.value === '1' ? 'Can sign in' : 'No login access']
                .filter(Boolean).join(' · ');
        form.querySelector('[data-preview-employee-permissions]').textContent =
            count + ' of ' + permissions.length + ' permissions enabled.';
    };
    const editButton = document.querySelector('[data-employee-edit]');
    editButton?.addEventListener('click', (event) => {
        event.preventDefault();
        locked = false;
        form.querySelector('[data-employee-fieldset]').disabled = false;
        document.querySelector('.employee-editor').classList.remove('is-locked');
        document.querySelector('[data-employee-title]').textContent = 'Edit employee';
        editButton.hidden = true;
        form.querySelector('[data-employee-actions]').hidden = false;
        form.querySelector('[data-employee-manage-roles]').hidden = false;
        history.replaceState(null, '', <?= json_encode($editUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?>);
        sync();
        name.focus();
    });
    form.addEventListener('submit', (event) => {
        if (locked) event.preventDefault();
    });
    access.addEventListener('change', sync);
    form.addEventListener('input', update);
    form.addEventListener('change', () => { update(); setTimeout(update, 0); });
    sync();
    update();
})();
</script>
