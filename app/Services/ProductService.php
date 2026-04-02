<?php

namespace App\Services;

use App\Interfaces\ProductRepositoryInterface;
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

    public function reorder(array $productIds, User $actor, ?int $shopId = null): void
    {
        DB::transaction(function () use ($productIds, $actor, $shopId) {
            $resolvedShopId = $actor->role === Constants::USER_TYPE_SHOP_ADMIN
                ? (int) $actor->shop_id
                : (int) $shopId;

            if (! $resolvedShopId) {
                throw new RuntimeException('Shop is required for product reorder.');
            }

            $this->productRepository->reorderForShop($resolvedShopId, $productIds);
        });
    }
}
