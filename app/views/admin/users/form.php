<?php
$m = $member ?? [];
$isEdit = !empty($m);
$selected = Permissions::normalize(old('permissions', $m['permissions_json'] ?? []));
$role = (string) old('role', $m['role'] ?? 'custom');
$presetJson = [];
foreach ($presets as $key => $preset) {
    $presetJson[$key] = $preset['permissions'];
}
?>
<?php if (!$isEdit && !$can_add): ?>
    <div class="flash flash-err">This package has no seats left. Upgrade the package or deactivate a user.</div>
<?php endif; ?>
<form class="stack-form admin-form" method="post" action="<?= e($isEdit ? url('admin/users/' . $m['id']) : url('admin/users')) ?>">
    <?= Csrf::field() ?>
    <div class="form-grid">
        <label>Full name
            <input type="text" name="full_name" value="<?= e((string) old('full_name', $m['full_name'] ?? '')) ?>">
        </label>
        <label>Username
            <input type="text" name="username" required value="<?= e((string) old('username', $m['username'] ?? '')) ?>">
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e((string) old('email', $m['email'] ?? '')) ?>">
        </label>
        <label>Password
            <input type="password" name="password" <?= $isEdit ? '' : 'required minlength="8"' ?> placeholder="<?= $isEdit ? 'Leave blank to keep' : '' ?>">
        </label>
        <label>Role
            <select name="role" data-role-preset <?= ($m['role'] ?? '') === 'owner' ? 'disabled' : '' ?>>
                <?php foreach ($presets as $key => $preset): ?>
                    <?php if ($key === 'owner' && ($m['role'] ?? '') !== 'owner') continue; ?>
                    <option value="<?= e($key) ?>" <?= $role === $key ? 'selected' : '' ?>><?= e($preset['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Status
            <select name="is_active" <?= ($m['role'] ?? '') === 'owner' ? 'disabled' : '' ?>>
                <option value="1" <?= (string) old('is_active', (string) ($m['is_active'] ?? '1')) === '1' ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= (string) old('is_active', (string) ($m['is_active'] ?? '1')) === '0' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </label>
    </div>
    <?php if (($m['role'] ?? '') === 'owner'): ?>
        <input type="hidden" name="role" value="owner">
        <input type="hidden" name="is_active" value="1">
    <?php endif; ?>
    <h2>Access rights</h2>
    <div class="perm-grid">
        <?php foreach ($catalog as $key => $label): ?>
            <label>
                <input type="checkbox" name="permissions[]" value="<?= e($key) ?>" data-perm <?= in_array($key, $selected, true) || (!$isEdit && $role === 'owner') ? 'checked' : '' ?> <?= ($m['role'] ?? '') === 'owner' ? 'disabled' : '' ?>>
                <?= e($label) ?>
            </label>
        <?php endforeach; ?>
    </div>
    <button class="btn btn-gold" type="submit" <?= !$isEdit && !$can_add ? 'disabled' : '' ?>><?= $isEdit ? 'Save user' : 'Create user' ?></button>
</form>
<script>window.ADMIN_ROLE_PRESETS = <?= json_encode($presetJson, JSON_UNESCAPED_UNICODE) ?>;</script>
