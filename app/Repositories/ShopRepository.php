<?php
namespace App\Repositories;

use App\Interfaces\ShopRepositoryInterface;
use App\Models\Shop;
use App\Models\User;
use App\Utils\Constants;
use Illuminate\Database\Eloquent\Collection;

class ShopRepository implements ShopRepositoryInterface {
    public function active(): Collection
    {
        return Shop::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function forAdminList(User $user): Collection
    {
        return Shop::query()
            ->with('shopAdmin')
            ->withCount([
                'categories',
                'products',
                'orders',
                'products as active_products_count' => fn ($query) => $query->where('is_active', true),
                'orders as pending_orders_count' => fn ($query) => $query->where('status', 'pending'),
            ])
            ->withSum('orders as orders_total_amount', 'total_price')
            ->latest()
            ->get();
    }

    public function findForDashboard(int $shopId): ?Shop
    {
        return Shop::query()
            ->with('shopAdmin')
            ->withCount([
                'categories',
                'products',
                'orders',
                'products as active_products_count' => fn ($query) => $query->where('is_active', true),
                'orders as pending_orders_count' => fn ($query) => $query->where('status', 'pending'),
            ])
            ->withSum('orders as orders_total_amount', 'total_price')
            ->find($shopId);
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
