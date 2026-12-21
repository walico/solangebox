<?php

declare(strict_types=1);

final class AdminCategoryController
{
    public function index(): void
    {
        Auth::requirePermission('products.manage');
        layout('admin', 'admin/categories/index', [
            'title' => 'Categories',
            'categories' => ProductService::categories(),
            'parents' => ProductService::categoryRoots(),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('products.manage');
        Csrf::verify();
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            flash('error', 'Category name is required.');
            redirect('admin/categories');
        }
        ProductService::createCategory([
            'name' => $name,
            'slug' => ProductService::uniqueCategorySlug((string) ($_POST['slug'] ?: $name)),
            'parent_id' => ($_POST['parent_id'] ?? '') !== '' ? (int) $_POST['parent_id'] : null,
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        ]);
        flash('success', 'Category added.');
        redirect('admin/categories');
    }

    public function update(string $id): void
    {
        Auth::requirePermission('products.manage');
        Csrf::verify();
        $category = ProductService::category((int) $id);
        if (!$category) {
            redirect('admin/categories');
        }
        $name = trim((string) ($_POST['name'] ?? ''));
        $parentId = $_POST['parent_id'] !== '' ? (int) $_POST['parent_id'] : null;
        if ($parentId === (int) $id) {
            $parentId = null;
        }
        ProductService::updateCategory((int) $id, [
            'name' => $name,
            'slug' => ProductService::uniqueCategorySlug((string) ($_POST['slug'] ?: $name), (int) $id),
            'parent_id' => $parentId,
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        ]);
        flash('success', 'Category saved.');
        redirect('admin/categories');
    }

    public function destroy(string $id): void
    {
        Auth::requirePermission('products.manage');
        Csrf::verify();
        try {
            ProductService::deleteCategory((int) $id);
            flash('success', 'Category deleted.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/categories');
    }
}
