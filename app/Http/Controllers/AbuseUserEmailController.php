<?php

namespace App\Http\Controllers;

use App\AdminShopRouteId;
use App\Models\AbuseUserEmail;
use App\Models\Shop;
use App\Utils\Constants;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AbuseUserEmailController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AbuseUserEmail::class);

        $currentShop = null;
        $isContextShop = false;
        $selectedShopId = (int) $request->integer('shop_id');
        $threshold = max((int) config('services.order_abuse.threshold', 10), 1);

        return view('admin.abuse-user-email.index', compact(
            'currentShop',
            'isContextShop',
            'selectedShopId',
            'threshold'
        ));
    }

    public function indexByShop(Shop $shop): View
    {
        $this->authorize('viewAny', AbuseUserEmail::class);
        $this->ensureShopContextAccess($shop);

        $currentShop = $shop;
        $isContextShop = true;
        $selectedShopId = (int) $shop->id;
        $threshold = max((int) config('services.order_abuse.threshold', 10), 1);

        return view('admin.abuse-user-email.index', compact(
            'currentShop',
            'isContextShop',
            'selectedShopId',
            'threshold'
        ));
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', AbuseUserEmail::class);

        $user = Auth::user();
        $selectedShopId = (int) $request->integer('shop_id');
        $showShopColumn = $user->role === Constants::USER_TYPE_SUPER_ADMIN;

        $query = $this->buildQuery($user, $selectedShopId ?: null);

        return $this->toDataTableResponse($request, $query, $showShopColumn);
    }

    public function dataByShop(Request $request, Shop $shop): JsonResponse
    {
        $this->authorize('viewAny', AbuseUserEmail::class);
        $this->ensureShopContextAccess($shop);

        $query = $this->buildQuery(Auth::user(), (int) $shop->id);

        return $this->toDataTableResponse($request, $query, false, $shop);
    }

    public function toggleBlock(Request $request, AbuseUserEmail $abuseUserEmail): RedirectResponse
    {
        $this->authorize('update', $abuseUserEmail);

        return $this->handleToggleBlock($abuseUserEmail);
    }

    public function toggleBlockByShop(Request $request, Shop $shop, AbuseUserEmail $abuseUserEmail): RedirectResponse
    {
        $this->authorize('update', $abuseUserEmail);
        $this->ensureShopContextAccess($shop);
        abort_if((int) $abuseUserEmail->shop_id !== (int) $shop->id, 404);

        return $this->handleToggleBlock($abuseUserEmail, $shop);
    }

    private function buildQuery($user, ?int $shopId = null)
    {
        $threshold = max((int) config('services.order_abuse.threshold', 10), 1);

        $query = AbuseUserEmail::query()
            ->with(['shop', 'blockedByUser'])
            ->where('non_stripe_order_count', '>', $threshold)
            ->latest('id');

        if ($user->role === Constants::USER_TYPE_SHOP_ADMIN) {
            $query->where('shop_id', (int) $user->shop_id);
        } elseif ($shopId) {
            $query->where('shop_id', $shopId);
        }

        return $query;
    }

    private function toDataTableResponse(Request $request, $baseQuery, bool $showShopColumn, ?Shop $shop = null): JsonResponse
    {
        $recordsTotal = (clone $baseQuery)->count();
        $searchValue = trim((string) data_get($request->input('search'), 'value', ''));
        $filteredQuery = clone $baseQuery;

        if ($searchValue !== '') {
            $filteredQuery->where('email', 'like', '%' . $searchValue . '%');
        }

        $recordsFiltered = (clone $filteredQuery)->count();
        $start = max((int) $request->input('start', 0), 0);
        $length = (int) $request->input('length', 20);
        if ($length === 0) {
            $length = 20;
        }

        $sortableColumns = $showShopColumn
            ? [
                1 => 'email',
                2 => 'shop_id',
                3 => 'non_stripe_order_count',
                4 => 'first_flagged_at',
                5 => 'last_order_at',
                6 => 'is_blocked',
                8 => 'updated_at',
            ]
            : [
                1 => 'email',
                2 => 'non_stripe_order_count',
                3 => 'first_flagged_at',
                4 => 'last_order_at',
                5 => 'is_blocked',
                7 => 'updated_at',
            ];

        $orderColumnIndex = (int) $request->input('order.0.column', $showShopColumn ? 8 : 7);
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if (isset($sortableColumns[$orderColumnIndex])) {
            $filteredQuery->orderBy($sortableColumns[$orderColumnIndex], $orderDirection);
        }

        $rows = $length < 0
            ? $filteredQuery->get()
            : $filteredQuery->skip($start)->take($length)->get();

        $user = Auth::user();
        $shopRouteValue = $shop ? AdminShopRouteId::encode($shop, $user) : null;

        $data = $rows->map(function (AbuseUserEmail $entry) use ($shopRouteValue) {
            $toggleUrl = $shopRouteValue
                ? route('admin.shop.abuse-user-email.toggle-block', [$shopRouteValue, $entry])
                : route('abuse-user-email.toggle-block', $entry);

            return [
                'email' => $entry->email,
                'shop_name' => $entry->shop?->name ?: '-',
                'non_stripe_order_count' => (int) $entry->non_stripe_order_count,
                'first_flagged_at' => $entry->first_flagged_at?->format('d M Y h:i A') ?? '-',
                'last_order_at' => $entry->last_order_at?->format('d M Y h:i A') ?? '-',
                'is_blocked' => (bool) $entry->is_blocked,
                'blocked_by' => $entry->blockedByUser?->email ?: '-',
                'updated_at' => $entry->updated_at?->format('d M Y h:i A') ?? '-',
                'toggle_url' => $toggleUrl,
            ];
        })->values();

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    private function handleToggleBlock(AbuseUserEmail $abuseUserEmail, ?Shop $shop = null): RedirectResponse
    {
        $user = Auth::user();
        $isBlocked = ! $abuseUserEmail->is_blocked;

        $abuseUserEmail->update([
            'is_blocked' => $isBlocked,
            'blocked_at' => $isBlocked ? now() : null,
            'blocked_by_user_id' => $isBlocked ? $user?->id : null,
        ]);

        $message = $isBlocked
            ? 'Email blocked successfully.'
            : 'Email unblocked successfully.';

        if ($shop) {
            return redirect()
                ->route('admin.shop.abuse-user-email.index', AdminShopRouteId::encode($shop, $user))
                ->with('success', $message);
        }

        return redirect()
            ->route('abuse-user-email.index')
            ->with('success', $message);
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
