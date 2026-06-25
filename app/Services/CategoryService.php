<?php

namespace App\Services;

use App\Interfaces\CategoryRepositoryInterface;
use App\Models\Category;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository
    ) {
    }

    public function create(array $data, User $actor): Category
    {
        return DB::transaction(function () use ($data, $actor) {
            $attributes = $this->resolveAttributes($data, $actor);
            $attributes['sort_order'] = $this->categoryRepository->nextSortOrder($attributes['shop_id']);

            return $this->categoryRepository->create($attributes);
        });
    }

    public function update(Category $category, array $data, User $actor): Category
    {
        return DB::transaction(function () use ($category, $data, $actor) {
            $attributes = $this->resolveAttributes($data, $actor, $category);

            return $this->categoryRepository->update($category, $attributes);
        });
    }

    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category) {
            $hasLinkedProducts = $category->subcategories()
                ->whereHas('products')
                ->exists();

            if ($hasLinkedProducts) {
                throw new RuntimeException('Category cannot be deleted while products are linked to its subcategories. Remove those products first.');
            }

            if ($category->icon && Storage::disk('public')->exists($category->icon)) {
                Storage::disk('public')->delete($category->icon);
            }

            $this->categoryRepository->delete($category);
        });
    }

    public function toggleStatus(Category $category, User $actor): Category
    {
        return DB::transaction(function () use ($category, $actor) {
            if ($actor->role === Constants::USER_TYPE_SHOP_ADMIN && (int) $actor->shop_id !== (int) $category->shop_id) {
                throw new RuntimeException('You are not allowed to update this category status.');
            }

            return $this->categoryRepository->update($category, [
                'is_active' => ! $category->is_active,
            ]);
        });
    }

    public function reorder(array $categoryIds, User $actor, ?int $shopId = null): void
    {
        DB::transaction(function () use ($categoryIds, $actor, $shopId) {
            $resolvedShopId = $actor->role === Constants::USER_TYPE_SHOP_ADMIN
                ? (int) $actor->shop_id
                : (int) $shopId;

            if (! $resolvedShopId) {
                throw new RuntimeException('Shop is required for category reorder.');
            }

            $this->categoryRepository->reorderForShop($resolvedShopId, $categoryIds);
        });
    }

    private function resolveAttributes(array $data, User $actor, ?Category $category = null): array
    {
        if ($actor->role === Constants::USER_TYPE_SHOP_ADMIN) {
            if (! $actor->shop_id) {
                throw new RuntimeException('Shop admin is not assigned to a shop.');
            }

            $data['shop_id'] = $actor->shop_id;
        } elseif ($category) {
            $data['shop_id'] = $data['shop_id'] ?? $category->shop_id;
        }

        if (isset($data['icon']) && $data['icon'] instanceof UploadedFile) {
            if ($category?->icon && Storage::disk('public')->exists($category->icon)) {
                Storage::disk('public')->delete($category->icon);
            }

            $data['icon'] = $data['icon']->store('categories', 'public');
        } else {
            unset($data['icon']);
        }

        return $data;
    }
}
