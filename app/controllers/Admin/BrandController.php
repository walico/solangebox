<?php

declare(strict_types=1);

final class AdminBrandController
{
    public function index(): void
    {
        Auth::requirePermission('products.manage');
        layout('admin', 'admin/brands/index', [
            'title' => 'Brands',
            'brands' => BrandService::all(),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('products.manage');
        Csrf::verify();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            flash('error', 'Brand name is required.');
            redirect('admin/brands');
        }
        BrandService::create([
            'name' => $name,
            'slug' => BrandService::uniqueSlug((string) ($_POST['slug'] ?: $name)),
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        ]);
        flash('success', 'Brand added.');
        redirect('admin/brands');
    }

    public function update(string $id): void
    {
        Auth::requirePermission('products.manage');
        Csrf::verify();
        $brand = BrandService::find((int) $id);
        if (!$brand) {
            redirect('admin/brands');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        BrandService::update((int) $id, [
            'name' => $name,
            'slug' => BrandService::uniqueSlug((string) ($_POST['slug'] ?: $name), (int) $id),
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        ]);
        flash('success', 'Brand saved.');
        redirect('admin/brands');
    }

    public function destroy(string $id): void
    {
        Auth::requirePermission('products.manage');
        Csrf::verify();
        BrandService::delete((int) $id);
        flash('success', 'Brand deleted.');
        redirect('admin/brands');
    }
}
