<?php
namespace App\Repositories;

use App\Interfaces\SubCategoryRepositoryInterface;
use App\Models\SubCategory;

class SubCategoryRepository implements SubCategoryRepositoryInterface {

    public function getSubCategoriesByCategoryId($categoryId){
        return  SubCategory::with([
                'products' => fn ($query) => $query->where('is_active', 1)->orderBy('sort_order'),
                'products.optionGroups.values',
            ])
            ->where([
                'category_id' => $categoryId,
                'is_active' => 1,
            ])
            ->orderBy('sort_order')
            ->get();
    }
}
