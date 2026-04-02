<?php

namespace App\Http\Controllers\Api;

use App\ApiId;
use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponserTrait;
use App\Models\Shop;
use App\Models\ShopLegalPage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class LegalPageController extends Controller
{
    use ApiResponserTrait;

    public function showAction(Request $request)
    {
        $shopIdRule = config('api.encrypt_ids') ? 'required|string' : 'required|integer|exists:shops,id';

        $validator = Validator::make($request->all(), [
            'shop_id' => $shopIdRule,
            'type' => 'required|string|in:' . implode(',', ShopLegalPage::types()),
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Request failed', $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $shopId = ApiId::decode($request->shop_id, 'Invalid shop id.');
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $shop = Shop::query()->find($shopId);

        if (! $shop) {
            return $this->errorResponse('Shop not found.', null, Response::HTTP_NOT_FOUND);
        }

        $legalPage = ShopLegalPage::query()
            ->where('shop_id', $shopId)
            ->where('type', $request->type)
            ->where('is_active', true)
            ->first();

        if (! $legalPage) {
            return $this->errorResponse('Legal page not found.', null, Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse([
            'type' => $legalPage->type,
            'title' => $legalPage->title,
            'content' => $legalPage->content,
            'updated_at' => optional($legalPage->updated_at)?->toDateString(),
        ], Response::HTTP_OK, 'Legal page fetched successfully.');
    }
}
