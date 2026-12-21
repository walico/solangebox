<?php

declare(strict_types=1);

final class AdminDiscountController
{
    public function index(): void
    {
        Auth::requirePermission('discounts.manage');
        $tab = (string) ($_GET['tab'] ?? 'all');
        if (!in_array($tab, ['all', 'active', 'scheduled', 'flash', 'expired'], true)) {
            $tab = 'all';
        }
        layout('admin', 'admin/discounts/index', [
            'title' => 'Discounts',
            'tab' => $tab,
            'discounts' => DiscountService::all($tab === 'all' ? null : $tab),
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('discounts.manage');
        layout('admin', 'admin/discounts/form', [
            'title' => 'Add discount',
            'discount' => null,
            'categories' => ProductService::categories(),
            'products' => ProductService::catalog(['sort' => 'name']),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('discounts.manage');
        Csrf::verify();
        try {
            DiscountService::save(null, $this->payload());
            flash('success', 'Discount added.');
            redirect('admin/discounts');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('admin/discounts/new');
        }
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('discounts.manage');
        $discount = DiscountService::find((int) $id);
        if (!$discount) {
            redirect('admin/discounts');
        }
        layout('admin', 'admin/discounts/form', [
            'title' => 'Edit discount',
            'discount' => $discount,
            'categories' => ProductService::categories(),
            'products' => ProductService::catalog(['sort' => 'name']),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('discounts.manage');
        Csrf::verify();
        if (!DiscountService::find((int) $id)) {
            redirect('admin/discounts');
        }
        DiscountService::save((int) $id, $this->payload());
        flash('success', 'Discount saved.');
        redirect('admin/discounts');
    }

    public function destroy(string $id): void
    {
        Auth::requirePermission('discounts.manage');
        Csrf::verify();
        DiscountService::delete((int) $id);
        flash('success', 'Discount deleted.');
        redirect('admin/discounts');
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
