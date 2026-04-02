<?php

namespace App\Http\Controllers;
use App\Interfaces\ShopRepositoryInterface;
use App\Models\Shop;
use App\Utils\Constants;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ShopRepositoryInterface $shopRepository
    ) {
    }

    public function indexAction(Request $request): View
    {
        $user = Auth::user();
        $isSuperAdmin = $user->role === Constants::USER_TYPE_SUPER_ADMIN;
        $shops = collect();
        $selectedShop = null;

        if ($isSuperAdmin) {
            $shops = $this->shopRepository->forAdminList($user);
        }

        $isContextShop = false;

        return view('admin.dashboard.index', compact('isSuperAdmin', 'shops', 'selectedShop', 'isContextShop'));
    }

    public function shopAction(Shop $shop): View
    {
        $user = Auth::user();
        $this->ensureShopContextAccess($shop);

        $isSuperAdmin = $user->role === Constants::USER_TYPE_SUPER_ADMIN;
        $shops = collect();
        $selectedShop = $this->shopRepository->findForDashboard((int) $shop->id);
        $isContextShop = true;

        abort_unless($selectedShop instanceof Shop, 404);

        return view('admin.dashboard.index', compact('isSuperAdmin', 'shops', 'selectedShop', 'isContextShop'));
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
