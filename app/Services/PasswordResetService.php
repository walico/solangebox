<?php

declare(strict_types=1);

final class PasswordResetService
{
    private const TTL_SECONDS = 3600;

    public static function requestPlatform(string $login): void
    {
        $login = trim($login);
        if ($login === '') {
            return;
        }

        $super = self::findSuper($login);
        if ($super) {
            $email = trim((string) ($super['email'] ?? ''));
            $url = self::issue('superadmin', (int) $super['id'], null, 'reset');
            if ($email !== '') {
                Mailer::send($email, 'Reset your ShopPane password', "Reset your password:\n" . $url . "\nThis link expires in 1 hour.");
            }
            return;
        }

        $match = self::findShopAdmin($login);
        if ($match === null) {
            return;
        }
        $url = self::issue('shop_admin', $match['admin_id'], $match['shop_id'], 'admin/reset', $match['host']);
        if ($match['email'] !== '') {
            Mailer::send($match['email'], 'Reset your ShopPane password', "Reset your password:\n" . $url . "\nThis link expires in 1 hour.");
        }
    }

    public static function requestShopFor(int $shopId, string $login): void
    {
        $shop = BillingService::shopRow($shopId);
        if (!$shop) {
            return;
        }
        $pdo = Shop::openDatabaseFile((string) $shop['db_file']);
        if ($pdo === null) {
            return;
        }
        $stmt = $pdo->prepare(
            'SELECT id, email FROM admin_users WHERE LOWER(username) = :login LIMIT 1'
        );
        $stmt->execute(['login' => strtolower(trim($login))]);
        $user = $stmt->fetch();
        if (!$user) {
            return;
        }
        $hostStmt = Shop::central()->prepare(
            'SELECT host FROM shop_domains WHERE shop_id = :id AND verified = 1 ORDER BY is_custom ASC, id ASC LIMIT 1'
        );
        $hostStmt->execute(['id' => $shopId]);
        $host = (string) $hostStmt->fetchColumn();
        if ($host === '') {
            return;
        }
        $url = self::issue('shop_admin', (int) $user['id'], $shopId, 'admin/reset', $host);
        $email = trim((string) ($user['email'] ?? ''));
        if ($email !== '') {
            Mailer::send($email, 'Reset your ShopPane password', "Reset your password:\n" . $url . "\nThis link expires in 1 hour.");
        }
    }

    public static function requestShop(string $login): void
    {
        $login = trim($login);
        if ($login === '') {
            return;
        }
        $stmt = db()->prepare(
            'SELECT id, email FROM admin_users WHERE login_enabled = 1 AND (LOWER(username) = :login OR LOWER(IFNULL(email, \'\')) = :login) LIMIT 1'
        );
        $needle = strtolower($login);
        $stmt->execute(['login' => $needle]);
        $user = $stmt->fetch();
        if (!$user) {
            return;
        }
        $url = self::issue('shop_admin', (int) $user['id'], Shop::id(), 'admin/reset', Shop::host());
        $email = trim((string) ($user['email'] ?? ''));
        if ($email === '') {
            $email = trim((string) setting('email', ''));
        }
        if ($email !== '') {
            Mailer::send($email, 'Reset your ShopPane password', "Reset your password:\n" . $url . "\nThis link expires in 1 hour.");
        }
    }

