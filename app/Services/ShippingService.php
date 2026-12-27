<?php

declare(strict_types=1);

final class ShippingService
{
    public static function zones(bool $activeOnly = false): array
    {
        $sql = 'SELECT * FROM shipping_zones';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY name ASC, id ASC';
        return db()->query($sql)->fetchAll();
    }

    public static function findZone(int $id): ?array
    {
        $stmt = db()->prepare('SELECT * FROM shipping_zones WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function saveZone(?int $id, array $data): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('Zone name is required.');
        }
        $payload = [
            'name' => $name,
            'areas' => trim((string) ($data['areas'] ?? '')),
            'fee' => max(0, (int) ($data['fee'] ?? 0)),
            'free_over' => ($data['free_over'] ?? '') === '' || $data['free_over'] === null
                ? null
                : max(0, (int) $data['free_over']),
            'eta_days' => max(0, (int) ($data['eta_days'] ?? 2)),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
        ];
        if ($id) {
            $payload['id'] = $id;
            db()->prepare(
                'UPDATE shipping_zones
                 SET name = :name, areas = :areas, fee = :fee, free_over = :free_over,
                     eta_days = :eta_days, is_active = :is_active
                 WHERE id = :id'
            )->execute($payload);
            return $id;
        }
        db()->prepare(
            'INSERT INTO shipping_zones (name, areas, fee, free_over, eta_days, is_active)
             VALUES (:name, :areas, :fee, :free_over, :eta_days, :is_active)'
        )->execute($payload);
        return (int) db()->lastInsertId();
    }

    public static function deleteZone(int $id): void
    {
        db()->prepare('DELETE FROM shipping_zones WHERE id = :id')->execute(['id' => $id]);
    }

    public static function feeFor(int $zoneId, int $subtotal): array
    {
        $zone = self::findZone($zoneId);
        if (!$zone || (int) $zone['is_active'] !== 1) {
            throw new RuntimeException('Choose a delivery zone.');
        }
        $fee = (int) $zone['fee'];
        $freeOver = $zone['free_over'] !== null && $zone['free_over'] !== '' ? (int) $zone['free_over'] : null;
        if ($freeOver !== null && $subtotal >= $freeOver) {
            $fee = 0;
        }
        return ['zone' => $zone, 'fee' => $fee];
    }

    public static function forOrder(int $orderId): ?array
    {
        $stmt = db()->prepare('SELECT * FROM shipments WHERE order_id = :id ORDER BY id DESC LIMIT 1');
        $stmt->execute(['id' => $orderId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $events = json_decode((string) ($row['events_json'] ?? ''), true);
        $row['events'] = is_array($events) ? $events : [];
        return $row;
    }

    public static function board(string $tab = 'pending'): array
    {
        $map = [
            'pending' => ['paid'],
            'ready' => ['paid'],
            'shipped' => ['shipped'],
            'delivered' => ['delivered'],
        ];
        $tab = isset($map[$tab]) ? $tab : 'pending';
        if ($tab === 'pending') {
            $sql = "SELECT * FROM orders
                    WHERE channel != 'pos' AND payment_status = 'paid' AND status = 'paid'
                      AND (courier IS NULL OR courier = '')
                    ORDER BY created_at ASC, id ASC";
            return db()->query($sql)->fetchAll();
        }
        if ($tab === 'ready') {
            $sql = "SELECT * FROM orders
                    WHERE channel != 'pos' AND payment_status = 'paid' AND status = 'paid'
                      AND courier IS NOT NULL AND courier != ''
                    ORDER BY created_at ASC, id ASC";
            return db()->query($sql)->fetchAll();
        }
        $status = $tab === 'delivered' ? 'delivered' : 'shipped';
        $stmt = db()->prepare(
            "SELECT * FROM orders WHERE channel != 'pos' AND status = :status ORDER BY created_at DESC, id DESC"
        );
        $stmt->execute(['status' => $status]);
        return $stmt->fetchAll();
    }

    public static function counts(): array
    {
        return [
            'pending' => count(self::board('pending')),
            'ready' => count(self::board('ready')),
            'shipped' => count(self::board('shipped')),
            'delivered' => count(self::board('delivered')),
        ];
    }

    public static function markReady(int $orderId, string $courier): void
    {
        $courier = trim($courier);
        if ($courier === '') {
            throw new InvalidArgumentException('Courier is required.');
        }
        db()->prepare('UPDATE orders SET courier = :courier WHERE id = :id')
            ->execute(['courier' => $courier, 'id' => $orderId]);
        self::upsertShipment($orderId, $courier, null, 'ready', 'Packed and ready to ship');
    }

    public static function markShipped(array $orderIds, string $courier, string $tracking): void
    {
        $courier = trim($courier);
        $tracking = trim($tracking);
        if ($courier === '') {
            throw new InvalidArgumentException('Courier is required.');
        }
        foreach ($orderIds as $orderId) {
            $orderId = (int) $orderId;
            if ($orderId < 1) {
                continue;
            }
            db()->prepare(
                "UPDATE orders
                 SET status = 'shipped', courier = :courier, tracking_number = :tracking,
                     shipped_at = datetime('now')
                 WHERE id = :id"
            )->execute(['courier' => $courier, 'tracking' => $tracking !== '' ? $tracking : null, 'id' => $orderId]);
            self::upsertShipment($orderId, $courier, $tracking !== '' ? $tracking : null, 'shipped', 'Parcel handed to ' . $courier);
        }
    }

    public static function markDelivered(int $orderId): void
    {
        db()->prepare(
            "UPDATE orders SET status = 'delivered', delivered_at = datetime('now') WHERE id = :id"
        )->execute(['id' => $orderId]);
        $ship = self::forOrder($orderId);
        self::upsertShipment(
            $orderId,
            (string) ($ship['courier'] ?? ''),
            (string) ($ship['tracking'] ?? ''),
            'delivered',
            'Delivered to the customer'
        );
    }

    private static function upsertShipment(int $orderId, string $courier, ?string $tracking, string $status, string $event): void
    {
        $existing = self::forOrder($orderId);
        $events = $existing['events'] ?? [];
        $events[] = ['at' => date('Y-m-d H:i:s'), 'status' => $status, 'note' => $event];
        $json = json_encode($events, JSON_UNESCAPED_UNICODE) ?: '[]';
        if ($existing) {
            db()->prepare(
                'UPDATE shipments
                 SET courier = :courier, tracking = :tracking, status = :status, events_json = :events, updated_at = datetime(\'now\')
                 WHERE id = :id'
            )->execute([
                'courier' => $courier !== '' ? $courier : ($existing['courier'] ?? null),
                'tracking' => $tracking !== null && $tracking !== '' ? $tracking : ($existing['tracking'] ?? null),
                'status' => $status,
                'events' => $json,
                'id' => (int) $existing['id'],
            ]);
            return;
        }
        db()->prepare(
            'INSERT INTO shipments (order_id, courier, tracking, status, events_json)
             VALUES (:order_id, :courier, :tracking, :status, :events)'
        )->execute([
            'order_id' => $orderId,
            'courier' => $courier !== '' ? $courier : null,
            'tracking' => $tracking,
            'status' => $status,
            'events' => $json,
        ]);
    }
}
