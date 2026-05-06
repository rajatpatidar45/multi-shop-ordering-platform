<?php

namespace App\Console\Commands;

use App\Jobs\SyncPendingStripePaymentJob;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class SyncPendingStripePayments extends Command
{
    protected $signature = 'payments:sync-pending-stripe
        {--minutes=5 : Minimum age (in minutes) before checking unpaid Stripe orders}
        {--limit=200 : Maximum number of orders to process in one run}
        {--shop-id= : Optional shop id to process only one shop}
        {--queue=sync-payments-status : Queue name for dispatched jobs}';

    protected $description = 'Sync unpaid Stripe orders with Stripe and update payment_status.';

    public function handle(): int
    {
        $minutes = max(1, (int) $this->option('minutes'));
        $limit = max(1, (int) $this->option('limit'));
        $shopIdOption = $this->option('shop-id');
        $shopId = $shopIdOption !== null && $shopIdOption !== '' ? (int) $shopIdOption : null;
        $queue = trim((string) $this->option('queue')) ?: 'sync-payments-status';
        $threshold = Carbon::now()->subMinutes($minutes);
        $thresholdIso = $threshold->toIso8601String();

        Log::channel('sync-pending-stripe')->info('Stripe pending payment sync started.', [
            'minutes' => $minutes,
            'limit' => $limit,
            'shop_id' => $shopId,
            'queue' => $queue,
            'threshold' => $thresholdIso,
        ]);

        $query = Order::query()
            ->with('shop')
            ->where('payment_provider', 'stripe')
            ->where('payment_status', PaymentStatus::UNPAID->value)
            ->whereNotNull('payment_reference')
            ->where('created_at', '<=', $threshold)
            ->orderBy('id');

        if ($shopId !== null) {
            $query->where('shop_id', $shopId);
        }

        $orders = $query->limit($limit)->get();
        $eligibleCount = $orders->count();

        Log::channel('sync-pending-stripe')->info('Stripe pending payment sync fetched eligible orders.', [
            'minutes' => $minutes,
            'limit' => $limit,
            'shop_id' => $shopId,
            'threshold' => $thresholdIso,
            'eligible_count' => $eligibleCount,
        ]);

        if ($orders->isEmpty()) {
            $this->info('No unpaid Stripe orders eligible for sync.');
            Log::channel('sync-pending-stripe')->info('Stripe pending payment sync finished with no eligible orders.');
            return self::SUCCESS;
        }

        foreach ($orders as $order) {
            SyncPendingStripePaymentJob::dispatch((int) $order->id)->onQueue($queue);
        }

        $this->info("Dispatched {$eligibleCount} Stripe sync jobs on queue '{$queue}'.");
        Log::channel('sync-pending-stripe')->info('Stripe pending payment sync jobs dispatched.', [
            'dispatched' => $eligibleCount,
            'queue' => $queue,
        ]);

        return self::SUCCESS;
    }
}
