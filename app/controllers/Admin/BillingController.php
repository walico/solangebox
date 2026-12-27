<?php

declare(strict_types=1);

final class AdminBillingController
{
    public function index(): void
    {
        Auth::requireLogin();
        $billing = BillingService::snapshot(Shop::id());
        $plans = Plan::all(true);
        $usage = [];
        foreach ($plans as $plan) {
            $usage[(int) $plan['id']] = BillingService::usageAgainstPlan(Shop::id(), $plan);
        }
        layout('admin', 'admin/billing', [
            'title' => 'Billing',
            'hide_page_title' => true,
            'billing' => $billing,
            'plans' => $plans,
            'usage' => $usage,
            'upgrade_id' => (int) ($_GET['upgrade'] ?? 0),
        ]);
    }

    public function changePlan(): void
    {
        $this->requireOwner();
        Csrf::verify();
        try {
            $planId = (int) ($_POST['plan_id'] ?? 0);
            $plan = Plan::find($planId);
            $current = Plan::find((int) (Shop::current()['plan_id'] ?? 0));
            if (!$plan) {
                throw new InvalidArgumentException('Choose a valid package.');
            }
            $newPrice = (int) $plan['price_monthly'];
            $oldPrice = (int) ($current['price_monthly'] ?? 0);
            if ($newPrice > $oldPrice) {
                $invoice = BillingService::requestUpgrade(Shop::id(), $planId);
                flash('success', 'Pay invoice ' . $invoice['number'] . ' to unlock the new package.');
                redirect('admin/billing/pay/' . $invoice['payment_token']);
            }
            if ($newPrice < $oldPrice) {
                BillingService::scheduleDowngrade(Shop::id(), $planId);
                flash('success', 'Downgrade scheduled for the next billing period.');
                redirect('admin/billing');
            }
            flash('success', 'That package is already active.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/billing');
    }

    public function cancelDowngrade(): void
    {
        $this->requireOwner();
        Csrf::verify();
        BillingService::cancelScheduledPlan(Shop::id());
        flash('success', 'Scheduled package change cancelled.');
        redirect('admin/billing');
    }

    public function pay(string $id): void
    {
        $this->requireOwner();
        Csrf::verify();
        $invoice = BillingService::findInvoice((int) $id);
        if (!$invoice || (int) $invoice['shop_id'] !== Shop::id()) {
            flash('error', 'Invoice not found.');
            redirect('admin/billing');
        }
        if ($invoice['status'] === 'paid') {
            flash('success', 'That invoice is already paid.');
            redirect('admin/billing');
        }
        redirect('admin/billing/pay/' . $invoice['payment_token']);
    }

    public function sandbox(string $token): void
    {
        $this->requireOwner();
        $invoice = BillingService::findInvoiceByToken($token);
        if (!$invoice || (int) $invoice['shop_id'] !== Shop::id()) {
            http_response_code(404);
            layout('admin', 'admin/404', ['title' => 'Invoice not found']);
            return;
        }
        layout('admin', 'admin/billing-pay', [
            'title' => 'Pay invoice',
            'invoice' => $invoice,
        ]);
    }

    public function sandboxReturn(string $token): void
    {
        $this->requireOwner();
        Csrf::verify();
        $invoice = BillingService::findInvoiceByToken($token);
        if (!$invoice || (int) $invoice['shop_id'] !== Shop::id()) {
            flash('error', 'Invoice not found.');
            redirect('admin/billing');
        }
        $result = (string) ($_POST['result'] ?? '');
        $ref = 'sbx_' . unique_token(8);
        if ($result === 'success') {
            BillingService::markPaid((int) $invoice['id'], 'sandbox', $ref);
            $fresh = BillingService::shopRow(Shop::id());
            if ($fresh) {
                $GLOBALS['shop'] = array_merge(Shop::current(), $fresh);
            }
            if (((string) ($invoice['type'] ?? '')) === 'upgrade') {
                flash('success', 'Payment received. The new package is active.');
            } else {
                flash('success', 'Payment received. Your package is active.');
            }
        } else {
            BillingService::markFailed((int) $invoice['id'], 'sandbox', $ref);
            flash('error', 'Payment was not completed. You can try again.');
        }
        redirect('admin/billing');
    }

    private function requireOwner(): void
    {
        Auth::requireLogin();
        $user = Auth::user();
        if (!$user || ($user['role'] ?? '') !== 'owner') {
            flash('error', 'Only the shop owner can manage billing.');
            redirect('admin');
        }
    }
}
