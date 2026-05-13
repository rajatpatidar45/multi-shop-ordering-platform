<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Shop;
use App\Models\User;
use App\Utils\Constants;
use Throwable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    private ?bool $hasShopIdColumn = null;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', ActivityLog::class);

        $currentShop = null;
        $isContextShop = false;
        $selectedShopId = (int) $request->integer('shop_id');

        return $this->renderIndex(
            $request,
            $currentShop,
            $isContextShop,
            $selectedShopId
        );
    }

    public function indexByShop(Request $request, Shop $shop): View
    {
        $this->authorize('viewAny', ActivityLog::class);
        $this->ensureShopContextAccess($shop);

        $currentShop = $shop;
        $isContextShop = true;
        $selectedShopId = (int) $shop->id;

        return $this->renderIndex(
            $request,
            $currentShop,
            $isContextShop,
            $selectedShopId
        );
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

    private function renderIndex(Request $request, ?Shop $currentShop, bool $isContextShop, int $selectedShopId): View
    {
        $user = Auth::user();
        $effectiveShopId = $isContextShop ? $selectedShopId : ($selectedShopId ?: null);

        $filters = [
            'model' => trim((string) $request->query('model', '')),
            'event' => trim((string) $request->query('event', '')),
            'user_email' => trim((string) $request->query('user_email', '')),
            'start_date' => trim((string) $request->query('start_date', '')),
            'end_date' => trim((string) $request->query('end_date', '')),
        ];

        $groupedCounts = [];
        try {
            $query = $this->buildQuery($user, $effectiveShopId);
            $counterQuery = clone $query;
            $this->applyUserAndDateFilters(
                $counterQuery,
                $filters['user_email'],
                $filters['start_date'],
                $filters['end_date']
            );

            $rows = $counterQuery
                ->selectRaw('subject_type, event, COUNT(*) as total')
                ->groupBy('subject_type', 'event')
                ->get();

            foreach ($rows as $row) {
                $modelLabel = $this->modelDisplayName((string) $row->subject_type);
                $groupedCounts[$modelLabel] ??= [];
                $groupedCounts[$modelLabel][] = [
                    'event' => ucfirst((string) $row->event),
                    'event_key' => (string) $row->event,
                    'total' => (int) $row->total,
                ];
            }
            ksort($groupedCounts);
        } catch (Throwable) {
            // Fallback to render page even when activity_logs schema is out of sync on target server.
        }

        $userEmails = $this->resolveUserEmails($user, $effectiveShopId);

        return view('admin.activity-log.index', compact(
            'currentShop',
            'isContextShop',
            'selectedShopId',
            'filters',
            'groupedCounts',
            'userEmails'
        ));
    }

    private function buildQuery($user, ?int $shopId = null)
    {
        $query = ActivityLog::query()
            ->with($this->hasShopIdColumn() ? ['causer', 'shop', 'subject'] : ['causer', 'subject'])
            ->latest('id');

        if ($this->hasShopIdColumn()) {
            if ($user->role === Constants::USER_TYPE_SHOP_ADMIN) {
                $query->where('shop_id', (int) $user->shop_id);
            } elseif ($shopId) {
                $query->where('shop_id', $shopId);
            }
        } elseif ($user->role === Constants::USER_TYPE_SHOP_ADMIN || $shopId) {
            // If shop_id does not exist in DB yet, do not leak cross-shop logs.
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    private function toDataTableResponse(Request $request, $baseQuery, bool $showShopColumn): JsonResponse
    {
        try {
            $this->applyScopeFilters($baseQuery, $request);

            $recordsTotal = (clone $baseQuery)->count();
            $searchValue = trim((string) data_get($request->input('search'), 'value', ''));
            $filteredQuery = clone $baseQuery;

            if ($searchValue !== '') {
                $filteredQuery->where(function ($builder) use ($searchValue) {
                    $builder->where('event', 'like', '%' . $searchValue . '%')
                        ->orWhere('description', 'like', '%' . $searchValue . '%')
                        ->orWhere('subject_type', 'like', '%' . $searchValue . '%')
                        ->orWhere('subject_id', 'like', '%' . $searchValue . '%')
                        ->orWhereHasMorph('causer', ['*'], function ($causerQuery) use ($searchValue) {
                            $causerQuery->where('email', 'like', '%' . $searchValue . '%')
                                ->orWhere('name', 'like', '%' . $searchValue . '%');
                        });

                    if ($this->hasShopIdColumn()) {
                        $builder->orWhereHas('shop', function ($shopQuery) use ($searchValue) {
                            $shopQuery->where('name', 'like', '%' . $searchValue . '%');
                        });
                    }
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
                    1 => 'subject_type',
                    2 => $this->hasShopIdColumn() ? 'shop_id' : 'created_at',
                    3 => 'event',
                    4 => 'causer_id',
                    5 => 'created_at',
                ]
                : [
                    1 => 'subject_type',
                    2 => 'event',
                    3 => 'causer_id',
                    4 => 'created_at',
                ];

            $orderColumnIndex = (int) $request->input('order.0.column', $showShopColumn ? 5 : 4);
            $orderDirection = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';

            if (isset($sortableColumns[$orderColumnIndex])) {
                $filteredQuery->orderBy($sortableColumns[$orderColumnIndex], $orderDirection);
            }

            $rows = $length < 0
                ? $filteredQuery->get()
                : $filteredQuery->skip($start)->take($length)->get();

            $data = $rows->map(function (ActivityLog $log) {
                return [
                    'model' => class_basename((string) $log->subject_type),
                    'event' => ucfirst((string) $log->event),
                    'subject_id' => (string) ($log->subject_id ?? '-'),
                    'subject_context' => $this->resolveSubjectContext($log),
                    'shop_name' => $this->hasShopIdColumn() ? ($log->shop?->name ?: '-') : '-',
                    'causer' => $log->causer?->email ?: ($log->causer?->name ?: ''),
                    'ip_address' => $log->ip_address ?: '-',
                    'created_at' => $log->created_at?->format('d M Y h:i A') ?? '-',
                    'description' => (string) $log->description,
                    'properties' => $log->properties ?? [],
                ];
            })->values();
        } catch (Throwable) {
            $recordsTotal = 0;
            $recordsFiltered = 0;
            $data = collect();
        }

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    private function applyScopeFilters($query, Request $request): void
    {
        $model = trim((string) $request->input('model', ''));
        $event = trim((string) $request->input('event', ''));
        $userEmail = trim((string) $request->input('user_email', ''));
        $startDate = trim((string) $request->input('start_date', ''));
        $endDate = trim((string) $request->input('end_date', ''));

        if ($model !== '') {
            $query->where(function ($builder) use ($model) {
                $builder->where('subject_type', $model)
                    ->orWhere('subject_type', 'like', '%\\' . $model);
            });
        }

        if ($event !== '') {
            $query->where('event', strtolower($event));
        }

        $this->applyUserAndDateFilters($query, $userEmail, $startDate, $endDate);
    }

    private function applyUserAndDateFilters($query, string $userEmail, string $startDate, string $endDate): void
    {
        if ($userEmail !== '') {
            $query->whereHasMorph('causer', [User::class], function ($causerQuery) use ($userEmail) {
                $causerQuery->where('email', $userEmail);
            });
        }

        if ($startDate !== '' && $endDate !== '') {
            $query->whereDate('created_at', '>=', $startDate)
                ->whereDate('created_at', '<=', $endDate);
        } elseif ($startDate !== '') {
            $query->whereDate('created_at', '>=', $startDate);
        } elseif ($endDate !== '') {
            $query->whereDate('created_at', '<=', $endDate);
        }
    }

    private function resolveUserEmails($user, ?int $shopId = null)
    {
        $query = User::query()->whereIn('role', [
            Constants::USER_TYPE_SUPER_ADMIN,
            Constants::USER_TYPE_SHOP_ADMIN,
        ]);

        if ($user->role === Constants::USER_TYPE_SHOP_ADMIN) {
            $query->where(function ($builder) use ($user) {
                $builder->where('shop_id', (int) $user->shop_id)
                    ->orWhere('role', Constants::USER_TYPE_SUPER_ADMIN);
            });
        } elseif ($shopId) {
            $query->where(function ($builder) use ($shopId) {
                $builder->where('shop_id', $shopId)
                    ->orWhere('role', Constants::USER_TYPE_SUPER_ADMIN);
            });
        }

        return $query->orderBy('email')->distinct()->pluck('email');
    }

    private function modelDisplayName(string $subjectType): string
    {
        return class_basename($subjectType ?: 'System');
    }

    private function resolveSubjectContext(ActivityLog $log): array
    {
        $subject = $log->subject;

        $context = [
            'model' => class_basename((string) $log->subject_type),
            'subject_id' => (string) ($log->subject_id ?? '-'),
        ];

        if (! $subject) {
            return $context;
        }

        $orderNumber = trim((string) data_get($subject, 'order_number', ''));
        if ($orderNumber !== '') {
            $context['order_number'] = $orderNumber;
        }

        $customerEmail = trim((string) data_get($subject, 'customer_email', ''));
        if ($customerEmail !== '') {
            $context['customer_email'] = $customerEmail;
        }

        $email = trim((string) data_get($subject, 'email', ''));
        if ($email !== '') {
            $context['email'] = $email;
        }

        return $context;
    }

    private function hasShopIdColumn(): bool
    {
        try {
            if ($this->hasShopIdColumn === null) {
                $this->hasShopIdColumn = Schema::hasColumn('activity_logs', 'shop_id');
            }
        } catch (Throwable) {
            $this->hasShopIdColumn = false;
        }

        return $this->hasShopIdColumn;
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
