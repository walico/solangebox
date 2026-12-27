<?php

declare(strict_types=1);

final class MemberService
{
    /** @return array<string, array{key:string,label:string,min:int,rate:int,perks:string}> */
    public static function tiers(): array
    {
        $grove = max(0, (int) setting('tier_grove_min', '120000'));
        $canopy = max($grove + 1, (int) setting('tier_canopy_min', '350000'));
        return [
            'sprout' => [
                'key' => 'sprout',
                'label' => 'Sprout',
                'min' => 0,
                'rate' => max(1, (int) setting('points_rate_sprout', '1')),
                'perks' => 'Earn 1 point per MK 100. Early access to restocks.',
            ],
            'grove' => [
                'key' => 'grove',
                'label' => 'Grove',
                'min' => $grove,
                'rate' => max(1, (int) setting('points_rate_grove', '2')),
                'perks' => 'Earn 2 points per MK 100. Customer pricing on seasonal drops.',
            ],
            'canopy' => [
                'key' => 'canopy',
                'label' => 'Canopy',
                'min' => $canopy,
                'rate' => max(1, (int) setting('points_rate_canopy', '3')),
                'perks' => 'Earn 3 points per MK 100. First look at new arrivals.',
            ],
        ];
    }

    public static function tierForSpend(int $spent): string
    {
        $tiers = self::tiers();
        if ($spent >= $tiers['canopy']['min']) {
            return 'canopy';
        }
        if ($spent >= $tiers['grove']['min']) {
            return 'grove';
        }
        return 'sprout';
    }

    public static function pointsFor(int $amount, string $tier): int
    {
        $rate = self::tiers()[$tier]['rate'] ?? 1;
        return (int) floor(max(0, $amount) / 100) * $rate;
    }

    public static function refresh(int $customerId): void
    {
        if ($customerId < 1) {
            return;
        }
        $stmt = db()->prepare(
            "SELECT COALESCE(SUM(total - IFNULL(refunded_amount, 0)), 0)
             FROM orders WHERE customer_id = :id AND payment_status = 'paid'"
        );
        $stmt->execute(['id' => $customerId]);
        $spent = (int) $stmt->fetchColumn();
        $tier = self::tierForSpend($spent);
        db()->prepare('UPDATE customers SET tier = :tier WHERE id = :id')
            ->execute(['tier' => $tier, 'id' => $customerId]);
    }

    public static function award(int $customerId, int $amount): int
    {
        if ($customerId < 1 || $amount <= 0) {
            return 0;
        }
        $customer = Customer::find($customerId);
        if (!$customer) {
            return 0;
        }
        $tier = (string) ($customer['tier'] ?? 'sprout');
        $points = self::pointsFor($amount, $tier);
        if ($points > 0) {
            db()->prepare('UPDATE customers SET points = points + :points WHERE id = :id')
                ->execute(['points' => $points, 'id' => $customerId]);
        }
        self::refresh($customerId);
        return $points;
    }

    public static function revoke(int $customerId, int $amount): void
    {
        if ($customerId < 1 || $amount <= 0) {
            return;
        }
        $customer = Customer::find($customerId);
        if (!$customer) {
            return;
        }
        $points = self::pointsFor($amount, (string) ($customer['tier'] ?? 'sprout'));
        db()->prepare('UPDATE customers SET points = MAX(0, points - :points) WHERE id = :id')
            ->execute(['points' => $points, 'id' => $customerId]);
        self::refresh($customerId);
    }

    /** @return list<array<string, mixed>> */
    public static function board(string $q = '', string $tier = '', string $sort = 'recent'): array
    {
        $rows = Customer::all($q);
        if (in_array($tier, ['sprout', 'grove', 'canopy'], true)) {
            $rows = array_values(array_filter($rows, static fn ($row) => ($row['tier'] ?? 'sprout') === $tier));
        }
        if ($sort === 'spend') {
            usort($rows, static fn ($a, $b) => ((int) $b['spent'] <=> (int) $a['spent']) ?: strcasecmp((string) $a['name'], (string) $b['name']));
        }
        return $rows;
    }

    /** @return array<string, array{count:int,share:int}> */
    public static function tierCounts(): array
    {
        $out = [
            'sprout' => ['count' => 0, 'share' => 0],
            'grove' => ['count' => 0, 'share' => 0],
            'canopy' => ['count' => 0, 'share' => 0],
        ];
        $total = 0;
        foreach (db()->query("SELECT IFNULL(tier, 'sprout') AS tier, COUNT(*) AS c FROM customers GROUP BY IFNULL(tier, 'sprout')")->fetchAll() as $row) {
            $key = (string) $row['tier'];
            if (!isset($out[$key])) {
                $key = 'sprout';
            }
            $out[$key]['count'] = (int) $row['c'];
            $total += (int) $row['c'];
        }
        foreach ($out as $key => $row) {
            $out[$key]['share'] = $total > 0 ? (int) round(($row['count'] / $total) * 100) : 0;
        }
        return $out;
    }

    /** @return list<array{when:string,label:string,points:int}> */
    public static function history(int $customerId): array
    {
        $customer = Customer::find($customerId);
        $tier = (string) ($customer['tier'] ?? 'sprout');
        $rows = [];
        foreach (Customer::orders($customerId) as $order) {
            if (($order['payment_status'] ?? '') !== 'paid') {
                continue;
            }
            $earned = self::pointsFor((int) $order['total'], $tier);
            $rows[] = [
                'when' => (string) $order['created_at'],
                'label' => 'Sale #' . $order['id'],
                'points' => $earned,
            ];
            $refunded = (int) ($order['refunded_amount'] ?? 0);
            if ($refunded > 0) {
                $rows[] = [
                    'when' => (string) $order['created_at'],
                    'label' => 'Refund on #' . $order['id'],
                    'points' => -self::pointsFor($refunded, $tier),
                ];
            }
        }
        return $rows;
    }
}
