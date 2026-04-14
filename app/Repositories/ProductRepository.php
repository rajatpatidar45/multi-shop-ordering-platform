<?php

namespace App\Repositories;

use App\Interfaces\ProductRepositoryInterface;
use App\Models\Product;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Database\Eloquent\Collection;

class ProductRepository implements ProductRepositoryInterface
{
    public function forAdminList(
        User $user,
        ?int $shopId = null,
        ?int $categoryId = null,
        ?int $subCategoryId = null,
        ?string $search = null,
        ?string $status = null,
        ?string $dashboardFilter = null
    ): Collection
    {
        $query = Product::query()
            ->with(['shop', 'subCategory.category'])
            ->orderBy('shop_id')
            ->orderBy('sort_order');

        if ($user->role === Constants::USER_TYPE_SHOP_ADMIN) {
            $query->where('shop_id', $user->shop_id);
        } elseif ($shopId) {
            $query->where('shop_id', $shopId);
        }

        if ($categoryId) {
            $query->whereHas('subCategory', fn ($subCategoryQuery) => $subCategoryQuery->where('category_id', $categoryId));
        }

        if ($subCategoryId) {
            $query->where('subcategory_id', $subCategoryId);
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhereHas('subCategory', fn ($subCategoryQuery) => $subCategoryQuery->where('name', 'like', '%' . $search . '%'))
                    ->orWhereHas('subCategory.category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', '%' . $search . '%'));
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($dashboardFilter === 'without_image') {
            $query->where(function ($builder) {
                $builder->whereNull('image')->orWhere('image', '');
            });
        } elseif ($dashboardFilter === 'without_options') {
            $query->doesntHave('optionGroups');
        } elseif ($dashboardFilter === 'with_options') {
            $query->has('optionGroups');
        }

        return $query->get();
    }

    public function reorderForShop(int $shopId, array $productIds, ?int $subCategoryId = null): void
    {
        foreach (array_values($productIds) as $index => $productId) {
            $query = Product::query()
                ->where('shop_id', $shopId)
                ->where('id', $productId);

            if ($subCategoryId) {
                $query->where('subcategory_id', $subCategoryId);
            }

            $query->update(['sort_order' => $index + 1]);
        }
    }

    public function nextSortOrder(int $shopId): int
    {
        return (int) Product::query()
            ->where('shop_id', $shopId)
            ->max('sort_order') + 1;
    }

    public function create(array $attributes): Product
    {
        return Product::query()->create($attributes);
    }

    public function update(Product $product, array $attributes): Product
    {
        $product->fill($attributes);
        $product->save();

        return $product->refresh();
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }
}
