<?php
namespace App\Repositories;

use App\Interfaces\SubCategoryRepositoryInterface;
use App\Models\SubCategory;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Database\Eloquent\Collection;

class SubCategoryRepository implements SubCategoryRepositoryInterface {

    public function getSubCategoriesByCategoryId($categoryId){
        return  SubCategory::with([
                'products' => fn ($query) => $query->where('is_active', 1)->orderBy('sort_order'),
                'products.optionGroups.values',
            ])
            ->where([
                'category_id' => $categoryId,
                'is_active' => 1,
            ])
            ->whereHas('products', fn ($query) => $query->where('is_active', 1))
            ->orderBy('sort_order')
            ->get();
    }

    public function forAdminList(User $user, ?int $shopId = null, ?int $categoryId = null, ?string $search = null): Collection
    {
        $query = SubCategory::query()
            ->with(['shop', 'category'])
            ->orderBy('shop_id')
            ->orderBy('sort_order');

        if ($user->role === Constants::USER_TYPE_SHOP_ADMIN) {
            $query->where('shop_id', $user->shop_id);
        } elseif ($shopId) {
            $query->where('shop_id', $shopId);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', '%' . $search . '%'));
            });
        }

        return $query->get();
    }

    public function create(array $attributes): SubCategory
    {
        return SubCategory::query()->create($attributes);
    }

    public function update(SubCategory $subCategory, array $attributes): SubCategory
    {
        $subCategory->fill($attributes);
        $subCategory->save();

        return $subCategory->refresh();
    }

    public function delete(SubCategory $subCategory): void
    {
        $subCategory->delete();
    }

    public function nextSortOrder(int $shopId, int $categoryId): int
    {
        return (int) SubCategory::query()
            ->where('shop_id', $shopId)
            ->where('category_id', $categoryId)
            ->max('sort_order') + 1;
    }

    public function reorderForShop(int $shopId, array $subCategoryIds, ?int $categoryId = null): void
    {
        foreach (array_values($subCategoryIds) as $index => $subCategoryId) {
            $query = SubCategory::query()
                ->where('shop_id', $shopId)
                ->where('id', $subCategoryId);

            if ($categoryId) {
                $query->where('category_id', $categoryId);
            }

            $query->update(['sort_order' => $index + 1]);
        }
    }
}
