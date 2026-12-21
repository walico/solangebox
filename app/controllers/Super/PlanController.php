<?php

declare(strict_types=1);

final class SuperPlanController
{
    public function index(): void
    {
        SuperAuth::requireLogin();
        layout('superadmin', 'superadmin/plans/index', [
            'title' => 'Packages & Plans',
            'plans' => Plan::all(),
        ]);
    }

    public function create(): void
    {
        SuperAuth::requireLogin();
        layout('superadmin', 'superadmin/plans/form', [
            'title' => 'Add package',
            'plan' => null,
        ]);
    }

    public function store(): void
    {
        SuperAuth::requireLogin();
        Csrf::verify();
        try {
            Plan::create($this->payload());
            flash('success', 'Package added.');
            redirect('superadmin/plans');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('superadmin/plans/new');
        }
    }

    public function edit(string $id): void
    {
        SuperAuth::requireLogin();
        $plan = Plan::find((int) $id);
        if (!$plan) {
            redirect('superadmin/plans');
        }
        layout('superadmin', 'superadmin/plans/form', [
            'title' => 'Edit package',
            'plan' => $plan,
        ]);
    }

    public function update(string $id): void
    {
        SuperAuth::requireLogin();
        Csrf::verify();
        if (!Plan::find((int) $id)) {
            redirect('superadmin/plans');
        }
        Plan::update((int) $id, $this->payload((int) $id));
        flash('success', 'Package saved. Seat limits apply immediately.');
        redirect('superadmin/plans');
    }

    private function payload(?int $id = null): array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Package name is required.');
        }
        $slug = Plan::uniqueSlug((string) (($_POST['slug'] ?? '') ?: $name), $id);
        $maxUsers = (int) ($_POST['max_users'] ?? 1);
        $maxProducts = (int) ($_POST['max_products'] ?? -1);
        return [
            'slug' => $slug,
            'name' => $name,
            'price_monthly' => (int) ($_POST['price_monthly'] ?? 0),
            'max_users' => $maxUsers,
            'max_products' => $maxProducts,
            'is_active' => !empty($_POST['is_active']),
        ];
    }
}
