<?php

declare(strict_types=1);

final class SuperTeamController
{
    public function index(): void
    {
        SuperAuth::requireLogin();
        if (SuperAuth::role() !== 'owner') {
            flash('error', 'Only the platform owner can manage superadmin accounts.');
            redirect('superadmin');
        }
        layout('superadmin', 'superadmin/team/index', [
            'title' => 'Platform team',
            'users' => SuperAdminUser::all(),
        ]);
    }

    public function store(): void
    {
        SuperAuth::requireLogin();
        if (SuperAuth::role() !== 'owner') {
            redirect('superadmin');
        }
        Csrf::verify();
        try {
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $role = (string) ($_POST['role'] ?? 'support');
            if ($username === '' || strlen($password) < 8) {
                throw new InvalidArgumentException('Enter a username and a password of at least 8 characters.');
            }
            if (!in_array($role, ['owner', 'support', 'finance'], true)) {
                throw new InvalidArgumentException('Choose a valid role.');
            }
            if (Shop::usernameTaken($username)) {
                throw new InvalidArgumentException('That username is already in use.');
            }
            $id = SuperAdminUser::create([
                'username' => $username,
                'full_name' => trim((string) ($_POST['full_name'] ?? '')),
                'email' => trim((string) ($_POST['email'] ?? '')),
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role,
                'is_active' => 1,
            ]);
            AuditLog::record('team.created', 'superadmin', $id, $username);
            flash('success', 'Team member added.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('superadmin/team');
    }

    public function update(string $id): void
    {
        SuperAuth::requireLogin();
        if (SuperAuth::role() !== 'owner') {
            redirect('superadmin');
        }
        Csrf::verify();
        $user = SuperAdminUser::find((int) $id);
        if (!$user) {
            redirect('superadmin/team');
        }
        $role = (string) ($_POST['role'] ?? $user['role']);
        $active = !empty($_POST['is_active']);
        if (!in_array($role, ['owner', 'support', 'finance'], true)) {
            flash('error', 'Choose a valid role.');
            redirect('superadmin/team');
        }
        if (($user['role'] ?? '') === 'owner' && (!$active || $role !== 'owner') && SuperAdminUser::countOwners() <= 1) {
            flash('error', 'Keep at least one active owner.');
            redirect('superadmin/team');
        }
        SuperAdminUser::updateAccount((int) $id, [
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'role' => $role,
            'is_active' => $active,
        ]);
        $password = (string) ($_POST['password'] ?? '');
        if ($password !== '') {
            if (strlen($password) < 8) {
                flash('error', 'Password must be at least 8 characters.');
                redirect('superadmin/team');
            }
            SuperAdminUser::updatePassword((int) $id, password_hash($password, PASSWORD_DEFAULT));
        }
        AuditLog::record('team.updated', 'superadmin', (int) $id, $role);
        flash('success', 'Team member saved.');
        redirect('superadmin/team');
    }
}
