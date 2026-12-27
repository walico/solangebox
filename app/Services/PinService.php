<?php

declare(strict_types=1);

final class PinService
{
    public const MAX_ATTEMPTS = 3;
    public const LOCKED_MESSAGE = 'This account is locked after 3 failed PIN attempts. Ask an admin to reset your PIN to unlock it.';

    public static function valid(string $pin): bool
    {
        return preg_match('/\A[0-9]{4}\z/', $pin) === 1;
    }

    public static function generate(): string
    {
        return str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    private static function transaction(callable $callback): mixed
    {
        $pdo = db();
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $result = $callback($pdo);
            $pdo->exec('COMMIT');
            return $result;
        } catch (Throwable $e) {
            try {
                $pdo->exec('ROLLBACK');
            } catch (Throwable $ignored) {
            }
            throw $e;
        }
    }

    /** Verify the signed-in user's PIN and optionally replace it. */
    public static function verify(int $id, string $secret, ?string $newPin = null): array
    {
        $newHash = $newPin !== null ? password_hash($newPin, PASSWORD_DEFAULT) : null;
        $result = self::transaction(static function (PDO $pdo) use ($id, $secret, $newHash): array {
            $user = AdminUser::find($id);
            if (!$user || (int) $user['is_active'] !== 1 || (int) ($user['login_enabled'] ?? 1) !== 1) {
                return ['ok' => false, 'locked' => false, 'error' => 'This account is unavailable.'];
            }
            if (!empty($user['pin_locked'])) {
                return ['ok' => false, 'locked' => true, 'error' => self::LOCKED_MESSAGE];
            }
            if ((int) ($user['pin_session_version'] ?? 0) !== (int) ($_SESSION['admin_pin_version'] ?? 0)) {
                return ['ok' => false, 'locked' => true, 'error' => 'Please sign in to continue.'];
            }
            $hash = (string) ($user['pin_hash'] ?? '');
            $legacy = !empty($user['pin_legacy']);

            if ($hash === '' && $newHash === null) {
                return ['ok' => true];
            }

            $usePassword = ($hash === '' || $legacy);
            if ($usePassword) {
                $scope = 'pin-password:' . Shop::id();
                if (LoginRateLimiter::tooMany($scope, (string) $user['username'])) {
                    return ['ok' => false, 'error' => LoginRateLimiter::message()];
                }
                if ($secret === '' || !password_verify($secret, (string) $user['password_hash'])) {
                    LoginRateLimiter::hit($scope, (string) $user['username'], false);
                    return ['ok' => false, 'error' => 'Your account password is incorrect.'];
                }
                LoginRateLimiter::hit($scope, (string) $user['username'], true);
                if ($newHash !== null) {
                    $pdo->prepare('UPDATE admin_users SET pin_hash = ?, pin_legacy = 0, pin_failed_attempts = 0 WHERE id = ?')
                        ->execute([$newHash, $id]);
                }
                return ['ok' => true, 'legacy' => $legacy];
            }

            if (self::valid($secret) && password_verify($secret, $hash)) {
                if ($newHash !== null) {
                    $pdo->prepare('UPDATE admin_users SET pin_hash = ?, pin_legacy = 0, pin_failed_attempts = 0 WHERE id = ?')
                        ->execute([$newHash, $id]);
                } else {
                    $pdo->prepare('UPDATE admin_users SET pin_failed_attempts = 0 WHERE id = ?')->execute([$id]);
                }
                return ['ok' => true];
            }

            $attempts = (int) $user['pin_failed_attempts'] + 1;
            $locked = $attempts >= self::MAX_ATTEMPTS;
            $pdo->prepare(
                'UPDATE admin_users SET pin_failed_attempts = ?, pin_locked = ?,
                 pin_session_version = pin_session_version + ? WHERE id = ?'
            )->execute([$attempts, $locked ? 1 : 0, $locked ? 1 : 0, $id]);
            if ($locked) {
                return ['ok' => false, 'locked' => true, 'error' => self::LOCKED_MESSAGE, 'name' => (string) ($user['full_name'] ?: $user['username'])];
            }
            $remaining = self::MAX_ATTEMPTS - $attempts;
            return [
                'ok' => false,
                'locked' => false,
                'error' => 'That PIN did not match. ' . $remaining . ($remaining === 1 ? ' attempt' : ' attempts') . ' remaining before your account is locked.',
            ];
        });

        if (!empty($result['locked']) && isset($result['name'])) {
            ShopActivity::log('staff', 'Locked account for ' . $result['name'] . ' after 3 failed PIN attempts', [
                'type' => 'user',
                'id' => $id,
            ]);
        }
        if (!empty($result['locked'])) {
            Auth::logout();
        }
        return $result;
    }

    public static function reset(int $id, string $pin): void
    {
        if (!self::valid($pin)) {
            throw new InvalidArgumentException('The PIN must be 4 digits.');
        }
        db()->prepare(
            'UPDATE admin_users SET pin_hash = ?, pin_legacy = 0, pin_failed_attempts = 0, pin_locked = 0 WHERE id = ?'
        )->execute([password_hash($pin, PASSWORD_DEFAULT), $id]);
    }
}
