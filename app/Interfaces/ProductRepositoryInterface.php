<?php

namespace App\Interfaces;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface ProductRepositoryInterface
{
    public function forAdminList(
        User $user,
        ?int $shopId = null,
        ?int $categoryId = null,
        ?int $subCategoryId = null,
        ?string $search = null,
        ?string $status = null,
        ?string $dashboardFilter = null
    ): Collection;

    public function reorderForShop(int $shopId, array $productIds, ?int $subCategoryId = null): void;

    public function nextSortOrder(int $shopId): int;

    public function create(array $attributes): Product;

    public function update(Product $product, array $attributes): Product;

    public function delete(Product $product): void;
}
