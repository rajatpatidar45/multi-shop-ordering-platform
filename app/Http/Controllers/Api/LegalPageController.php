<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponserTrait;
use App\Models\Shop;
use App\Models\ShopLegalPage;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;

class LegalPageController extends Controller
{
    use ApiResponserTrait;

    public function showAction(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|string|in:' . implode(',', ShopLegalPage::types()),
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Request failed', $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        
        /** @var Shop $shop */
        $shop = $request->attributes->get('shop');

        $legalPage = ShopLegalPage::query()
            ->with('sections')
            ->where('shop_id', $shop->id)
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
            'sections' => $legalPage->resolvedSections(),
            'updated_at' => optional($legalPage->updated_at)?->toDateString(),
        ], Response::HTTP_OK, 'Legal page fetched successfully.');
    }
}
