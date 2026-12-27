<?php

declare(strict_types=1);

final class DeviceService
{
    public const COOKIE = 'shoppane_device';

    public static function touch(): void
    {
        if (!Auth::check()) {
            return;
        }
        try {
            $token = (string) ($_COOKIE[self::COOKIE] ?? '');
            if ($token === '' || !preg_match('/^[a-f0-9]{32}$/', $token)) {
                $token = unique_token(16);
                self::setCookie($token);
            }
            $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 240);
            $label = self::labelFromUa($ua);
            $stmt = db()->prepare('SELECT id FROM devices WHERE token = :token');
            $stmt->execute(['token' => $token]);
            $id = $stmt->fetchColumn();
            if ($id) {
                db()->prepare(
                    'UPDATE devices SET last_seen_at = datetime(\'now\'), user_agent = :ua, user_id = :user_id, is_till = CASE WHEN :is_till = 1 THEN 1 ELSE is_till END WHERE id = :id'
                )->execute(['ua' => $ua, 'user_id' => Auth::id(), 'is_till' => str_contains(current_path(), '/admin/pos') ? 1 : 0, 'id' => (int) $id]);
            } else {
                db()->prepare(
                    'INSERT INTO devices (token, label, user_agent, last_seen_at, is_till, user_id)
                     VALUES (:token, :label, :ua, datetime(\'now\'), :is_till, :user_id)'
                )->execute([
                    'token' => $token,
                    'label' => $label,
                    'ua' => $ua,
                    'is_till' => str_contains(current_path(), '/admin/pos') ? 1 : 0,
                    'user_id' => Auth::id(),
                ]);
            }
            db()->prepare('UPDATE admin_users SET last_seen_at = datetime(\'now\') WHERE id = :id')
                ->execute(['id' => Auth::id()]);
        } catch (Throwable $e) {
            // Device tracking must not block admin pages.
        }
    }

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return db()->query(
            'SELECT d.*, u.full_name, u.username
             FROM devices d
             LEFT JOIN admin_users u ON u.id = d.user_id
             ORDER BY d.last_seen_at DESC, d.id DESC'
        )->fetchAll();
    }

    /** @return array<string, string> */
    public static function types(): array
    {
        return [
            'computer' => 'Computer',
            'mobile' => 'Phone or tablet',
            'printer' => 'Receipt printer',
            'scanner' => 'Barcode scanner',
            'card' => 'Card reader',
        ];
    }

    public static function isPeripheral(array $device): bool
    {
        return in_array((string) ($device['device_type'] ?? ''), ['printer', 'scanner', 'card'], true);
    }

    public static function isPending(array $device): bool
    {
        return !empty($device['pairing_code']);
    }

    public static function isOffline(array $device): bool
    {
        return !self::isPeripheral($device) && !self::isPending($device)
            && !self::isOnline($device['last_seen_at'] ?? null);
    }

    public static function browserName(?string $ua): string
    {
        $ua = (string) $ua;
        if ($ua === '') return '';
        foreach ([
            'Cursor/' => 'Cursor',
            'Edg/' => 'Edge',
            'EdgA/' => 'Edge',
            'OPR/' => 'Opera',
            'SamsungBrowser/' => 'Samsung Internet',
            'Firefox/' => 'Firefox',
            'FxiOS/' => 'Firefox',
            'CriOS/' => 'Chrome',
            'Chrome/' => 'Chrome',
            'Safari/' => 'Safari',
        ] as $needle => $name) {
            if (str_contains($ua, $needle)) return $name;
        }
        return '';
    }

