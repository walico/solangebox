<?php

declare(strict_types=1);

final class LoginRateLimiter
{
    public static function tooMany(string $scope, string $username): bool
    {
        self::prune();
        $max = max(1, (int) config('security.login_max_attempts', 8));
        $window = max(1, (int) config('security.login_window_minutes', 15));
        $stmt = Shop::central()->prepare(
            "SELECT COUNT(*) FROM login_attempts
             WHERE ip = :ip AND scope = :scope AND success = 0
               AND attempted_at >= datetime('now', :window)"
        );
        $stmt->execute([
            'ip' => client_ip(),
            'scope' => $scope,
            'window' => '-' . $window . ' minutes',
        ]);
        return (int) $stmt->fetchColumn() >= $max;
    }

    public static function hit(string $scope, string $username, bool $success): void
    {
        Shop::central()->prepare(
            'INSERT INTO login_attempts (ip, username, scope, success)
             VALUES (:ip, :username, :scope, :success)'
        )->execute([
            'ip' => client_ip(),
            'username' => strtolower(trim($username)),
            'scope' => $scope,
            'success' => $success ? 1 : 0,
        ]);
        if ($success) {
            Shop::central()->prepare(
                'DELETE FROM login_attempts WHERE ip = :ip AND scope = :scope AND success = 0'
            )->execute([
                'ip' => client_ip(),
                'scope' => $scope,
            ]);
        }
    }

    public static function message(): string
    {
        $window = max(1, (int) config('security.login_window_minutes', 15));
        return 'Too many sign-in attempts. Wait ' . $window . ' minutes and try again.';
    }

    private static function prune(): void
    {
        Shop::central()->exec("DELETE FROM login_attempts WHERE attempted_at < datetime('now', '-1 day')");
    }
}
