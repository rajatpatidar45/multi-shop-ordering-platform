<?php

namespace App\Http\Controllers;

use App\AdminShopRouteId;
use App\Http\Requests\LegalPage\UpdateShopLegalPageRequest;
use App\Interfaces\ShopLegalPageRepositoryInterface;
use App\Models\Shop;
use App\Models\ShopLegalPage;
use App\Services\ShopLegalPageService;
use App\Utils\Constants;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShopLegalPageController extends Controller
{
    public function __construct(
        private readonly ShopLegalPageRepositoryInterface $shopLegalPageRepository,
        private readonly ShopLegalPageService $shopLegalPageService
    ) {
    }

    public function indexByShop(Shop $shop): View
    {
        $this->authorize('viewAny', ShopLegalPage::class);
        $this->ensureShopContextAccess($shop);

        $pages = $this->shopLegalPageRepository->forShop((int) $shop->id)->keyBy('type');
        $legalPages = collect(ShopLegalPage::types())
            ->map(fn ($type) => $pages->get($type) ?: $this->shopLegalPageService->findOrCreateForShopAndType($shop, $type));

        $currentShop = $shop;
        $isContextShop = true;

        return view('admin.legal-page.index', compact('legalPages', 'currentShop', 'isContextShop'));
    }

    public function editForShop(Shop $shop, string $type): View
    {
        abort_unless(in_array($type, ShopLegalPage::types(), true), 404);
        $this->authorize('viewAny', ShopLegalPage::class);
        $this->ensureShopContextAccess($shop);

        $legalPage = $this->shopLegalPageService->findOrCreateForShopAndType($shop, $type);
        $this->authorize('update', $legalPage);

        $currentShop = $shop;
        $isContextShop = true;
        $sections = old('sections', $legalPage->resolvedSections());
        $formAction = route('admin.shop.legal-page.update', [AdminShopRouteId::encode($shop, Auth::user()), $type]);
        $backRoute = route('admin.shop.legal-page.index', AdminShopRouteId::encode($shop, Auth::user()));

        return view('admin.legal-page.edit', compact('legalPage', 'currentShop', 'isContextShop', 'sections', 'formAction', 'backRoute'));
    }

    public function updateForShop(UpdateShopLegalPageRequest $request, Shop $shop, string $type): RedirectResponse
    {
        abort_unless(in_array($type, ShopLegalPage::types(), true), 404);
        $this->ensureShopContextAccess($shop);

        $legalPage = $this->shopLegalPageService->findOrCreateForShopAndType($shop, $type);
        $this->authorize('update', $legalPage);

        $this->shopLegalPageService->update($legalPage, $request->validated(), Auth::user());

        return redirect()
            ->route('admin.shop.legal-page.index', AdminShopRouteId::encode($shop, Auth::user()))
            ->with('success', 'Legal page updated successfully.');
    }

    private function ensureShopContextAccess(Shop $shop): void
    {
        $user = Auth::user();

        if ($user->role === Constants::USER_TYPE_SUPER_ADMIN) {
            return;
        }

        abort_unless(
            $user->role === Constants::USER_TYPE_SHOP_ADMIN && (int) $user->shop_id === (int) $shop->id,
            403,
            'You are not allowed to access this shop.'
        );
    }
}
