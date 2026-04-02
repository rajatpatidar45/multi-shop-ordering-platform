<?php
namespace App\Interfaces;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface ShopRepositoryInterface{
    public function active(): Collection;
    public function forAdminList(User $user): Collection;
    public function findForDashboard(int $shopId): ?Shop;
    public function create(array $attributes): Shop;
    public function update(Shop $shop, array $attributes): Shop;
    public function delete(Shop $shop): void;

}
