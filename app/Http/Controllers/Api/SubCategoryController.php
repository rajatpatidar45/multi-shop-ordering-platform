<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubCategoryResource;
use App\Http\Traits\ApiResponserTrait;
use App\Interfaces\SubCategoryRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class SubCategoryController extends Controller
{
    use ApiResponserTrait;
    private SubCategoryRepositoryInterface $subCategoryRepository;

    public function __construct(SubCategoryRepositoryInterface $subCategoryRepository)
    {
        $this->subCategoryRepository = $subCategoryRepository;
    }

    public function indexAction(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id' => 'required|string',
        ]);
        if ($validator->fails()) {
            return $this->errorResponse("Request Failed", $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $subCategories = $this->subCategoryRepository->getSubCategoriesByCategoryId(decrypt($request->category_id));
        if($subCategories->isEmpty()){
            return $this->errorResponse("Subcategories not found", null, Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        return $this->successResponse(SubCategoryResource::collection($subCategories)->resolve(), Response::HTTP_OK, 'Subcategories fetched successfully.');
    }


}
