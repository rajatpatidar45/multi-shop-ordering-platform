<?php

namespace App\Http\Controllers\Api;

use App\ApiId;
use App\Http\Controllers\Controller;
use App\Http\Resources\SubCategoryResource;
use App\Http\Traits\ApiResponserTrait;
use App\Interfaces\SubCategoryRepositoryInterface;
use App\Services\ValidationMessageService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class SubCategoryController extends Controller
{
    use ApiResponserTrait;
    private SubCategoryRepositoryInterface $subCategoryRepository;
    private ValidationMessageService $validationMessageService;

    public function __construct(
        SubCategoryRepositoryInterface $subCategoryRepository,
        ValidationMessageService $validationMessageService
    )
    {
        $this->subCategoryRepository = $subCategoryRepository;
        $this->validationMessageService = $validationMessageService;
    }

    public function indexAction(Request $request)
    {
        $idRule = config('api.encrypt_ids') ? 'required|string' : 'required|integer|exists:categories,id';

        $validator = Validator::make(
            $request->all(),
            [
                'category_id' => $idRule,
            ],
            $this->validationMessageService->getFieldRuleMessages()
        );
        if ($validator->fails()) {
            return $this->errorResponse("Request Failed", $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $subCategories = $this->subCategoryRepository->getSubCategoriesByCategoryId(
            ApiId::decode($request->category_id, 'Invalid category id.')
        );
        if($subCategories->isEmpty()){
            return $this->errorResponse("Subcategories not found", null, Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        return $this->successResponse(SubCategoryResource::collection($subCategories)->resolve(), Response::HTTP_OK, 'Subcategories fetched successfully.');
    }


}