    public static function add(string $label, string $type, string $connection, bool $isTill): int
    {
        $label = trim($label);
        if ($label === '') {
            throw new RuntimeException('Give this device a name.');
        }
        if (mb_strlen($label) > 100) {
            throw new RuntimeException('Device names can be up to 100 characters.');
        }
        if (!array_key_exists($type, self::types())) {
            throw new RuntimeException('Choose a device type.');
        }
        $peripheral = self::isPeripheral(['device_type' => $type]);
        if (!$peripheral && !in_array($connection, ['other', 'current'], true)) {
            throw new RuntimeException('Choose which device to connect.');
        }

        if (!$peripheral && $connection === 'current') {
            self::touch();
            $token = (string) ($_COOKIE[self::COOKIE] ?? '');
            $stmt = db()->prepare('SELECT id FROM devices WHERE token = :token');
            $stmt->execute(['token' => $token]);
            $id = (int) $stmt->fetchColumn();
            if (!$id) {
                throw new RuntimeException('Could not register this browser. Please try again.');
            }
            db()->prepare(
                'UPDATE devices SET label = :label, device_type = :type, is_till = CASE WHEN :till = 1 THEN 1 ELSE is_till END WHERE id = :id'
            )->execute(['label' => $label, 'type' => $type, 'till' => $isTill ? 1 : 0, 'id' => $id]);
            return $id;
        }

        db()->prepare(
            'INSERT INTO devices (token, label, user_agent, last_seen_at, is_till, user_id, device_type, pairing_code, pairing_expires_at)
             VALUES (:token, :label, \'\', NULL, :till, NULL, :type, :code, :expires)'
        )->execute([
            'token' => unique_token(16),
            'label' => $label,
            'till' => !$peripheral && $isTill ? 1 : 0,
            'type' => $type,
            'code' => $peripheral ? null : self::newPairingCode(),
            'expires' => $peripheral ? null : gmdate('Y-m-d H:i:s', time() + 7 * 86400),
        ]);
        return (int) db()->lastInsertId();
    }

    public static function normalizeCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    /** @return array<string, mixed>|null */
    public static function findPending(string $code): ?array
    {
        $code = self::normalizeCode($code);
        if (!preg_match('/^[A-Z0-9]{10}$/', $code)) {
            return null;
        }
        $stmt = db()->prepare('SELECT * FROM devices WHERE pairing_code = :code');
        $stmt->execute(['code' => $code]);
        $device = $stmt->fetch();
        if (!$device || (string) $device['pairing_expires_at'] < gmdate('Y-m-d H:i:s')) {
            return null;
        }
        return $device;
    }

    public static function renewPairing(int $id): void
    {
        $stmt = db()->prepare(
            'UPDATE devices SET pairing_code = :code, pairing_expires_at = :expires WHERE id = :id AND pairing_code IS NOT NULL'
        );
        $stmt->execute([
            'code' => self::newPairingCode(),
            'expires' => gmdate('Y-m-d H:i:s', time() + 7 * 86400),
            'id' => $id,
        ]);
        if ($stmt->rowCount() === 0) {
            throw new RuntimeException('This device is no longer waiting to connect.');
        }
    }

    public static function connect(string $code): string
    {
        $token = (string) ($_COOKIE[self::COOKIE] ?? '');
        $newCookie = !preg_match('/^[a-f0-9]{32}$/', $token);
        if ($newCookie) {
            $token = unique_token(16);
        }
        $pdo = db();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $pending = self::findPending($code);
            if (!$pending) {
                throw new RuntimeException('This connection link is invalid, expired, or already used. Ask the shop admin for a new link.');
            }
            $stmt = $pdo->prepare('SELECT * FROM devices WHERE token = :token');
            $stmt->execute(['token' => $token]);
            $existing = $stmt->fetch() ?: null;
            if ($existing) {
                $pdo->prepare('DELETE FROM devices WHERE id = :id')->execute(['id' => (int) $existing['id']]);
            }
            $pdo->prepare(
                'UPDATE devices SET token = :token, user_agent = :ua, user_id = :user_id,
                 last_seen_at = datetime(\'now\'), battery_note = :battery,
                 is_till = :till, pairing_code = NULL, pairing_expires_at = NULL
                 WHERE id = :id'
            )->execute([
                'token' => $token,
                'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 240),
                'user_id' => Auth::id(),
                'battery' => $existing['battery_note'] ?? null,
                'till' => !empty($pending['is_till']) || !empty($existing['is_till']) ? 1 : 0,
                'id' => (int) $pending['id'],
            ]);
            $pdo->exec('COMMIT');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->exec('ROLLBACK');
            }
            throw $e;
        }
        if ($newCookie) {
            self::setCookie($token);
        }
        return (string) $pending['label'];
    }

    private static function newPairingCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = '';
            for ($i = 0; $i < 10; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $stmt = db()->prepare('SELECT 1 FROM devices WHERE pairing_code = :code');
            $stmt->execute(['code' => $code]);
        } while ($stmt->fetchColumn());
        return $code;
    }

    private static function setCookie(string $token): void
    {
        setcookie(self::COOKIE, $token, [
            'expires' => time() + 86400 * 365,
            'path' => '/',
            'secure' => request_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE] = $token;
    }

    public static function rename(int $id, string $label): void
    {
        $label = trim($label);
        if ($label === '') {
            throw new RuntimeException('Give this device a name.');
        }
        db()->prepare('UPDATE devices SET label = :label WHERE id = :id')
            ->execute(['label' => $label, 'id' => $id]);
    }

    public static function forget(int $id): void
    {
        db()->prepare('DELETE FROM devices WHERE id = :id')->execute(['id' => $id]);
    }

    public static function isOnline(?string $lastSeen): bool
    {
        if (!$lastSeen) {
            return false;
        }
        return strtotime($lastSeen . ' UTC') >= time() - 180;
    }

    private static function labelFromUa(string $ua): string
    {
        $uaLower = strtolower($ua);
        if (str_contains($uaLower, 'iphone')) {
            return 'iPhone';
        }
        if (str_contains($uaLower, 'ipad')) {
            return 'iPad';
        }
        if (str_contains($uaLower, 'android')) {
            return 'Android';
        }
        if (str_contains($uaLower, 'mac')) {
            return 'Mac';
        }
        if (str_contains($uaLower, 'windows')) {
            return 'Windows PC';
        }
        if (str_contains($uaLower, 'linux')) {
            return 'Linux PC';
        }
        return 'Browser';
    }
}