    /** @return array{account_type:string, account_id:int, shop_id:?int}|null */
    public static function peek(string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        $stmt = Shop::central()->prepare(
            'SELECT account_type, account_id, shop_id FROM password_resets
             WHERE token_hash = :hash AND used_at IS NULL AND expires_at >= :now'
        );
        $stmt->execute([
            'hash' => hash('sha256', $token),
            'now' => gmdate('Y-m-d H:i:s'),
        ]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return [
            'account_type' => (string) $row['account_type'],
            'account_id' => (int) $row['account_id'],
            'shop_id' => $row['shop_id'] !== null ? (int) $row['shop_id'] : null,
        ];
    }

    public static function complete(string $token, string $password, string $confirm): void
    {
        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Use a password of at least 8 characters.');
        }
        if (!hash_equals($password, $confirm)) {
            throw new InvalidArgumentException('The passwords do not match.');
        }
        if (in_array($password, ['shoppane', 'solangebox'], true)) {
            throw new InvalidArgumentException('Choose a password that is not a demo default.');
        }

        $row = self::peek($token);
        if ($row === null) {
            throw new InvalidArgumentException('That reset link is invalid or has expired.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        if ($row['account_type'] === 'superadmin') {
            SuperAdminUser::updatePassword($row['account_id'], $hash);
        } elseif ($row['account_type'] === 'shop_admin') {
            if ($row['shop_id'] === null) {
                throw new InvalidArgumentException('That reset link is invalid or has expired.');
            }
            $shop = BillingService::shopRow($row['shop_id']);
            if (!$shop) {
                throw new InvalidArgumentException('That reset link is invalid or has expired.');
            }
            $pdo = Shop::openDatabaseFile((string) $shop['db_file']);
            if ($pdo === null) {
                throw new RuntimeException('Could not update that account.');
            }
            $pdo->prepare('UPDATE admin_users SET password_hash = :hash WHERE id = :id')
                ->execute(['hash' => $hash, 'id' => $row['account_id']]);
        } else {
            throw new InvalidArgumentException('That reset link is invalid or has expired.');
        }

        Shop::central()->prepare(
            'UPDATE password_resets SET used_at = :now WHERE token_hash = :hash'
        )->execute([
            'now' => gmdate('Y-m-d H:i:s'),
            'hash' => hash('sha256', $token),
        ]);
    }

    private static function issue(string $type, int $accountId, ?int $shopId, string $path, ?string $host = null): string
    {
        Shop::central()->prepare('DELETE FROM password_resets WHERE expires_at < :now OR used_at IS NOT NULL')
            ->execute(['now' => gmdate('Y-m-d H:i:s')]);

        $token = unique_token(32);
        Shop::central()->prepare(
            'INSERT INTO password_resets (token_hash, account_type, account_id, shop_id, expires_at)
             VALUES (:hash, :type, :account_id, :shop_id, :expires_at)'
        )->execute([
            'hash' => hash('sha256', $token),
            'type' => $type,
            'account_id' => $accountId,
            'shop_id' => $shopId,
            'expires_at' => gmdate('Y-m-d H:i:s', time() + self::TTL_SECONDS),
        ]);

        $query = $path . '?token=' . $token;
        if ($host) {
            return tenant_absolute_url($host, $query);
        }
        $platformHost = (string) (config('platform.hosts')[0] ?? 'localhost');
        return tenant_absolute_url($platformHost, $query);
    }

    /** @return array<string, mixed>|null */
    private static function findSuper(string $login): ?array
    {
        $stmt = Shop::central()->prepare(
            'SELECT * FROM superadmin_users WHERE LOWER(username) = :login OR LOWER(IFNULL(email, \'\')) = :login LIMIT 1'
        );
        $stmt->execute(['login' => strtolower($login)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return array{shop_id:int, admin_id:int, host:string, email:string}|null */
    private static function findShopAdmin(string $login): ?array
    {
        $shops = Shop::central()->query(
            "SELECT s.id, s.db_file, d.host
             FROM shops s
             JOIN shop_domains d ON d.shop_id = s.id
             WHERE s.status = 'active'
             ORDER BY s.id ASC"
        )->fetchAll();
        $needle = strtolower($login);
        foreach ($shops as $shop) {
            $pdo = Shop::openDatabaseFile((string) $shop['db_file']);
            if ($pdo === null) {
                continue;
            }
            $stmt = $pdo->prepare(
                'SELECT id, email FROM admin_users WHERE login_enabled = 1 AND (LOWER(username) = :login OR LOWER(IFNULL(email, \'\')) = :login) LIMIT 1'
            );
            $stmt->execute(['login' => $needle]);
            $user = $stmt->fetch();
            if (!$user) {
                continue;
            }
            $email = trim((string) ($user['email'] ?? ''));
            if ($email === '') {
                try {
                    $email = trim((string) $pdo->query("SELECT value FROM settings WHERE key = 'email' LIMIT 1")->fetchColumn());
                } catch (Throwable) {
                    $email = '';
                }
            }
            return [
                'shop_id' => (int) $shop['id'],
                'admin_id' => (int) $user['id'],
                'host' => (string) $shop['host'],
                'email' => $email,
            ];
        }
        return null;
    }
}
