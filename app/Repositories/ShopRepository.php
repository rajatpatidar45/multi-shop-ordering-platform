<?php
namespace App\Repositories;

use App\Interfaces\ShopRepositoryInterface;
use App\Models\Shop;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Database\Eloquent\Collection;

class ShopRepository implements ShopRepositoryInterface {
    public function forAdminList(User $user): Collection
    {
        return Shop::query()
            ->with('shopAdmin')
            ->latest()
            ->get();
    }

    public function create(array $attributes): Shop
    {
        return Shop::query()->create($attributes);
    }

    public function update(Shop $shop, array $attributes): Shop
    {
        $shop->fill($attributes);
        $shop->save();

        return $shop->refresh();
    }

    public function delete(Shop $shop): void
    {
        $shop->delete();
    }
}
