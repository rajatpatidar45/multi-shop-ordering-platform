<?php
namespace App\Repositories;

use App\Interfaces\CategoryRepositoryInterface;
use App\Models\Category;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Database\Eloquent\Collection;

class CategoryRepository implements CategoryRepositoryInterface {
    public function forAdminList(User $user, ?int $shopId = null): Collection
    {
        $query = Category::query()
            ->with('shop')
            ->orderBy('shop_id')
            ->orderBy('sort_order');

        if ($user->role === Constants::USER_TYPE_SHOP_ADMIN) {
            $query->where('shop_id', $user->shop_id);
        } elseif ($shopId) {
            $query->where('shop_id', $shopId);
        }

        return $query->get();
    }

    public function create(array $attributes): Category
    {
        return Category::query()->create($attributes);
    }

    public function update(Category $category, array $attributes): Category
    {
        $category->fill($attributes);
        $category->save();

        return $category->refresh();
    }

    public function delete(Category $category): void
    {
        $category->delete();
    }

    public function nextSortOrder(int $shopId): int
    {
        return (int) Category::query()
            ->where('shop_id', $shopId)
            ->max('sort_order') + 1;
    }

    public function reorderForShop(int $shopId, array $categoryIds): void
    {
        foreach (array_values($categoryIds) as $index => $categoryId) {
            Category::query()
                ->where('shop_id', $shopId)
                ->where('id', $categoryId)
                ->update(['sort_order' => $index + 1]);
        }
    }
}
