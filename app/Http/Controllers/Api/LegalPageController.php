<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponserTrait;
use App\Interfaces\ShopLegalPageRepositoryInterface;
use App\Models\Shop;
use App\Models\ShopLegalPage;
use App\Services\ValidationMessageService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class LegalPageController extends Controller
{
    use ApiResponserTrait;

    public function __construct(
        private readonly ShopLegalPageRepositoryInterface $shopLegalPageRepository,
        private readonly ValidationMessageService $validationMessageService
    ) {
    }

    public function showAction(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'type' => 'required|string|in:' . implode(',', ShopLegalPage::types()),
            ],
            $this->validationMessageService->getFieldRuleMessages()
        );

        if ($validator->fails()) {
            return $this->errorResponse('Request failed', $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        
        /** @var Shop $shop */
        $shop = $request->attributes->get('shop');

        $legalPage = $this->shopLegalPageRepository->findActiveByShopAndType((int) $shop->id, (string) $request->type);

        if (! $legalPage) {
            return $this->errorResponse('Legal page not found.', null, Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse([
            'type' => $legalPage->type,
            'title' => $legalPage->title,
            'content' => $legalPage->content,
            'sections' => $legalPage->resolvedSections(),
            'updated_at' => optional($legalPage->updated_at)?->toDateString(),
        ], Response::HTTP_OK, 'Legal page fetched successfully.');
    }
}
