<?php

declare(strict_types=1);

final class SuperPlanController
{
    public function index(): void
    {
        SuperAuth::requireArea('plans');
        layout('superadmin', 'superadmin/plans/index', [
            'title' => 'Packages & Plans',
            'plans' => Plan::all(),
            'features' => Feature::catalog(),
        ]);
    }

    public function saveMatrix(): void
    {
        SuperAuth::requireArea('plans');
        Csrf::verify();
        $posted = $_POST['modules'] ?? [];
        if (!is_array($posted)) {
            $posted = [];
        }
        foreach (Plan::all() as $plan) {
            $id = (int) $plan['id'];
            $modules = Feature::normalize($posted[$id] ?? $posted[(string) $id] ?? []);
            Plan::saveModules($id, $modules);
        }
        AuditLog::record('plan.matrix', 'plan', null, 'Feature matrix saved');
        flash('success', 'Feature matrix saved. Shops pick up the change on the next page load.');
        redirect('superadmin/plans');
    }

    public function create(): void
    {
        SuperAuth::requireArea('plans');
        layout('superadmin', 'superadmin/plans/form', [
            'title' => 'Add package',
            'plan' => null,
            'features' => Feature::catalog(),
        ]);
    }

    public function store(): void
    {
        SuperAuth::requireArea('plans');
        Csrf::verify();
        try {
            $id = Plan::create($this->payload());
            AuditLog::record('plan.created', 'plan', $id, null);
            flash('success', 'Package added.');
            redirect('superadmin/plans');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
            redirect('superadmin/plans/new');
        }
    }

    public function edit(string $id): void
    {
        SuperAuth::requireArea('plans');
        $plan = Plan::find((int) $id);
        if (!$plan) {
            redirect('superadmin/plans');
        }
        layout('superadmin', 'superadmin/plans/form', [
            'title' => 'Edit package',
            'plan' => $plan,
            'features' => Feature::catalog(),
        ]);
    }

    public function update(string $id): void
    {
        SuperAuth::requireArea('plans');
        Csrf::verify();
        if (!Plan::find((int) $id)) {
            redirect('superadmin/plans');
        }
        Plan::update((int) $id, $this->payload((int) $id));
        AuditLog::record('plan.updated', 'plan', (int) $id, null);
        flash('success', 'Package saved. Seat limits apply immediately.');
        redirect('superadmin/plans');
    }

    public function archive(string $id): void
    {
        SuperAuth::requireArea('plans');
        Csrf::verify();
        if (!Plan::find((int) $id)) {
            redirect('superadmin/plans');
        }
        Plan::archive((int) $id);
        AuditLog::record('plan.archived', 'plan', (int) $id, null);
        flash('success', 'Package archived. Existing shops keep their current limits.');
        redirect('superadmin/plans');
    }

    public function destroy(string $id): void
    {
        SuperAuth::requireArea('plans');
        Csrf::verify();
        try {
            Plan::delete((int) $id);
            AuditLog::record('plan.deleted', 'plan', (int) $id, null);
            flash('success', 'Package deleted.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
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
        $features = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) ($_POST['features'] ?? '')) ?: [] as $line) {
            $line = trim($line);
            if ($line !== '') {
                $features[] = $line;
            }
        }
        $modules = Feature::normalize($_POST['modules'] ?? []);
        return [
            'slug' => $slug,
            'name' => $name,
            'price_monthly' => (int) ($_POST['price_monthly'] ?? 0),
            'max_users' => $maxUsers,
            'max_products' => $maxProducts,
            'features_json' => Plan::encodeFeatures($modules, $features),
            'is_active' => !empty($_POST['is_active']),
        ];
    }
}
