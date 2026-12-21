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

    public static function updatePassword(int $id, string $hash): void
    {
        Shop::central()->prepare('UPDATE superadmin_users SET password_hash = :hash WHERE id = :id')
            ->execute(['id' => $id, 'hash' => $hash]);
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
