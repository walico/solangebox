<?php

declare(strict_types=1);

final class AdminShippingController
{
    public function index(): void
    {
        Auth::requirePermission('shipping.manage');
        if (!Auth::requireFeature('shipping')) {
            return;
        }
        $tab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'pending';
        if (!in_array($tab, ['pending', 'ready', 'shipped', 'delivered', 'zones'], true)) {
            $tab = 'pending';
        }
        $target = 'admin/customer-orders?tab=' . $tab;
        if ($tab === 'zones' && !empty($_GET['zone']) && is_scalar($_GET['zone'])) {
            $target .= '&zone=' . (int) $_GET['zone'];
        }
        redirect($target);
    }

    public function saveZone(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            $id = (int) ($_POST['id'] ?? 0);
            ShippingService::saveZone($id > 0 ? $id : null, [
                'name' => (string) ($_POST['name'] ?? ''),
                'areas' => (string) ($_POST['areas'] ?? ''),
                'fee' => (int) ($_POST['fee'] ?? 0),
                'free_over' => (string) ($_POST['free_over'] ?? ''),
                'eta_days' => (int) ($_POST['eta_days'] ?? 2),
                'is_active' => !empty($_POST['is_active']),
            ]);
            flash('success', 'Delivery zone saved.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/customer-orders?tab=zones');
    }

    public function deleteZone(): void
    {
        $this->guard();
        Csrf::verify();
        ShippingService::deleteZone((int) ($_POST['id'] ?? 0));
        flash('success', 'Delivery zone deleted.');
        redirect('admin/customer-orders?tab=zones');
    }

    public function ready(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            ShippingService::markReady((int) ($_POST['order_id'] ?? 0), (string) ($_POST['courier'] ?? ''));
            flash('success', 'Order marked ready.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect($this->returnTo('ready'));
    }

    public function ship(): void
    {
        $this->guard();
        Csrf::verify();
        try {
            $ids = $_POST['order_ids'] ?? [];
            if (!is_array($ids)) {
                $ids = [];
            }
            if (!$ids && !empty($_POST['order_id'])) {
                $ids = [(int) $_POST['order_id']];
            }
            ShippingService::markShipped($ids, (string) ($_POST['courier'] ?? ''), (string) ($_POST['tracking'] ?? ''));
            flash('success', 'Orders marked shipped.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect($this->returnTo('shipped'));
    }

    public function deliver(): void
    {
        $this->guard();
        Csrf::verify();
        ShippingService::markDelivered((int) ($_POST['order_id'] ?? 0));
        flash('success', 'Order marked delivered.');
        redirect($this->returnTo('delivered'));
    }

    private function returnTo(string $tab): string
    {
        $detail = (int) (is_scalar($_POST['return_order'] ?? null) ? $_POST['return_order'] : 0);
        if ($detail > 0 && Auth::can('orders.manage')) {
            return 'admin/orders/' . $detail . '?from=customer-orders';
        }
        $return = $_POST['return_tab'] ?? null;
        if (is_string($return) && in_array($return, ['all', 'pending', 'ready', 'shipped', 'delivered'], true)) {
            return 'admin/customer-orders?tab=' . $return;
        }
        return 'admin/customer-orders?tab=' . $tab;
    }

    private function guard(): void
    {
        Auth::requirePermission('shipping.manage');
        if (!Auth::requireFeature('shipping')) {
            exit;
        }
    }
}
