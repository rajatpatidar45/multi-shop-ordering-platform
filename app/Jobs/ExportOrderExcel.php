<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Exports\OrderExport;
use App\Mail\ExportOrderExcelMail;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ExportOrderExcel implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $recipientEmail,
        private readonly int $requestedByUserId,
        private readonly ?int $shopId = null,
        private readonly ?string $status = null,
        private readonly ?string $dashboardFilter = null,
        private readonly ?string $search = null
    ) {
        $this->afterCommit();
    }

    public function handle(): void
    {
        $query = Order::query()
            ->with('shop')
            ->withCount('items');

        if ($this->shopId) {
            $query->where('shop_id', $this->shopId);
        }

        if ($this->status) {
            $query->where('status', $this->status);
        }

        if ($this->dashboardFilter) {
            $this->applyDashboardFilter($query, $this->dashboardFilter);
        }

        if ($this->search) {
            $this->applySearchFilter($query, $this->search);
        }

        $query
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        $rows = [];
        $sequence = 1;

        $query->chunk(1000, function ($orders) use (&$rows, &$sequence): void {
            foreach ($orders as $order) {
                $paymentProvider = strtolower(trim((string) $order->payment_provider));
                $paymentStatus = strtolower(trim((string) $order->payment_status));
                $paymentStatusLabel = match ($paymentStatus) {
                    'paid' => 'Paid',
                    'unpaid' => 'Unpaid',
                    'failed' => 'Failed',
                    'not_required', '' => 'Not required',
                    default => ucfirst($paymentStatus),
                };

                $rows[] = [
                    (string) $sequence,
                    (string) $order->order_number,
                    (string) ($order->shop?->name ?? '-'),
                    (string) $order->customer_name,
                    (string) $order->customer_email,
                    (string) ($order->customer_phone ?? ''),
                    (string) ((int) $order->items_count),
                    (string) number_format((float) $order->total_price, 2, '.', ''),
                    $paymentProvider === 'stripe' ? 'Online' : 'Offline',
                    (string) $paymentStatusLabel,
                    (string) ucfirst((string) $order->status),
                    $order->created_at ? Carbon::parse($order->created_at)->format('d-M-Y h:i A') : '',
                ];

                $sequence++;
            }
        });

        $headings = [
            '#',
            'Order Number',
            'Shop',
            'Customer Name',
            'Customer Email',
            'Customer Phone',
            'Quantity',
            'Total',
            'Order Type',
            'Payment Status',
            'Order Status',
            'Ordered At',
        ];

        $fileName = 'Order-report-' . now()->format('Y-m-d_H-i-s') . '-' . Str::lower(Str::random(8)) . '.xlsx';
        Excel::store(new OrderExport($rows, $headings), 'exports/' . $fileName, 'public');

        if (! Storage::disk('public')->exists('exports/' . $fileName)) {
            Log::warning('Order export file was not created', [
                'file_name' => $fileName,
                'requested_by' => $this->requestedByUserId,
            ]);

            return;
        }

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

        Mail::to($this->recipientEmail)->send(new ExportOrderExcelMail($downloadLink));

        Log::info('Order export email sent', [
            'file_name' => $fileName,
            'recipient_email' => $this->recipientEmail,
            'requested_by' => $this->requestedByUserId,
            'shop_id' => $this->shopId,
        ]);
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
                OrderStatus::PROCESSING->value,
            ]);

            return;
        }

        if ($dashboardFilter === 'orders_with_notes') {
            $query->whereDate('created_at', Carbon::today())
                ->whereNotNull('notes')
                ->where('notes', '!=', '');
        }
    }

    private function applySearchFilter($query, string $searchValue): void
    {
        $query->where(function ($builder) use ($searchValue): void {
            $builder->where('order_number', 'like', '%' . $searchValue . '%')
                ->orWhere('customer_name', 'like', '%' . $searchValue . '%')
                ->orWhere('customer_email', 'like', '%' . $searchValue . '%')
                ->orWhere('customer_phone', 'like', '%' . $searchValue . '%');
        });
    }
}
