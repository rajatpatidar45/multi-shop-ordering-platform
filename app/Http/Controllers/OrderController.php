<?php

namespace App\Http\Controllers;

use App\AdminShopRouteId;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Jobs\ExportOrderExcel;
use App\Models\Order;
use App\Models\Shop;
use App\Services\OrderMailService;
use App\Utils\Constants;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderMailService $orderMailService
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $selectedShopId = (int) $request->integer('shop_id');
        $selectedStatus = trim((string) $request->string('status'));
        $dashboardFilter = trim((string) $request->string('dashboard_filter'));
        $search = trim((string) $request->string('search'));
        $selectedFromDate = trim((string) $request->string('from_date'));
        $selectedToDate = trim((string) $request->string('to_date'));
        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $currentShop = null;
        $isContextShop = false;

        return view('admin.order.index', compact(
            'shops',
            'selectedShopId',
            'selectedStatus',
            'dashboardFilter',
            'search',
            'selectedFromDate',
            'selectedToDate',
            'currentShop',
            'isContextShop'
        ));
    }

    public function indexByShop(Request $request, Shop $shop): View
    {
        $this->authorize('viewAny', Order::class);
        $this->ensureShopContextAccess($shop);

        $selectedStatus = trim((string) $request->string('status'));
        $dashboardFilter = trim((string) $request->string('dashboard_filter'));
        $search = trim((string) $request->string('search'));
        $selectedFromDate = trim((string) $request->string('from_date'));
        $selectedToDate = trim((string) $request->string('to_date'));

        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $selectedShopId = (int) $shop->id;
        $currentShop = $shop;
        $isContextShop = true;

        return view('admin.order.index', compact(
            'shops',
            'selectedShopId',
            'selectedStatus',
            'dashboardFilter',
            'search',
            'selectedFromDate',
            'selectedToDate',
            'currentShop',
            'isContextShop'
        ));
    }

    public function data(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Order::class);

        $user = Auth::user();
        $selectedShopId = (int) $request->integer('shop_id');
        $selectedStatus = trim((string) $request->string('status'));
        $dashboardFilter = trim((string) $request->string('dashboard_filter'));
        $showShopColumn = $user->role === Constants::USER_TYPE_SUPER_ADMIN;

        $baseQuery = $this->buildOrderQuery(
            $user,
            $selectedShopId ?: null,
            $selectedStatus !== '' ? $selectedStatus : null,
            $dashboardFilter !== '' ? $dashboardFilter : null
        );

        return $this->toDataTableResponse($request, $baseQuery, $showShopColumn);
    }

    public function dataByShop(Request $request, Shop $shop): JsonResponse
    {
        $this->authorize('viewAny', Order::class);
        $this->ensureShopContextAccess($shop);

        $user = Auth::user();
        $selectedStatus = trim((string) $request->string('status'));
        $dashboardFilter = trim((string) $request->string('dashboard_filter'));

        $baseQuery = $this->buildOrderQuery(
            $user,
            (int) $shop->id,
            $selectedStatus !== '' ? $selectedStatus : null,
            $dashboardFilter !== '' ? $dashboardFilter : null
        );

        return $this->toDataTableResponse($request, $baseQuery, false, $shop);
    }

    public function export(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Order::class);

        return $this->queueExport($request);
    }

    public function exportByShop(Request $request, Shop $shop): RedirectResponse
    {
        $this->authorize('viewAny', Order::class);
        $this->ensureShopContextAccess($shop);

        return $this->queueExport($request, $shop);
    }

    public function downloadExport(string $fileName, ?string $parameter = null): Response
    {
        abort_unless((bool) preg_match('/^[A-Za-z0-9._-]+$/', $fileName), 404);

        $filePath = 'exports/' . $fileName;
        $publicDisk = Storage::disk('public');

        foreach ($publicDisk->files('exports') as $file) {
            if (! preg_match('/(\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2})/', $file, $matches)) {
                continue;
            }

            try {
                $fileDate = Carbon::createFromFormat('Y-m-d_H-i-s', $matches[1]);
                if ($fileDate->diffInDays(now()) > 7) {
                    $publicDisk->delete($file);
                }
            } catch (\Throwable) {
                continue;
            }
        }

        $lock = Cache::lock('order-export-download:' . sha1($filePath), 10);
        if (! $lock->get()) {
            return $this->downloadStatusResponse(
                429,
                'Please wait',
                'This file is currently being downloaded. Please try again in a few seconds.'
            );
        }

        try {
            if (! $publicDisk->exists($filePath)) {
                if (empty($parameter)) {
                    return $this->downloadStatusResponse(
                        410,
                        'Already downloaded',
                        'This export link has already been used.'
                    );
                }

                return $this->downloadStatusResponse(
                    404,
                    'File not found',
                    'The requested export file could not be found.'
                );
            }

            $publicDisk->makeDirectory('exports/.consumed');
            $consumedFilePath = 'exports/.consumed/' . uniqid('downloaded-', true) . '-' . basename($filePath);

            if (! $publicDisk->move($filePath, $consumedFilePath)) {
                if (empty($parameter)) {
                    return $this->downloadStatusResponse(
                        410,
                        'Already downloaded',
                        'This export link has already been used.'
                    );
                }

                return $this->downloadStatusResponse(
                    404,
                    'File not found',
                    'The requested export file could not be found.'
                );
            }
        } finally {
            optional($lock)->release();
        }

        if ($publicDisk->exists($consumedFilePath)) {
            $fullPath = $publicDisk->path($consumedFilePath);
            $extension = strtolower((string) pathinfo($filePath, PATHINFO_EXTENSION));
            $contentType = $extension === 'csv'
                ? 'text/csv; charset=UTF-8'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

            return response()->download(
                $fullPath,
                basename($filePath),
                ['Content-Type' => $contentType]
            )->deleteFileAfterSend(true);
        }

        if (empty($parameter)) {
            return $this->downloadStatusResponse(
                410,
                'Already downloaded',
                'This export link has already been used.'
            );
        }

        return $this->downloadStatusResponse(
            404,
            'File not found',
            'The requested export file could not be found.'
        );
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['shop', 'items.options']);
        $currentShop = null;
        $isContextShop = false;

        return view('admin.order.show', compact('order', 'currentShop', 'isContextShop'));
    }

    public function showForShop(Shop $shop, Order $order): View
    {
        $this->authorize('view', $order);
        $this->ensureShopContextAccess($shop);
        abort_if((int) $order->shop_id !== (int) $shop->id, 404);

        $order->load(['shop', 'items.options']);
        $currentShop = $shop;
        $isContextShop = true;

        return view('admin.order.show', compact('order', 'currentShop', 'isContextShop'));
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(OrderStatus::values())],
        ]);

        return $this->handleStatusUpdate(
            $order,
            $data['status'],
            false,
            null,
            $request->boolean('from_index')
        );
    }

    public function updateStatusForShop(Request $request, Shop $shop, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);
        $this->ensureShopContextAccess($shop);
        abort_if((int) $order->shop_id !== (int) $shop->id, 404);

        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(OrderStatus::values())],
        ]);

        return $this->handleStatusUpdate(
            $order,
            $data['status'],
            true,
            $shop,
            $request->boolean('from_index')
        );
    }

    public function destroy(Order $order): RedirectResponse
    {
        $this->authorize('delete', $order);

        $order->delete();

        return redirect()->route('order.index')->with('success', 'Order deleted successfully.');
    }

    public function destroyForShop(Shop $shop, Order $order): RedirectResponse
    {
        $this->authorize('delete', $order);
        $this->ensureShopContextAccess($shop);
        abort_if((int) $order->shop_id !== (int) $shop->id, 404);

        $order->delete();

        return redirect()
            ->route('admin.shop.order.index', AdminShopRouteId::encode($shop, Auth::user()))
            ->with('success', 'Order deleted successfully.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Order::class);

        $data = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['required', 'integer', 'exists:orders,id'],
        ]);

        $user = Auth::user();
        $query = Order::query()->whereIn('id', $data['order_ids']);

        if ($user->role === Constants::USER_TYPE_SHOP_ADMIN) {
            $query->where('shop_id', (int) $user->shop_id);
        }

        $orders = $query->get();
        if ($orders->isEmpty()) {
            return redirect()->back()->with('error', 'No eligible orders found for deletion.');
        }

        foreach ($orders as $order) {
            $this->authorize('delete', $order);
            $order->delete();
        }

        return redirect()->back()->with('success', $orders->count() . ' order(s) deleted successfully.');
    }

    public function bulkDestroyForShop(Request $request, Shop $shop): RedirectResponse
    {
        $this->authorize('viewAny', Order::class);
        $this->ensureShopContextAccess($shop);

        $data = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['required', 'integer', 'exists:orders,id'],
        ]);

        $orders = Order::query()
            ->where('shop_id', (int) $shop->id)
            ->whereIn('id', $data['order_ids'])
            ->get();

        if ($orders->isEmpty()) {
            return redirect()->back()->with('error', 'No eligible orders found for deletion.');
        }

        foreach ($orders as $order) {
            $this->authorize('delete', $order);
            $order->delete();
        }

        return redirect()->back()->with('success', $orders->count() . ' order(s) deleted successfully.');
    }

    private function buildOrderQuery($user, ?int $shopId = null, ?string $status = null, ?string $dashboardFilter = null)
    {
        $query = Order::query()
            ->with('shop')
            ->withCount('items');

        if ($user->role === Constants::USER_TYPE_SHOP_ADMIN) {
            $query->where('shop_id', (int) $user->shop_id);
        } elseif ($shopId) {
            $query->where('shop_id', $shopId);
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($dashboardFilter) {
            $this->applyDashboardFilter($query, $dashboardFilter);
        }

        return $query;
    }

    private function applyDashboardFilter($query, string $dashboardFilter): void
    {
        if ($dashboardFilter === 'orders_today') {
            $query->whereDate('created_at', Carbon::today());

            return;
        }

        if ($dashboardFilter === 'pending_pickup') {
            $query->whereIn('status', [
                OrderStatus::PENDING->value,
                OrderStatus::CONFIRMED->value,
                OrderStatus::READY->value,
            ]);
            return;
        }

        if ($dashboardFilter === 'orders_with_notes') {
            $query->whereDate('created_at', Carbon::today())
                ->whereNotNull('notes')
                ->where('notes', '!=', '');
        }
    }

    private function toDataTableResponse(Request $request, $baseQuery, bool $showShopColumn, ?Shop $shop = null): JsonResponse
    {
        $recordsTotal = (clone $baseQuery)->count();

        $filterSearch = trim((string) $request->string('filter_search'));
        $tableSearch = trim((string) data_get($request->input('search'), 'value', ''));
        $searchValue = $filterSearch !== '' ? $filterSearch : $tableSearch;
        $filteredQuery = clone $baseQuery;

        if ($searchValue !== '') {
            $this->applySearchFilter($filteredQuery, $searchValue);
        }

        $recordsFiltered = (clone $filteredQuery)->count();

        $start = max((int) $request->input('start', 0), 0);
        $length = (int) $request->input('length', 20);
        if ($length === 0) {
            $length = 20;
        }

        $orderColumnIndex = (int) $request->input('order.0.column', $showShopColumn ? 11 : 10);
        $orderDirection = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $sortableColumns = $showShopColumn
            ? [
                1 => 'order_number',
                3 => 'customer_name',
                4 => 'customer_email',
                5 => 'customer_phone',
                6 => 'items_count',
                7 => 'total_price',
                8 => 'payment_provider',
                9 => 'payment_status',
                10 => 'status',
                11 => 'created_at',
            ]
            : [
                1 => 'order_number',
                2 => 'customer_name',
                3 => 'customer_email',
                4 => 'customer_phone',
                5 => 'items_count',
                6 => 'total_price',
                7 => 'payment_provider',
                8 => 'payment_status',
                9 => 'status',
                10 => 'created_at',
            ];

        if (isset($sortableColumns[$orderColumnIndex])) {
            $filteredQuery
                ->orderBy($sortableColumns[$orderColumnIndex], $orderDirection)
                ->orderBy('id', 'desc');
        } else {
            $filteredQuery
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc');
        }

        $rows = $length < 0
            ? $filteredQuery->get()
            : $filteredQuery->skip($start)->take($length)->get();

        $user = Auth::user();
        $shopRouteValue = $shop ? AdminShopRouteId::encode($shop, $user) : null;

        $data = $rows->map(function (Order $order) use ($shopRouteValue) {
            $showUrl = $shopRouteValue
                ? route('admin.shop.order.show', [$shopRouteValue, $order])
                : route('order.show', $order);

            $statusUpdateUrl = $shopRouteValue
                ? route('admin.shop.order.status.update', [$shopRouteValue, $order])
                : route('order.status.update', $order);

            $deleteUrl = $shopRouteValue
                ? route('admin.shop.order.destroy', [$shopRouteValue, $order])
                : route('order.destroy', $order);

            $paymentProvider = strtolower(trim((string) $order->payment_provider));
            $isStripePayment = $paymentProvider === 'stripe';
            $paymentStatus = PaymentStatus::normalize((string) $order->payment_status) ?? PaymentStatus::UNPAID->value;
            $paymentStatusLabel = match ($paymentStatus) {
                PaymentStatus::PAID->value => 'Paid',
                PaymentStatus::UNPAID->value => 'Unpaid',
                PaymentStatus::FAILED->value => 'Failed',
                PaymentStatus::NOT_REQUIRED->value, '' => 'Not required',
                default => ucfirst($paymentStatus),
            };

            return [
                'id' => (int) $order->id,
                'order_number' => $order->order_number,
                'shop_name' => $order->shop?->name ?: '-',
                'customer_name' => $order->customer_name,
                'customer_email' => $order->customer_email,
                'is_mail_verified_failed' => (int) $order->is_mail_verified_failed,
                'customer_phone' => $order->customer_phone,
                'items_count' => (int) $order->items_count,
                'total_price' => '€ ' . number_format((float) $order->total_price, 2, ',', '.'),
                'payment_type' => $isStripePayment ? 'stripe' : 'normal',
                'payment_mode_label' => $isStripePayment ? 'Online' : 'Offline',
                'payment_status' => $paymentStatus,
                'payment_status_label' => $paymentStatusLabel,
                'status' => (string) $order->status,
                'created_at' => $order->created_at?->format('d M Y h:i A') ?? '-',
                'show_url' => $showUrl,
                'status_update_url' => $statusUpdateUrl,
                'delete_url' => $deleteUrl,
            ];
        })->values();

        return response()->json([
            'draw' => (int) $request->input('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    private function applySearchFilter($query, string $searchValue): void
    {
        $query->where(function ($builder) use ($searchValue) {
            $builder->where('order_number', 'like', "%{$searchValue}%")
                ->orWhere('customer_name', 'like', "%{$searchValue}%")
                ->orWhere('customer_email', 'like', "%{$searchValue}%")
                ->orWhere('customer_phone', 'like', "%{$searchValue}%");
        });
    }

    private function queueExport(Request $request, ?Shop $shop = null): RedirectResponse
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
        ]);

        $user = Auth::user();
        $selectedShopId = $shop ? (int) $shop->id : (int) $request->integer('shop_id');
        $selectedStatus = trim((string) $request->string('status'));
        $dashboardFilter = trim((string) $request->string('dashboard_filter'));
        $search = $this->resolveSearchTerm($request);
        $selectedFromDate = trim((string) ($validated['from_date'] ?? ''));
        $selectedToDate = trim((string) ($validated['to_date'] ?? ''));

        if ($user->role === Constants::USER_TYPE_SHOP_ADMIN) {
            $selectedShopId = (int) $user->shop_id;
        }

        $exportQuery = $this->buildOrderQuery(
            $user,
            $selectedShopId > 0 ? $selectedShopId : null,
            $selectedStatus !== '' ? $selectedStatus : null,
            $dashboardFilter !== '' ? $dashboardFilter : null
        );

        if ($search !== '') {
            $this->applySearchFilter($exportQuery, $search);
        }

        if ($selectedFromDate !== '') {
            $exportQuery->whereDate('created_at', '>=', $selectedFromDate);
        }

        if ($selectedToDate !== '') {
            $exportQuery->whereDate('created_at', '<=', $selectedToDate);
        }

        if ((clone $exportQuery)->count() === 0) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'No orders found for the selected export filters. Please adjust the filters and try again.');
        }

        try {
            ExportOrderExcel::dispatch(
                recipientEmail: (string) $user->email,
                requestedByUserId: (int) $user->id,
                shopId: $selectedShopId > 0 ? $selectedShopId : null,
                status: $selectedStatus !== '' ? $selectedStatus : null,
                dashboardFilter: $dashboardFilter !== '' ? $dashboardFilter : null,
                search: $search !== '' ? $search : null,
                fromDate: $selectedFromDate !== '' ? $selectedFromDate : null,
                toDate: $selectedToDate !== '' ? $selectedToDate : null
            );

            return redirect()
                ->back()
                ->with('success', 'Order Excel export is being processed. You will receive an email with the download link.');
        } catch (\Throwable $exception) {
            Log::error('Failed to queue order export', [
                'user_id' => $user->id,
                'shop_id' => $selectedShopId > 0 ? $selectedShopId : null,
                'message' => $exception->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Failed to start order export. Please try again.');
        }
    }

    private function resolveSearchTerm(Request $request): string
    {
        $filterSearch = trim((string) $request->string('filter_search'));
        $plainSearch = trim((string) $request->string('search'));

        return $filterSearch !== '' ? $filterSearch : $plainSearch;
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

    private function handleStatusUpdate(
        Order $order,
        string $nextStatus,
        bool $isShopContext,
        ?Shop $shop = null,
        bool $fromIndex = false
    ): RedirectResponse
    {
        $normalizedStatus = strtolower(trim($nextStatus));
        $previousStatus = strtolower((string) $order->status);

        if (PaymentStatus::isPaid((string) $order->payment_status) && $normalizedStatus === OrderStatus::CANCELLED->value) {
            return redirect()
                ->back()
                ->with('error', 'Cannot cancel an order that has been paid');
        }

        if ($normalizedStatus === $previousStatus) {
            if ($fromIndex) {
                return redirect()
                    ->back()
                    ->with('success', 'Order status is already set to ' . ucfirst($normalizedStatus) . '.');
            }

            return redirect()
                ->back()
                ->with('success', 'Order status is already set to ' . ucfirst($normalizedStatus) . '.');
        }

        if (! $order->canTransitionTo($normalizedStatus) && $order->payment_provider == 'stripe') {
            $allowedTransitions = OrderStatus::allowedTransitionsFrom($previousStatus);
            $allowedTransitionsText = count($allowedTransitions) > 0
                ? implode(', ', array_map(static fn (string $status): string => ucfirst($status), $allowedTransitions))
                : 'no further transitions';

            return redirect()
                ->back()
                ->with('error', 'Invalid status transition from ' . ucfirst($previousStatus) . ' to ' . ucfirst($normalizedStatus) . '. Allowed: ' . $allowedTransitionsText . '.');
        }

        $order->update([
            'status' => $normalizedStatus,
        ]);

        $this->orderMailService->queueOrderStatusUpdated(
            (int) $order->id,
            $previousStatus,
            $normalizedStatus
        );

        if ($isShopContext && $shop) {
            if ($fromIndex) {
                return redirect()
                    ->back()
                    ->with('success', 'Order status updated successfully.');
            }

            return redirect()
                ->route('admin.shop.order.show', [AdminShopRouteId::encode($shop, Auth::user()), $order])
                ->with('success', 'Order status updated successfully.');
        }

        if ($fromIndex) {
            return redirect()
                ->back()
                ->with('success', 'Order status updated successfully.');
        }

        return redirect()
            ->route('order.show', $order)
            ->with('success', 'Order status updated successfully.');
    }

    private function downloadStatusResponse(int $statusCode, string $title, string $message): Response
    {
        return response()->view(
            'download-status',
            [
                'statusCode' => $statusCode,
                'title' => $title,
                'message' => $message,
            ],
            $statusCode
        );
    }
}
