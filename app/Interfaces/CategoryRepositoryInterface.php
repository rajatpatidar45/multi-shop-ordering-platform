<?php
namespace App\Interfaces;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface CategoryRepositoryInterface{
    public function forAdminList(User $user, ?int $shopId = null): Collection;
    public function create(array $attributes): Category;
    public function update(Category $category, array $attributes): Category;
    public function delete(Category $category): void;
    public function nextSortOrder(int $shopId): int;
    public function reorderForShop(int $shopId, array $categoryIds): void;

}
