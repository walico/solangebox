<?php

declare(strict_types=1);

final class SuperAdminUser
{
    public static function find(int $id): ?array
    {
        $stmt = Shop::central()->prepare('SELECT * FROM superadmin_users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByUsername(string $username): ?array
    {
        $stmt = Shop::central()->prepare('SELECT * FROM superadmin_users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return Shop::central()->query(
            'SELECT id, username, full_name, email, role, is_active, created_at
             FROM superadmin_users ORDER BY id ASC'
        )->fetchAll();
    }

    public static function create(array $data): int
    {
        Shop::central()->prepare(
            'INSERT INTO superadmin_users (username, full_name, email, password_hash, role, is_active)
             VALUES (:username, :full_name, :email, :password_hash, :role, :is_active)'
        )->execute([
            'username' => $data['username'],
            'full_name' => $data['full_name'] ?: null,
            'email' => $data['email'] ?: null,
            'password_hash' => $data['password_hash'],
            'role' => $data['role'],
            'is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);
        return (int) Shop::central()->lastInsertId();
    }

    public static function updateAccount(int $id, array $data): void
    {
        Shop::central()->prepare(
            'UPDATE superadmin_users
             SET full_name = :full_name, email = :email, role = :role, is_active = :is_active
             WHERE id = :id'
        )->execute([
            'id' => $id,
            'full_name' => $data['full_name'] ?: null,
            'email' => $data['email'] ?: null,
            'role' => $data['role'],
            'is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);
    }

    public static function countOwners(): int
    {
        return (int) Shop::central()->query(
            "SELECT COUNT(*) FROM superadmin_users WHERE role = 'owner' AND is_active = 1"
        )->fetchColumn();
    }

    public static function updatePassword(int $id, string $hash): void
    {
        Shop::central()->prepare('UPDATE superadmin_users SET password_hash = :hash WHERE id = :id')
            ->execute(['id' => $id, 'hash' => $hash]);
        unset($_SESSION['superadmin_default_password']);
    }

    public static function updateProfile(int $id, array $data): void
    {
        Shop::central()->prepare(
            'UPDATE superadmin_users SET full_name = :full_name, email = :email WHERE id = :id'
        )->execute([
            'id' => $id,
            'full_name' => $data['full_name'] ?: null,
            'email' => $data['email'] ?: null,
        ]);
    }
}
