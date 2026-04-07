<?php

namespace App\Repositories;

use App\Interfaces\ShopLegalPageRepositoryInterface;
use App\Models\ShopLegalPage;
use Illuminate\Database\Eloquent\Collection;

class ShopLegalPageRepository implements ShopLegalPageRepositoryInterface
{
    public function forShop(int $shopId): Collection
    {
        return ShopLegalPage::query()
            ->with('sections')
            ->where('shop_id', $shopId)
            ->orderBy('type')
            ->get();
    }

    public function findByShopAndType(int $shopId, string $type): ?ShopLegalPage
    {
        return ShopLegalPage::query()
            ->with('sections')
            ->where('shop_id', $shopId)
            ->where('type', $type)
            ->first();
    }

    public function findActiveByShopAndType(int $shopId, string $type): ?ShopLegalPage
    {
        return ShopLegalPage::query()
            ->with('sections')
            ->where('shop_id', $shopId)
            ->where('type', $type)
            ->where('is_active', 1)
            ->first();
    }

    public function create(array $attributes): ShopLegalPage
    {
        return ShopLegalPage::query()->create($attributes);
    }

    public function update(ShopLegalPage $legalPage, array $attributes): ShopLegalPage
    {
        $legalPage->fill($attributes);
        $legalPage->save();

        return $legalPage->refresh()->load('sections');
    }
}
