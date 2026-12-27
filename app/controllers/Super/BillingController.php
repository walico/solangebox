<?php

declare(strict_types=1);

final class SuperBillingController
{
    public function index(): void
    {
        SuperAuth::requireArea('billing');
        BillingService::refreshAll();
        $filters = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'status' => (string) ($_GET['status'] ?? ''),
        ];
        layout('superadmin', 'superadmin/billing/index', [
            'title' => 'Billing',
            'invoices' => BillingService::allInvoices($filters),
            'filters' => $filters,
            'open_count' => BillingService::openInvoiceCount(),
            'past_due' => BillingService::pastDueCount(),
            'collected' => BillingService::collectedThisMonth(),
            'mrr' => BillingService::payingMrr(),
        ]);
    }

    public function show(string $id): void
    {
        SuperAuth::requireArea('billing');
        $invoice = BillingService::findInvoice((int) $id);
        if (!$invoice) {
            http_response_code(404);
            layout('superadmin', 'superadmin/404', ['title' => 'Not found']);
            return;
        }
        layout('superadmin', 'superadmin/billing/show', [
            'title' => $invoice['number'],
            'invoice' => $invoice,
        ]);
    }

    public function markPaid(string $id): void
    {
        SuperAuth::requireArea('billing');
        Csrf::verify();
        $invoice = BillingService::findInvoice((int) $id);
        if (!$invoice) {
            redirect('superadmin/billing');
        }
        try {
            BillingService::markPaid((int) $invoice['id'], 'manual', 'manual_' . unique_token(6));
            AuditLog::record('invoice.paid', 'invoice', (int) $invoice['id'], $invoice['number']);
            flash('success', 'Invoice marked paid.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('superadmin/billing/' . $id);
    }

    public function issue(string $id): void
    {
        SuperAuth::requireArea('billing');
        Csrf::verify();
        try {
            $invoice = BillingService::ensureOpenInvoice((int) $id);
            AuditLog::record('invoice.issued', 'shop', (int) $id, $invoice['number']);
            flash('success', 'Invoice ' . $invoice['number'] . ' is ready.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('superadmin/shops/' . $id);
    }

    public function extendTrial(string $id): void
    {
        SuperAuth::requireArea('billing');
        Csrf::verify();
        try {
            $days = (int) ($_POST['days'] ?? 14);
            BillingService::extendTrial((int) $id, $days);
            AuditLog::record('trial.extended', 'shop', (int) $id, $days . ' days');
            flash('success', 'Trial extended.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('superadmin/shops/' . $id);
    }
}
