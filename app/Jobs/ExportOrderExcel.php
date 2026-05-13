<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\ExportOrderExcelMail;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Style\Style;
use Rap2hpoutre\FastExcel\FastExcel;
use Throwable;

class ExportOrderExcel implements ShouldQueue
{
    use Queueable;

    /**
     * Large Excel exports can run for a long time on big datasets.
     */
    public int $timeout = 7200;

    public function __construct(
        private readonly string $recipientEmail,
        private readonly int $requestedByUserId,
        private readonly ?int $shopId = null,
        private readonly ?string $status = null,
        private readonly ?string $dashboardFilter = null,
        private readonly ?string $search = null,
        private readonly ?string $fromDate = null,
        private readonly ?string $toDate = null
    ) {
        $this->afterCommit();
    }

    public function handle(): void
    {
        $query = Order::query()
            ->select([
                'orders.id',
                'orders.order_number',
                'orders.shop_id',
                'shops.name as shop_name',
                'orders.customer_name',
                'orders.customer_email',
                'orders.customer_phone',
                'orders.total_price',
                'orders.status',
                'orders.payment_provider',
                'orders.payment_status',
                'orders.created_at',
            ])
            ->leftJoin('shops', 'shops.id', '=', 'orders.shop_id')
            ->whereNull('orders.deleted_at')
            ->withCount('items');

        if ($this->shopId) {
            $query->where('orders.shop_id', $this->shopId);
        }

        if ($this->status) {
            $query->where('orders.status', $this->status);
        }

        if ($this->dashboardFilter) {
            $this->applyDashboardFilter($query, $this->dashboardFilter);
        }

        if ($this->search) {
            $this->applySearchFilter($query, $this->search);
        }

        if ($this->fromDate) {
            $query->whereDate('orders.created_at', '>=', $this->fromDate);
        }

        if ($this->toDate) {
            $query->whereDate('orders.created_at', '<=', $this->toDate);
        }

        if ((clone $query)->count() === 0) {
            Log::info('Order export skipped because no matching rows were found', [
                'requested_by' => $this->requestedByUserId,
                'shop_id' => $this->shopId,
                'from_date' => $this->fromDate,
                'to_date' => $this->toDate,
            ]);

            return;
        }

        $query->orderBy('orders.id');

        $fileName = 'Order-report-' . now()->format('Y-m-d_H-i-s') . '-' . Str::lower(Str::random(8)) . '.xlsx';
        $filePath = 'exports/' . $fileName;
        $publicDisk = Storage::disk('public');
        $publicDisk->makeDirectory('exports');

        try {
            $rows = $this->rowGenerator($query);
            $headerStyle = (new Style())
                ->setFontBold()
                ->setShouldWrapText();

            (new FastExcel($rows))
                ->headerStyle($headerStyle)
                ->export($publicDisk->path($filePath));
        } catch (Throwable $exception) {
            Log::error('Order export file creation failed', [
                'file_name' => $fileName,
                'requested_by' => $this->requestedByUserId,
                'message' => $exception->getMessage(),
            ]);

            return;
        }

        if (! $publicDisk->exists($filePath)) {
            Log::warning('Order export file was not created', [
                'file_name' => $fileName,
                'requested_by' => $this->requestedByUserId,
            ]);

            return;
        }

        $userName = User::query()->whereKey($this->requestedByUserId)->value('name') ?? '';
        $relativeSignedPath = URL::temporarySignedRoute(
            'download.excel',
            now()->addHours(24),
            ['fileName' => $fileName],
            false
        );

        $baseUrl = rtrim((string) config('app.url'), '/');
        if (app()->environment('local')) {
            $baseUrl = preg_replace('/^https:/i', 'http:', $baseUrl) ?: $baseUrl;
        }
        $downloadLink = $baseUrl . $relativeSignedPath;

        Mail::to($this->recipientEmail)->send(new ExportOrderExcelMail($downloadLink, $userName));

        Log::info('Order export email sent', [
            'file_name' => $fileName,
            'recipient_email' => $this->recipientEmail,
            'requested_by' => $this->requestedByUserId,
            'shop_id' => $this->shopId,
            'from_date' => $this->fromDate,
            'to_date' => $this->toDate,
        ]);
    }

    private function applyDashboardFilter($query, string $dashboardFilter): void
    {
        if ($dashboardFilter === 'orders_today') {
            $query->whereDate('orders.created_at', Carbon::today());

            return;
        }

        if ($dashboardFilter === 'pending_pickup') {
            $query->whereIn('orders.status', [
                OrderStatus::PENDING->value,
                OrderStatus::CONFIRMED->value,
                OrderStatus::READY->value,
            ]);

            return;
        }

        if ($dashboardFilter === 'orders_with_notes') {
            $query->whereDate('orders.created_at', Carbon::today())
                ->whereNotNull('orders.notes')
                ->where('orders.notes', '!=', '');
        }
    }

    private function applySearchFilter($query, string $searchValue): void
    {
        $query->where(function ($builder) use ($searchValue): void {
            $builder->where('orders.order_number', 'like', '%' . $searchValue . '%')
                ->orWhere('orders.customer_name', 'like', '%' . $searchValue . '%')
                ->orWhere('orders.customer_email', 'like', '%' . $searchValue . '%')
                ->orWhere('orders.customer_phone', 'like', '%' . $searchValue . '%');
        });
    }

    private function rowGenerator($query): \Generator
    {
        $sequence = 0;

        foreach ($query->lazyById(5000, 'orders.id', 'id') as $order) {
            $sequence++;
            $paymentProvider = strtolower(trim((string) $order->payment_provider));
            $paymentStatus = PaymentStatus::normalize((string) $order->payment_status) ?? PaymentStatus::UNPAID->value;
            $paymentStatusLabel = match ($paymentStatus) {
                PaymentStatus::PAID->value => 'Paid',
                PaymentStatus::UNPAID->value => 'Unpaid',
                PaymentStatus::FAILED->value => 'Failed',
                PaymentStatus::NOT_REQUIRED->value, '' => 'Not required',
                default => ucfirst($paymentStatus),
            };

            yield [
                '#' => (string) $sequence,
                'Order Number' => (string) $order->order_number,
                'Shop' => (string) ($order->shop_name ?? '-'),
                'Customer Name' => (string) $order->customer_name,
                'Customer Email' => (string) $order->customer_email,
                'Customer Phone' => (string) ($order->customer_phone ?? ''),
                'Quantity' => (string) ((int) $order->items_count),
                'Total' => (string) number_format((float) $order->total_price, 2, '.', ''),
                'Order Type' => $paymentProvider === 'stripe' ? 'Online' : 'Offline',
                'Payment Status' => (string) $paymentStatusLabel,
                'Order Status' => (string) ucfirst((string) $order->status),
                'Ordered At' => (string) ($order->created_at?->format('Y-m-d H:i:s') ?? ''),
            ];
        }
    }
}
