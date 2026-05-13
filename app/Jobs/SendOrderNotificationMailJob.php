<?php

namespace App\Jobs;

use App\Services\OrderMailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendOrderNotificationMailJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $orderId,
        private readonly string $eventType,
        private readonly ?string $oldStatus = null,
        private readonly ?string $newStatus = null
    ) {
        $this->afterCommit();
    }

    public function handle(OrderMailService $orderMailService): void
    {
        Log::info('Processing SendOrderNotificationMailJob', [
            'order_id' => $this->orderId,
            'event_type' => $this->eventType,
            'old_status' => $this->oldStatus,
            'new_status' => $this->newStatus,
        ]);

        $orderMailService->send(
            $this->orderId,
            $this->eventType,
            $this->oldStatus,
            $this->newStatus
        );
    }
}
