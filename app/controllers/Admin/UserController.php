<?php

declare(strict_types=1);

final class AdminUserController
{
    public function index(): void
    {
        Auth::requirePermission('users.manage');
        $plan = Shop::plan();
        $used = AdminUser::countActive();
        $limit = (int) $plan['max_users'];
        layout('admin', 'admin/users/index', [
            'title' => 'Team & Roles',
            'users' => AdminUser::all(),
            'plan' => $plan,
            'used' => $used,
            'limit' => $limit,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('users.manage');
        layout('admin', 'admin/users/form', [
            'title' => 'Add user',
            'member' => null,
            'presets' => Permissions::presets(),
            'catalog' => Permissions::catalog(),
            'can_add' => Shop::seatsAvailable(),
            'plan' => Shop::plan(),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        if (!Shop::seatsAvailable()) {
            flash('error', 'This package has no seats left. Upgrade the package or deactivate a user.');
            redirect('admin/users');
        }
        try {
            $data = $this->payload(true);
            AdminUser::create($data);
            flash('success', 'User added.');
            redirect('admin/users');
        } catch (Throwable $e) {
            remember_old($_POST);
            flash('error', $e->getMessage());
            redirect('admin/users/new');
        }
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('users.manage');
        $member = AdminUser::find((int) $id);
        if (!$member) {
            redirect('admin/users');
        }
        layout('admin', 'admin/users/form', [
            'title' => 'Edit user',
            'member' => $member,
            'presets' => Permissions::presets(),
            'catalog' => Permissions::catalog(),
            'can_add' => true,
            'plan' => Shop::plan(),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        $member = AdminUser::find((int) $id);
        if (!$member) {
            redirect('admin/users');
        }
        try {
            $data = $this->payload(false, $member);
            if (($member['role'] ?? '') === 'owner') {
                $data['role'] = 'owner';
                $data['permissions_json'] = Permissions::encode(Permissions::allKeys());
                $data['is_active'] = 1;
            }
            if ((int) $member['is_active'] === 0 && (int) $data['is_active'] === 1 && !Shop::seatsAvailable()) {
                throw new RuntimeException('This package has no seats left. Upgrade the package or deactivate a user.');
            }
            AdminUser::update((int) $id, $data);
            $password = (string) ($_POST['password'] ?? '');
            if ($password !== '') {
                if (strlen($password) < 8) {
                    throw new RuntimeException('Use a password of at least 8 characters.');
                }
                AdminUser::updatePassword((int) $id, password_hash($password, PASSWORD_DEFAULT));
            }
            flash('success', 'User saved.');
            redirect('admin/users');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('admin/users/' . $id);
        }
    }

    public function destroy(string $id): void
    {
        Auth::requirePermission('users.manage');
        Csrf::verify();
        $member = AdminUser::find((int) $id);
        if (!$member) {
            redirect('admin/users');
        }
        if (($member['role'] ?? '') === 'owner' && AdminUser::countOwners() <= 1) {
            flash('error', 'The last owner cannot be deleted.');
            redirect('admin/users');
        }
        if ((int) $member['id'] === (int) Auth::id()) {
            flash('error', 'You cannot delete your own account.');
            redirect('admin/users');
        }
        AdminUser::delete((int) $id);
        flash('success', 'User deleted.');
        redirect('admin/users');
    }

    /** @param array<string, mixed>|null $existing */
    private function payload(bool $creating, ?array $existing = null): array
    {
        $username = trim((string) ($_POST['username'] ?? ''));
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $role = (string) ($_POST['role'] ?? 'custom');
        $presets = Permissions::presets();
        if (!isset($presets[$role])) {
            $role = 'custom';
        }
        $perms = Permissions::normalize($_POST['permissions'] ?? []);
        if ($role !== 'custom' && $role !== 'owner') {
            $presetPerms = $presets[$role]['permissions'];
            $posted = Permissions::normalize($_POST['permissions'] ?? []);
            $sortedPosted = $posted;
            $sortedPreset = $presetPerms;
            sort($sortedPosted);
            sort($sortedPreset);
            if ($posted && $sortedPosted !== $sortedPreset) {
                $perms = $posted;
                $role = 'custom';
            } else {
                $perms = $presetPerms;
            }
        }
        if ($role === 'owner') {
            $perms = Permissions::allKeys();
        }
        if ($username === '' || !preg_match('/^[a-zA-Z0-9._@+-]+$/', $username)) {
            throw new RuntimeException('Choose a username with letters, numbers, and . _ @ + -.');
        }
        $taken = AdminUser::findByUsername($username);
        if ($taken && (!$existing || (int) $taken['id'] !== (int) $existing['id'])) {
            throw new RuntimeException('That username is already in use.');
        }
        $password = (string) ($_POST['password'] ?? '');
        if ($creating && strlen($password) < 8) {
            throw new RuntimeException('Use a password of at least 8 characters.');
        }
        return [
            'username' => $username,
            'full_name' => $fullName,
            'email' => $email,
            'role' => $role === 'owner' ? 'owner' : $role,
            'permissions_json' => Permissions::encode($perms),
            'is_active' => !empty($_POST['is_active']) ? 1 : 0,
            'password_hash' => $creating ? password_hash($password, PASSWORD_DEFAULT) : '',
            'created_by' => Auth::id(),
        ];
    }
}
