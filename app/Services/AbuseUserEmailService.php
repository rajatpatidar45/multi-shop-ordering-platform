<?php

namespace App\Services;

use App\Mail\AbuseUserEmailAlertMail;
use App\Models\AbuseUserEmail;
use App\Models\Order;
use App\Models\Shop;
use App\Utils\AppSettingKeys;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class AbuseUserEmailService
{
    public function assertEmailAllowedForOrder(Shop $shop, string $email, string $paymentMode): void
    {
        if (! $this->isFeatureEnabled()) {
            return;
        }

        if (! $this->isNonStripePaymentMode($paymentMode)) {
            return;
        }

        $normalizedEmail = $this->normalizeEmail($email);
        if ($normalizedEmail === '') {
            return;
        }

        $isBlocked = AbuseUserEmail::query()
            ->where('shop_id', $shop->id)
            ->where('email', $normalizedEmail)
            ->where('is_blocked', true)
            ->exists();

        if ($isBlocked) {
            throw new RuntimeException('This email is temporarily blocked for offline ordering in this shop.');
        }
    }

    public function trackNonStripeOrder(Shop $shop, string $email): void
    {
        if (! $this->isFeatureEnabled()) {
            return;
        }

        $normalizedEmail = $this->normalizeEmail($email);
        if ($normalizedEmail === '') {
            return;
        }

        $threshold = $this->abuseThreshold();
        if ($threshold <= 0) {
            return;
        }

        $count = Order::query()
            ->where('shop_id', $shop->id)
            ->whereRaw('LOWER(customer_email) = ?', [$normalizedEmail])
            ->where(function ($query) {
                $query->whereNull('payment_provider')
                    ->orWhere('payment_provider', '!=', 'stripe');
            })
            ->count();

        if ($count <= $threshold) {
            return;
        }

        $shouldSendAlert = false;

        DB::transaction(function () use ($shop, $normalizedEmail, $count, &$shouldSendAlert) {
            $entry = AbuseUserEmail::query()
                ->where('shop_id', $shop->id)
                ->where('email', $normalizedEmail)
                ->lockForUpdate()
                ->first();

            if (! $entry) {
                $entry = new AbuseUserEmail([
                    'shop_id' => $shop->id,
                    'email' => $normalizedEmail,
                ]);
            }

            $entry->non_stripe_order_count = $count;
            $entry->last_order_at = now();
            if (! $entry->first_flagged_at) {
                $entry->first_flagged_at = now();
            }

            $shouldSendAlert = $this->shouldSendAlert($entry->last_alert_order_count ?? 0, $count);
            if ($shouldSendAlert) {
                $entry->last_alert_order_count = $count;
                $entry->last_alerted_at = now();
            }

            $entry->save();
        });

        if (! $shouldSendAlert) {
            return;
        }

        $recipient = $this->shopAdminRecipientForShop($shop);
        if (! $recipient) {
            return;
        }

        try {
            Mail::to($recipient)->send(new AbuseUserEmailAlertMail(
                $shop,
                $normalizedEmail,
                $count,
                $this->abuseThreshold()
            ));
        } catch (\Throwable $exception) {
            Log::error('Failed to send abuse user email alert.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'count' => $count,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private function shouldSendAlert(int $lastAlertOrderCount, int $currentCount): bool
    {
        if ($currentCount <= $this->abuseThreshold()) {
            return false;
        }

        return $lastAlertOrderCount <= 0;
    }

    private function isNonStripePaymentMode(string $paymentMode): bool
    {
        return strtolower(trim($paymentMode)) !== AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE;
    }

    private function abuseThreshold(): int
    {
        return max((int) config('services.order_abuse.threshold', 10), 1);
    }

    private function isFeatureEnabled(): bool
    {
        return (bool) config('services.order_abuse.enabled', true);
    }

    private function shopAdminRecipientForShop(Shop $shop): ?string
    {
        $shop->loadMissing('shopAdmin');
        $shopAdminEmail = trim((string) data_get($shop, 'shopAdmin.email', ''));
        if ($shopAdminEmail === '' || ! filter_var($shopAdminEmail, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return strtolower($shopAdminEmail);
    }
}
