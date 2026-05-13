<?php

namespace App\Http\Controllers;
use App\Http\Resources\ShopResource;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        // $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index(Request $request)
    {
        $resolvedShop = $request->attributes->get('shop');
        $shopId = $resolvedShop?->id ?: $request->integer('shop_id');
       Log::info('Resolved shop ID: ' . $shopId);

        $shop = Shop::query()
            ->where([
                'is_active' => 1,
                'id' => $shopId,
            ])
            ->with([
                'appSettings',
                'categories' => fn ($query) => $query
                    ->where('is_active', 1)
                    ->whereHas('subcategories.products', fn ($productQuery) => $productQuery->where('is_active', 1))
                    ->orderBy('sort_order')
                    ->with([
                        'subcategories' => fn ($subCategoryQuery) => $subCategoryQuery
                            ->where('is_active', 1)
                            ->whereHas('products', fn ($productQuery) => $productQuery->where('is_active', 1))
                            ->orderBy('sort_order')
                            ->with([
                                'products' => fn ($productQuery) => $productQuery
                                    ->where('is_active', 1)
                                    ->orderBy('sort_order'),
                            ]),
                    ]),
            ])
            ->first();

        $shopData = $shop ? ShopResource::make($shop)->resolve() : null;
        $turnstileEnabled = (bool) config('services.turnstile.enabled', false);
        $turnstileSiteKey = $turnstileEnabled ? trim((string) config('services.turnstile.site_key', '')) : '';

        return view('home', [
            'shop' => $shopData,
            'accentColor' => data_get($shopData, 'accent_color'),
            'buttonFontColor' => data_get($shopData, 'button_font_color'),
            'seoTitle' => $shop?->seoMetaTitle() ?? config('app.name', 'Laravel'),
            'seoDescription' => $shop?->seoMetaDescription() ?? '',
            'seoKeywords' => $shop?->seoMetaKeywords() ?? '',
            'seoFaviconUrl' => $shop?->seoFaviconUrl(),
            'seoOgImageUrl' => $shop?->seoOgImageUrl(),
            'turnstileSiteKey' => $turnstileSiteKey,
        ]);
    }
}
