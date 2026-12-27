<?php
$isEdit = $role_key !== null;
$isOwnerRole = $role_key === 'owner';
$selected = Permissions::normalize(old('role_permissions', $role_data['permissions']));
$viewer = Auth::user() ?: [];
$viewerIsOwner = ($viewer['role'] ?? '') === 'owner';
$backUrl = url('admin/users?tab=roles');
$label = (string) old('role_label', $role_data['label']);
$description = (string) old('role_description', $role_data['description'] ?? '');
?>
<div class="board-page managed-page employee-editor role-editor">
    <header class="board-hero">
        <div>
            <h1><?= $isOwnerRole ? 'Owner role' : ($isEdit ? 'Edit role' : 'New role') ?></h1>
            <p><?= $isOwnerRole ? 'The owner always has full access.' : 'Name the role and choose the access rights it gives.' ?></p>
        </div>
        <div class="board-hero-actions">
            <a class="btn btn-ghost board-ghost" href="<?= e($backUrl) ?>">Back to roles</a>
        </div>
    </header>
    <form class="managed-form employee-editor-layout" id="role-form" method="post" action="<?= e($isEdit ? url('admin/users/roles/' . $role_key) : url('admin/users/roles')) ?>">
        <?= Csrf::field() ?>
        <div class="managed-form-main">
            <article class="board-card">
                <div class="board-card-head"><div><h2>General</h2><p>Use a name that describes the work this role covers.</p></div></div>
                <div class="managed-fields">
                    <label class="managed-full">Role name
                        <input type="text" name="label" maxlength="60" required placeholder="e.g. Cashier" value="<?= e($label) ?>" <?= $isOwnerRole ? 'disabled' : '' ?>>
                    </label>
                    <label class="managed-full">Description
                        <input type="text" name="description" maxlength="300" placeholder="Optional" value="<?= e($description) ?>" <?= $isOwnerRole ? 'disabled' : '' ?>>
                    </label>
                </div>
            </article>
            <?php foreach (Permissions::groups() as $groupName => $group): ?>
                <article class="board-card" data-role-group>
                    <div class="board-card-head role-group-head">
                        <div><h2><?= e($groupName) ?></h2></div>
                        <?php if (!$isOwnerRole): ?><button type="button" class="btn btn-ghost board-ghost" data-toggle-group>Select all</button><?php endif; ?>
                    </div>
                    <div class="managed-checks employee-permissions">
                        <?php foreach ($group as $permission => [$permissionLabel, $permissionDescription]): ?>
                            <?php
                            $checked = in_array($permission, $selected, true);
                            $locked = $isOwnerRole || (!$viewerIsOwner && (!Auth::can($permission) || (($viewer['role'] ?? '') === $role_key && $permission === 'users.manage')));
                            ?>
                            <label>
                                <input type="checkbox" name="permissions[]" value="<?= e($permission) ?>" data-role-permission data-label="<?= e($permissionLabel) ?>" <?= $checked ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>>
                                <?php if ($locked && $checked): ?><input type="hidden" name="permissions[]" value="<?= e($permission) ?>"><?php endif; ?>
                                <span><b><?= e($permissionLabel) ?></b><small><?= e($permissionDescription) ?></small></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <aside class="managed-form-side">
            <article class="board-card discount-preview">
                <span class="managed-sub">Preview</span>
                <div class="discount-preview-value" data-role-preview-name></div>
                <h2 data-role-preview-count></h2>
                <p class="muted" data-role-preview-description></p>
            </article>
            <article class="board-card">
                <div class="board-card-head"><div><h2>Selected access rights</h2></div></div>
                <div class="role-rights" data-role-preview-rights></div>
            </article>
            <div class="managed-form-actions">
                <a class="btn btn-ghost board-ghost" href="<?= e($backUrl) ?>"><?= $isOwnerRole ? 'Back to roles' : 'Cancel' ?></a>
                <?php if (!$isOwnerRole): ?><button class="btn btn-terracotta" type="submit"><?= $isEdit ? 'Save role' : 'Create role' ?></button><?php endif; ?>
            </div>
            <?php if ($isEdit && !$isOwnerRole): ?>
                <button class="btn btn-ghost role-delete" type="submit" form="role-delete-form"><?= admin_icon('delete') ?> Delete role</button>
            <?php endif; ?>
        </aside>
    </form>
    <?php if ($isEdit && !$isOwnerRole): ?>
        <form id="role-delete-form" method="post" action="<?= e(url('admin/users/roles/' . $role_key . '/delete')) ?>" hidden onsubmit="return confirm('Delete this role?');"><?= Csrf::field() ?></form>
    <?php endif; ?>
</div>
<script>
(() => {
    const form = document.getElementById('role-form');
    const boxes = [...form.querySelectorAll('[data-role-permission]')];
    const update = () => {
        const checked = boxes.filter(box => box.checked);
        form.querySelector('[data-role-preview-name]').textContent = form.elements.namedItem('label').value.trim() || 'New role';
        form.querySelector('[data-role-preview-count]').textContent = checked.length + ' of ' + boxes.length + ' access rights';
        form.querySelector('[data-role-preview-description]').textContent = form.elements.namedItem('description').value.trim();
        const list = form.querySelector('[data-role-preview-rights]');
        list.replaceChildren();
        checked.forEach(box => {
            const item = document.createElement('span');
            item.textContent = box.dataset.label;
            list.appendChild(item);
        });
        if (!checked.length) list.textContent = 'No access rights selected.';
        form.querySelectorAll('[data-role-group]').forEach(group => {
            const button = group.querySelector('[data-toggle-group]');
            if (!button) return;
            const editable = [...group.querySelectorAll('[data-role-permission]:not(:disabled)')];
            button.hidden = editable.length === 0;
            button.textContent = editable.length && editable.every(box => box.checked) ? 'Clear all' : 'Select all';
        });
    };
    form.querySelectorAll('[data-toggle-group]').forEach(button => {
        button.addEventListener('click', () => {
            const editable = [...button.closest('[data-role-group]').querySelectorAll('[data-role-permission]:not(:disabled)')];
            const select = !editable.every(box => box.checked);
            editable.forEach(box => { box.checked = select; });
            update();
        });
    });
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
})();
</script>
<?php clear_old(); ?>
