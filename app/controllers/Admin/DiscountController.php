<?php

declare(strict_types=1);

final class AdminDiscountController
{
    public function index(): void
    {
        Auth::requirePermission('discounts.manage');
        if (!Auth::requireFeature('discounts')) {
            return;
        }
        if (current_path() !== '/admin/pos') {
            $filter = (string) ($_GET['tab'] ?? 'all');
            redirect('admin/pos?tab=discounts' . ($filter !== 'all' ? '&filter=' . urlencode($filter) : ''));
        }
        $tab = (string) ($_GET['filter'] ?? 'all');
        if (!in_array($tab, ['all', 'active', 'scheduled', 'flash', 'expired'], true)) {
            $tab = 'all';
        }
        $all = DiscountService::all();
        $counts = ['all' => count($all), 'active' => 0, 'scheduled' => 0, 'flash' => 0, 'expired' => 0];
        foreach ($all as $row) {
            $counts[DiscountService::state($row)]++;
        }
        $discounts = DiscountService::all($tab === 'all' ? null : $tab);
        foreach ($discounts as &$discount) {
            $discount['usage_count'] = DiscountService::usageCount($discount);
        }
        unset($discount);
        layout('admin', 'admin/discounts/index', [
            'title' => 'Register',
            'hide_page_title' => true,
            'tab' => $tab,
            'counts' => $counts,
            'discounts' => $discounts,
            'categories' => db()->query('SELECT id, name FROM categories')->fetchAll(PDO::FETCH_KEY_PAIR),
            'products' => db()->query('SELECT id, name FROM products')->fetchAll(PDO::FETCH_KEY_PAIR),
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('discounts.manage');
        if (!Auth::requireFeature('discounts')) {
            return;
        }
        layout('admin', 'admin/discounts/form', [
            'title' => 'Add discount',
            'hide_page_title' => true,
            'discount' => null,
            'categories' => ProductService::categories(),
            'products' => ProductService::catalog(['sort' => 'name']),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('discounts.manage');
        if (!Auth::requireFeature('discounts')) {
            return;
        }
        Csrf::verify();
        try {
            DiscountService::save(null, $this->payload());
            flash('success', 'Discount added.');
            redirect('admin/pos?tab=discounts');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('admin/discounts/new');
        }
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('discounts.manage');
        if (!Auth::requireFeature('discounts')) {
            return;
        }
        $discount = DiscountService::find((int) $id);
        if (!$discount) {
            redirect('admin/pos?tab=discounts');
        }
        layout('admin', 'admin/discounts/form', [
            'title' => 'Edit discount',
            'hide_page_title' => true,
            'discount' => $discount,
            'categories' => ProductService::categories(),
            'products' => ProductService::catalog(['sort' => 'name']),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('discounts.manage');
        if (!Auth::requireFeature('discounts')) {
            return;
        }
        Csrf::verify();
        if (!DiscountService::find((int) $id)) {
            redirect('admin/pos?tab=discounts');
        }
        try {
            DiscountService::save((int) $id, $this->payload());
            flash('success', 'Discount saved.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('admin/discounts/' . (int) $id);
        }
        redirect('admin/pos?tab=discounts');
    }

    public function destroy(string $id): void
    {
        Auth::requirePermission('discounts.manage');
        if (!Auth::requireFeature('discounts')) {
            return;
        }
        Csrf::verify();
        DiscountService::delete((int) $id);
        flash('success', 'Discount deleted.');
        redirect('admin/pos?tab=discounts');
    }

    private function payload(): array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Discount name is required.');
        }
        return [
            'name' => $name,
            'type' => (string) ($_POST['type'] ?? 'percent'),
            'value' => (int) ($_POST['value'] ?? 0),
            'scope' => (string) ($_POST['scope'] ?? 'all'),
            'scope_id' => (int) ($_POST['scope_id'] ?? 0),
            'starts_at' => $this->dt((string) ($_POST['starts_at'] ?? '')),
            'ends_at' => $this->dt((string) ($_POST['ends_at'] ?? '')),
            'is_flash' => !empty($_POST['is_flash']),
            'active' => !empty($_POST['active']),
        ];
    }

    private function dt(string $value): ?string
    {
        $value = trim(str_replace('T', ' ', $value));
        return $value !== '' ? $value : null;
    }
}
