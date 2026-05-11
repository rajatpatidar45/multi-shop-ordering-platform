<?php

namespace App\Services;

use App\Interfaces\SubCategoryRepositoryInterface;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SubCategoryService
{
    public function __construct(
        private readonly SubCategoryRepositoryInterface $subCategoryRepository
    ) {
    }

    public function create(array $data, User $actor): SubCategory
    {
        return DB::transaction(function () use ($data, $actor) {
            $attributes = $this->resolveAttributes($data, $actor);
            $attributes['sort_order'] = $this->subCategoryRepository->nextSortOrder(
                (int) $attributes['shop_id'],
                (int) $attributes['category_id']
            );

            return $this->subCategoryRepository->create($attributes);
        });
    }

    public function update(SubCategory $subCategory, array $data, User $actor): SubCategory
    {
        return DB::transaction(function () use ($subCategory, $data, $actor) {
            $attributes = $this->resolveAttributes($data, $actor, $subCategory);

            return $this->subCategoryRepository->update($subCategory, $attributes);
        });
    }

    public function delete(SubCategory $subCategory): void
    {
        DB::transaction(function () use ($subCategory) {
            if ($subCategory->products()->exists()) {
                throw new RuntimeException('Subcategory cannot be deleted while products are linked to it. Remove those products first.');
            }

            $this->subCategoryRepository->delete($subCategory);
        });
    }

    public function toggleStatus(SubCategory $subCategory, User $actor): SubCategory
    {
        return DB::transaction(function () use ($subCategory, $actor) {
            if ($actor->role === Constants::USER_TYPE_SHOP_ADMIN && (int) $actor->shop_id !== (int) $subCategory->shop_id) {
                throw new RuntimeException('You are not allowed to update this subcategory status.');
            }

            return $this->subCategoryRepository->update($subCategory, [
                'is_active' => ! $subCategory->is_active,
            ]);
        });
    }

    public function reorder(array $subCategoryIds, User $actor, ?int $shopId = null, ?int $categoryId = null): void
    {
        DB::transaction(function () use ($subCategoryIds, $actor, $shopId, $categoryId) {
            $resolvedShopId = $actor->role === Constants::USER_TYPE_SHOP_ADMIN
                ? (int) $actor->shop_id
                : (int) $shopId;

            if (! $resolvedShopId && $categoryId) {
                $resolvedShopId = (int) Category::query()
                    ->whereKey($categoryId)
                    ->value('shop_id');
            }

            if (! $resolvedShopId) {
                throw new RuntimeException('Shop is required for subcategory reorder.');
            }

            if ($categoryId) {
                $categoryShopId = (int) Category::query()
                    ->whereKey($categoryId)
                    ->value('shop_id');

                if ($categoryShopId !== $resolvedShopId) {
                    throw new RuntimeException('Selected category does not belong to the selected shop.');
                }
            }

            $this->subCategoryRepository->reorderForShop($resolvedShopId, $subCategoryIds, $categoryId);
        });
    }

    private function resolveAttributes(array $data, User $actor, ?SubCategory $subCategory = null): array
    {
        $category = Category::query()->findOrFail($data['category_id'] ?? $subCategory?->category_id);

        if ($actor->role === Constants::USER_TYPE_SHOP_ADMIN) {
            if (! $actor->shop_id || (int) $actor->shop_id !== (int) $category->shop_id) {
                throw new RuntimeException('Selected subcategory does not belong to your shop.');
            }

            $data['shop_id'] = (int) $actor->shop_id;
        } else {
            $data['shop_id'] = (int) ($data['shop_id'] ?? $subCategory?->shop_id ?? $category->shop_id);
        }

        if ((int) $category->shop_id !== (int) $data['shop_id']) {
            throw new RuntimeException('Selected subcategory does not belong to the selected shop.');
        }

        return $data;
    }
}
