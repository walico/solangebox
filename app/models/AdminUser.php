<?php

declare(strict_types=1);

final class AdminUser
{
    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM admin_users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByUsername(string $username): ?array
    {
        $stmt = db()->prepare('SELECT * FROM admin_users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function all(): array
    {
        return db()->query(
            'SELECT * FROM admin_users ORDER BY role = \'owner\' DESC, username ASC'
        )->fetchAll();
    }

    public static function countActive(): int
    {
        return (int) db()->query('SELECT COUNT(*) FROM admin_users WHERE is_active = 1 AND login_enabled = 1')->fetchColumn();
    }

    public static function countOwners(): int
    {
        return (int) db()->query(
            "SELECT COUNT(*) FROM admin_users WHERE role = 'owner' AND is_active = 1"
        )->fetchColumn();
    }

    public static function create(array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO admin_users (username, password_hash, full_name, email, role, permissions_json, is_active, created_by)
             VALUES (:username, :password_hash, :full_name, :email, :role, :permissions_json, :is_active, :created_by)'
        );
        $stmt->execute([
            'username' => $data['username'],
            'password_hash' => $data['password_hash'],
            'full_name' => $data['full_name'] ?: null,
            'email' => $data['email'] ?: null,
            'role' => $data['role'],
            'permissions_json' => $data['permissions_json'],
            'is_active' => (int) ($data['is_active'] ?? 1),
            'created_by' => $data['created_by'] ?? null,
        ]);
        return (int) db()->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $stmt = db()->prepare(
            'UPDATE admin_users
             SET username = :username, full_name = :full_name, email = :email,
                 role = :role, permissions_json = :permissions_json, is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'username' => $data['username'],
            'full_name' => $data['full_name'] ?: null,
            'email' => $data['email'] ?: null,
            'role' => $data['role'],
            'permissions_json' => $data['permissions_json'],
            'is_active' => (int) ($data['is_active'] ?? 1),
        ]);
    }

    public static function updatePassword(int $id, string $hash): void
    {
        db()->prepare('UPDATE admin_users SET password_hash = :hash WHERE id = :id')
            ->execute(['id' => $id, 'hash' => $hash]);
    }

    public static function delete(int $id): void
    {
        db()->prepare('DELETE FROM admin_users WHERE id = :id')->execute(['id' => $id]);
    }

    public static function internalUsername(): string
    {
        do {
            $username = 'employee-' . bin2hex(random_bytes(8));
        } while (Shop::usernameTaken($username));
        return $username;
    }
}
