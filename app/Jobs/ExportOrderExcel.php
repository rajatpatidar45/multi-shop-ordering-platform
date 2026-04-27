<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Exports\OrderExport;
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
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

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

        if ($this->fromDate) {
            $query->whereDate('created_at', '>=', $this->fromDate);
        }

        if ($this->toDate) {
            $query->whereDate('created_at', '<=', $this->toDate);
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

        $query
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        $fileName = 'Order-report-' . now()->format('Y-m-d_H-i-s') . '-' . Str::lower(Str::random(8)) . '.xlsx';
        $filePath = 'exports/' . $fileName;
        $publicDisk = Storage::disk('public');
        $publicDisk->makeDirectory('exports');

        try {
            Excel::store(new OrderExport($query), $filePath, 'public', ExcelFormat::XLSX);
        } catch (\Throwable $exception) {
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
