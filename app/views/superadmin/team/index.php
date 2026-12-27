<form class="stack-form admin-form" method="post" action="<?= e(url('superadmin/team')) ?>">
    <?= Csrf::field() ?>
    <h2>Add team member</h2>
    <label>Username
        <input type="text" name="username" required>
    </label>
    <label>Full name
        <input type="text" name="full_name">
    </label>
    <label>Email
        <input type="email" name="email">
    </label>
    <label>Role
        <select name="role">
            <option value="support">Support</option>
            <option value="finance">Finance</option>
            <option value="owner">Owner</option>
        </select>
    </label>
    <label>Password
        <input type="password" name="password" required minlength="8" autocomplete="new-password">
    </label>
    <button class="btn btn-gold" type="submit">Add member</button>
</form>

<table class="data" style="margin-top:24px">
    <thead>
        <tr><th>User</th><th>Role</th><th>Status</th><th>Save</th></tr>
    </thead>
    <tbody>
        <?php foreach ($users as $member): ?>
            <tr>
                <td>
                    <?= e($member['full_name'] ?: $member['username']) ?><br>
                    <span class="muted"><?= e($member['username']) ?> · <?= e($member['email'] ?: 'no email') ?></span>
                </td>
                <td colspan="3">
                    <form class="stack-form" method="post" action="<?= e(url('superadmin/team/' . $member['id'])) ?>">
                        <?= Csrf::field() ?>
                        <div class="form-grid">
                            <label>Full name
                                <input type="text" name="full_name" value="<?= e($member['full_name'] ?? '') ?>">
                            </label>
                            <label>Email
                                <input type="email" name="email" value="<?= e($member['email'] ?? '') ?>">
                            </label>
                            <label>Role
                                <select name="role">
                                    <?php foreach (['owner', 'support', 'finance'] as $role): ?>
                                        <option value="<?= e($role) ?>" <?= ($member['role'] ?? '') === $role ? 'selected' : '' ?>><?= e(ucfirst($role)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>New password
                                <input type="password" name="password" minlength="8" autocomplete="new-password" placeholder="Leave blank to keep">
                            </label>
                        </div>
                        <label><input type="checkbox" name="is_active" value="1" <?= (int) ($member['is_active'] ?? 1) === 1 ? 'checked' : '' ?>> Active</label>
                        <button class="btn btn-ghost" type="submit">Save</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
