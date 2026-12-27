<?php

declare(strict_types=1);

final class AuditLog
{
    public static function record(
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $detail = null,
        string $actorType = 'superadmin',
        ?int $actorId = null
    ): void {
        if ($actorId === null && $actorType === 'superadmin') {
            $actorId = SuperAuth::id();
        }
        Shop::central()->prepare(
            'INSERT INTO audit_logs (actor_type, actor_id, action, target_type, target_id, detail, ip)
             VALUES (:actor_type, :actor_id, :action, :target_type, :target_id, :detail, :ip)'
        )->execute([
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'detail' => $detail,
            'ip' => client_ip(),
        ]);
    }

    /** @return list<array<string, mixed>> */
    public static function recent(int $limit = 40): array
    {
        $limit = max(1, min(200, $limit));
        return Shop::central()->query(
            'SELECT * FROM audit_logs ORDER BY id DESC LIMIT ' . $limit
        )->fetchAll();
    }
}
