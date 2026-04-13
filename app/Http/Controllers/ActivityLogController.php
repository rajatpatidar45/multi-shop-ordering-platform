<?php

namespace App\Http\Controllers;

use App\AdminShopRouteId;
use App\Models\ActivityLog;
use App\Models\Shop;
use App\Utils\Constants;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ActivityLog::class);

        $currentShop = null;
        $isContextShop = false;
        $selectedShopId = (int) $request->integer('shop_id');

        return view('admin.activity-log.index', compact(
            'currentShop',
            'isContextShop',
            'selectedShopId'
        ));
    }

    public function indexByShop(Shop $shop): View
    {
        $this->authorize('viewAny', ActivityLog::class);
        $this->ensureShopContextAccess($shop);

        $currentShop = $shop;
        $isContextShop = true;
        $selectedShopId = (int) $shop->id;

        return view('admin.activity-log.index', compact(
            'currentShop',
            'isContextShop',
            'selectedShopId'
        ));
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', ActivityLog::class);

        $user = Auth::user();
        $selectedShopId = (int) $request->integer('shop_id');
        $showShopColumn = $user->role === Constants::USER_TYPE_SUPER_ADMIN;

        $query = $this->buildQuery($user, $selectedShopId ?: null);

        return $this->toDataTableResponse($request, $query, $showShopColumn);
    }

    public function dataByShop(Request $request, Shop $shop): JsonResponse
    {
        $this->authorize('viewAny', ActivityLog::class);
        $this->ensureShopContextAccess($shop);

        $query = $this->buildQuery(Auth::user(), (int) $shop->id);

        return $this->toDataTableResponse($request, $query, false);
    }

    private function buildQuery($user, ?int $shopId = null)
    {
        $query = ActivityLog::query()
            ->with(['causer', 'shop'])
            ->latest('id');

        if ($user->role === Constants::USER_TYPE_SHOP_ADMIN) {
            $query->where('shop_id', (int) $user->shop_id);
        } elseif ($shopId) {
            $query->where('shop_id', $shopId);
        }

        return $query;
    }

    private function toDataTableResponse(Request $request, $baseQuery, bool $showShopColumn): JsonResponse
    {
        $recordsTotal = (clone $baseQuery)->count();
        $searchValue = trim((string) data_get($request->input('search'), 'value', ''));
        $filteredQuery = clone $baseQuery;

        if ($searchValue !== '') {
            $filteredQuery->where(function ($builder) use ($searchValue) {
                $builder->where('event', 'like', '%' . $searchValue . '%')
                    ->orWhere('description', 'like', '%' . $searchValue . '%')
                    ->orWhere('subject_type', 'like', '%' . $searchValue . '%')
                    ->orWhereHasMorph('causer', ['*'], function ($causerQuery) use ($searchValue) {
                        $causerQuery->where('email', 'like', '%' . $searchValue . '%')
                            ->orWhere('name', 'like', '%' . $searchValue . '%');
                    });
            });
        }

        $recordsFiltered = (clone $filteredQuery)->count();
        $start = max((int) $request->input('start', 0), 0);
        $length = (int) $request->input('length', 20);
        if ($length === 0) {
            $length = 20;
        }

        $sortableColumns = $showShopColumn
            ? [
                1 => 'event',
                2 => 'subject_type',
                3 => 'subject_id',
                4 => 'shop_id',
                5 => 'causer_id',
                6 => 'ip_address',
                7 => 'created_at',
            ]
            : [
                1 => 'event',
                2 => 'subject_type',
                3 => 'subject_id',
                4 => 'causer_id',
                5 => 'ip_address',
                6 => 'created_at',
            ];

        $orderColumnIndex = (int) $request->input('order.0.column', $showShopColumn ? 7 : 6);
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        if (isset($sortableColumns[$orderColumnIndex])) {
            $filteredQuery->orderBy($sortableColumns[$orderColumnIndex], $orderDirection);
        }

        $rows = $length < 0
            ? $filteredQuery->get()
            : $filteredQuery->skip($start)->take($length)->get();

        $data = $rows->map(function (ActivityLog $log) {
            return [
                'event' => ucfirst((string) $log->event),
                'model' => class_basename((string) $log->subject_type),
                'subject_id' => (string) ($log->subject_id ?? '-'),
                'shop_name' => $log->shop?->name ?: '-',
                'causer' => $log->causer?->email ?: ($log->causer?->name ?: 'System'),
                'ip_address' => $log->ip_address ?: '-',
                'created_at' => $log->created_at?->format('d M Y h:i A') ?? '-',
                'description' => (string) $log->description,
            ];
        })->values();

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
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
