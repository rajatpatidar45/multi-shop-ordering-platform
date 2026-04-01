<?php
namespace App\Interfaces;

interface SubCategoryRepositoryInterface{




 // Api for fetching subcategories based on category id
 public function getSubCategoriesByCategoryId($categoryId);
}