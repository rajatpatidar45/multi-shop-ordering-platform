<?php

namespace App\Services;

use App\Interfaces\ProductRepositoryInterface;
use App\Models\SubCategory;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    public function reorder(array $productIds, User $actor, ?int $shopId = null, ?int $subCategoryId = null): void
    {
        DB::transaction(function () use ($productIds, $actor, $shopId, $subCategoryId) {
            $resolvedShopId = $actor->role === Constants::USER_TYPE_SHOP_ADMIN
                ? (int) $actor->shop_id
                : (int) $shopId;

            if (! $resolvedShopId && $subCategoryId) {
                $resolvedShopId = (int) SubCategory::query()
                    ->whereKey($subCategoryId)
                    ->value('shop_id');
            }

            if (! $resolvedShopId) {
                throw new RuntimeException('Shop is required for product reorder.');
            }

            if ($subCategoryId) {
                $subCategoryShopId = (int) SubCategory::query()
                    ->whereKey($subCategoryId)
                    ->value('shop_id');

                if ($subCategoryShopId !== $resolvedShopId) {
                    throw new RuntimeException('Selected subcategory does not belong to the selected shop.');
                }
            }

            $this->productRepository->reorderForShop($resolvedShopId, $productIds, $subCategoryId);
        });
    }
}
