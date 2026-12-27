<?php

declare(strict_types=1);

/**
 * One-time sign-in tokens that carry a shop admin from the platform host
 * (localhost) to their shop host (e.g. kaleki.localhost). Sessions are per host,
 * so the platform cannot set the shop's session directly.
 */
final class HandoffService
{
    private const TTL_SECONDS = 60;

    /** Create a token for a verified shop admin and return the raw token for the URL. */
    public static function issue(int $shopId, int $adminUserId): string
    {
        $pdo = Shop::central();
        $now = time();

        $pdo->prepare('DELETE FROM login_handoffs WHERE expires_at < :now OR used_at IS NOT NULL')
            ->execute(['now' => self::stamp($now)]);

        $token = unique_token(32);
        $pdo->prepare(
            'INSERT INTO login_handoffs (token_hash, shop_id, admin_user_id, expires_at)
             VALUES (:hash, :shop_id, :admin_user_id, :expires_at)'
        )->execute([
            'hash' => self::hash($token),
            'shop_id' => $shopId,
            'admin_user_id' => $adminUserId,
            'expires_at' => self::stamp($now + self::TTL_SECONDS),
        ]);

        return $token;
    }

    /**
     * Consume a token for the given shop. Returns the admin user id, or null when the
     * token is unknown, expired, already used, or issued for a different shop.
     */
    public static function consume(string $token, int $shopId): ?int
    {
        if ($token === '') {
            return null;
        }

        $pdo = Shop::central();
        $hash = self::hash($token);
        $now = self::stamp(time());

        $mark = $pdo->prepare(
            'UPDATE login_handoffs
             SET used_at = :now
             WHERE token_hash = :hash AND shop_id = :shop_id
               AND used_at IS NULL AND expires_at >= :now2'
        );
        $mark->execute(['now' => $now, 'hash' => $hash, 'shop_id' => $shopId, 'now2' => $now]);
        if ($mark->rowCount() !== 1) {
            return null;
        }

        $stmt = $pdo->prepare('SELECT admin_user_id FROM login_handoffs WHERE token_hash = :hash');
        $stmt->execute(['hash' => $hash]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    private static function stamp(int $timestamp): string
    {
        return gmdate('Y-m-d H:i:s', $timestamp);
    }
}
