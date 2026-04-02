<?php

namespace App\Repositories;

use App\Interfaces\ProductRepositoryInterface;
use App\Models\Product;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Database\Eloquent\Collection;

class ProductRepository implements ProductRepositoryInterface
{
    public function forAdminList(User $user, ?int $shopId = null): Collection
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

        return $query->get();
    }

    public function reorderForShop(int $shopId, array $productIds): void
    {
        foreach (array_values($productIds) as $index => $productId) {
            Product::query()
                ->where('shop_id', $shopId)
                ->where('id', $productId)
                ->update(['sort_order' => $index + 1]);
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
