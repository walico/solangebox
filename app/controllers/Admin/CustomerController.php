<?php

declare(strict_types=1);

final class AdminCustomerController
{
    public function index(): void
    {
        Auth::requirePermission('customers.view');
        if (!Auth::requireFeature('customers')) {
            return;
        }
        $q = trim((string) ($_GET['q'] ?? ''));
        $tier = (string) ($_GET['tier'] ?? '');
        if (!in_array($tier, ['sprout', 'grove', 'canopy'], true)) {
            $tier = '';
        }
        $sort = (string) ($_GET['sort'] ?? 'recent') === 'spend' ? 'spend' : 'recent';
        layout('admin', 'admin/customers/index', [
            'title' => 'Customers',
            'hide_page_title' => true,
            'customers' => MemberService::board($q, $tier, $sort),
            'q' => $q,
            'tier' => $tier,
            'sort' => $sort,
            'customer_count' => Customer::count(),
            'tiers' => MemberService::tiers(),
            'tier_counts' => MemberService::tierCounts(),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('customers.view');
        if (!Auth::requireFeature('customers')) {
            return;
        }
        Csrf::verify();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            flash('error', 'Enter a customer name.');
            redirect('admin/customers');
        }
        $id = Customer::create([
            'name' => $name,
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
            'city' => trim((string) ($_POST['city'] ?? '')),
        ]);
        ShopActivity::log('staff', 'Added customer ' . $name, ['type' => 'customer', 'id' => $id]);
        flash('success', 'Customer added.');
        redirect('admin/customers/' . $id);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('customers.view');
        if (!Auth::requireFeature('customers')) {
            return;
        }
        $customer = Customer::find((int) $id);
        if (!$customer) {
            http_response_code(404);
            layout('admin', 'admin/404', ['title' => 'Not found']);
            return;
        }

        layout('admin', 'admin/customers/show', [
            'title' => $customer['name'],
            'hide_page_title' => true,
            'customer' => $customer,
            'orders' => Customer::orders((int) $customer['id']),
            'history' => MemberService::history((int) $customer['id']),
            'tiers' => MemberService::tiers(),
        ]);
    }
}
