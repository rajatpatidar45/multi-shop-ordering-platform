<?php

namespace App\Interfaces;

use App\Models\ShopLegalPage;
use Illuminate\Database\Eloquent\Collection;

interface ShopLegalPageRepositoryInterface
{
    public function forShop(int $shopId): Collection;
    public function findByShopAndType(int $shopId, string $type): ?ShopLegalPage;
    public function findActiveByShopAndType(int $shopId, string $type): ?ShopLegalPage;
    public function create(array $attributes): ShopLegalPage;
    public function update(ShopLegalPage $legalPage, array $attributes): ShopLegalPage;
}
