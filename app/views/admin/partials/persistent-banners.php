<?php
(static function (array $types): void {
    $banners = [];
    if (in_array('stock', $types, true) && (Auth::can('products.manage') || Auth::can('inventory.manage'))) {
        $stmt = db()->prepare(
            "SELECT p.id, p.name, p.stock FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.stock <= 0 OR p.stock <= (CASE WHEN p.reorder_at IS NOT NULL AND p.reorder_at != '' THEN MAX(0, CAST(p.reorder_at AS INTEGER)) ELSE :threshold END)
             ORDER BY p.stock ASC, p.name ASC"
        );
        $stmt->execute(['threshold' => low_stock_threshold()]);
        $low = $stmt->fetchAll();
        if ($low) {
            $count = count($low);
            $out = count(array_filter($low, static fn ($p) => (int) $p['stock'] <= 0));
            $names = array_map(static fn ($p) => (string) $p['name'], array_slice($low, 0, 3));
            $detail = implode(', ', $names);
            if ($count > 3) {
                $detail .= ' and ' . ($count - 3) . ' more';
            }
            $detail .= '.';
            if ($out > 0) {
                $detail .= ' ' . $out . ' sold out.';
            }
            $filter = $out === $count ? 'out' : ($out > 0 ? '' : 'low');
            $banners[] = [
                'type' => 'stock',
                'tone' => $out === $count ? 'danger' : 'warning',
                'title' => $count === 1 ? '1 product needs restocking' : $count . ' products need restocking',
                'detail' => $detail,
                'href' => url('admin/products?tab=stock&stock=' . $filter),
                'action' => 'View stock',
            ];
        }
    }

    if (in_array('payment', $types, true) && (Auth::user()['role'] ?? '') === 'owner') {
        $billing = BillingService::snapshot(Shop::id());
        $status = (string) ($billing['billing_status'] ?? '');
        $invoice = $billing['open_invoice'] ?? null;
        $due = null;
        $amount = (int) ($billing['price_monthly'] ?? 0);
        if (!empty($billing['scheduled_plan_id'])) {
            $scheduledPlan = Plan::find((int) $billing['scheduled_plan_id']);
            if ($scheduledPlan) {
                $amount = (int) $scheduledPlan['price_monthly'];
            }
        }
        if ($invoice) {
            $due = (string) ($invoice['due_at'] ?? '');
            $amount = (int) $invoice['amount'];
        } elseif ($status === 'trial') {
            $due = (string) ($billing['trial_ends_at'] ?? ($billing['current_period_end'] ?? ''));
        } elseif (in_array($status, ['active', 'past_due'], true)) {
            $due = (string) ($billing['current_period_end'] ?? '');
        }

        $ts = $due ? strtotime($due) : false;
        $days = null;
        if ($ts !== false) {
            $today = new DateTimeImmutable('today');
            $dueDay = new DateTimeImmutable(date('Y-m-d', $ts));
            $days = (int) $today->diff($dueDay)->format('%r%a');
        }
        $show = $invoice !== null || $status === 'past_due'
            || ($days !== null && $days <= 7 && $amount > 0);
        if ($show) {
            if ($invoice || $status === 'past_due') {
                $title = $days !== null && $days < 0 ? 'Subscription payment is overdue' : 'Subscription payment is due';
            } elseif ($days === 0) {
                $title = 'Your next payment is due today';
            } elseif ($days === 1) {
                $title = 'Your next payment is due tomorrow';
            } elseif ($days !== null && $days < 0) {
                $title = 'Subscription payment is due';
            } else {
                $title = 'Your next payment is due in ' . $days . ' days';
            }
            $detail = platform_money($amount);
            if ($ts !== false) {
                $detail .= ' · Due ' . date('j M Y', $ts);
            }
            $banners[] = [
                'type' => 'payment',
                'tone' => ($days !== null && $days < 0) || ($status === 'past_due' && empty($billing['in_grace'])) ? 'danger' : 'warning',
                'title' => $title,
                'detail' => $detail,
                'href' => url('admin/billing#billing-overview'),
                'action' => 'View billing',
            ];
        }
    }

    if (!$banners) {
        return;
    }
    echo '<div class="persistent-banners">';
    foreach ($banners as $banner) {
        $tone = $banner['tone'] ?? 'info';
        echo '<div class="settings-info persistent-banner persistent-banner-' . e($banner['type']) . ' ui-banner-' . e($tone) . '" role="status" data-persistent-banner="' . e($banner['type']) . '">';
        echo banner_icon($tone);
        echo '<div class="persistent-banner-text"><strong>' . e($banner['title']) . '</strong><span>' . e($banner['detail']) . '</span></div>';
        echo '<a href="' . e($banner['href']) . '">' . e($banner['action']) . '</a>';
        echo '</div>';
    }
    echo '</div>';
})($persistent_banner_types ?? ['stock', 'payment']);
unset($persistent_banner_types);
?>
