<?php
namespace App\Interfaces;

use App\Models\SubCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface SubCategoryRepositoryInterface{
    public function getSubCategoriesByCategoryId($categoryId);
    public function forAdminList(User $user, ?int $shopId = null, ?int $categoryId = null, ?string $search = null): Collection;
    public function create(array $attributes): SubCategory;
    public function update(SubCategory $subCategory, array $attributes): SubCategory;
    public function delete(SubCategory $subCategory): void;
    public function nextSortOrder(int $shopId, int $categoryId): int;
    public function reorderForShop(int $shopId, array $subCategoryIds, ?int $categoryId = null): void;
}
