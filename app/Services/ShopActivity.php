<?php

declare(strict_types=1);

final class ShopActivity
{
    /** @param array{type?:string,id?:int}|null $target */
    public static function log(string $kind, string $summary, ?array $target = null): void
    {
        $allowed = ['sale', 'refund', 'cash', 'stock', 'staff', 'settings', 'signin'];
        if (!in_array($kind, $allowed, true)) {
            $kind = 'settings';
        }
        try {
            db()->prepare(
                'INSERT INTO shop_activity (user_id, kind, summary, target_type, target_id)
                 VALUES (:user_id, :kind, :summary, :target_type, :target_id)'
            )->execute([
                'user_id' => Auth::id(),
                'kind' => $kind,
                'summary' => $summary,
                'target_type' => $target['type'] ?? null,
                'target_id' => isset($target['id']) ? (int) $target['id'] : null,
            ]);
            db()->exec("DELETE FROM shop_activity WHERE created_at < datetime('now', '-90 days')");
        } catch (Throwable $e) {
            // Activity logging must not break the original action.
        }
    }

    /** @return list<array<string, mixed>> */
    public static function recent(string $kind = '', ?int $userId = null, int $limit = 200): array
    {
        $where = ['1=1'];
        $params = [];
        if ($kind !== '') {
            $where[] = 'a.kind = :kind';
            $params['kind'] = $kind;
        }
        if ($userId) {
            $where[] = 'a.user_id = :user_id';
            $params['user_id'] = $userId;
        }
        $sql = 'SELECT a.*, u.full_name, u.username
                FROM shop_activity a
                LEFT JOIN admin_users u ON u.id = a.user_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY a.created_at DESC, a.id DESC
                LIMIT ' . max(1, min(400, $limit));
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array<string, int> */
    public static function counts(): array
    {
        $out = ['all' => 0, 'sale' => 0, 'refund' => 0, 'cash' => 0, 'stock' => 0, 'staff' => 0, 'settings' => 0, 'signin' => 0];
        foreach (db()->query('SELECT kind, COUNT(*) AS c FROM shop_activity GROUP BY kind')->fetchAll() as $row) {
            $kind = (string) $row['kind'];
            $out[$kind] = (int) $row['c'];
            $out['all'] += (int) $row['c'];
        }
        return $out;
    }
}
