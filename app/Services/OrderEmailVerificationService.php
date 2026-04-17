<?php

namespace App\Services;

use App\Models\BlockedEmailVerification;
use App\Models\FakeEmailDomain;
use App\Models\Shop;
use App\Models\WhitelistMail;
use App\Utils\AppSettingKeys;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OrderEmailVerificationService
{
    private const TEMPORARY_EMAIL_MESSAGE = 'Temporary or disposable email addresses are not allowed.';
    private const INVALID_EMAIL_MESSAGE = 'Please enter a valid email address.';
    private const API_FAILURE_MESSAGE = 'Unable to verify email address at the moment. Please try again.';

    /**
     * @return array{normalized_email: string, is_mail_verified_failed: bool}
     */
    public function verifyForOrder(Shop $shop, string $email, string $paymentMode): array
    {
        $normalizedEmail = $this->normalizeEmail($email);
        $domain = $this->extractDomain($normalizedEmail);

        Log::info('Email verification started.', [
            'shop_id' => $shop->id,
            'email' => $normalizedEmail,
            'domain' => $domain,
            'payment_mode' => strtolower(trim($paymentMode)),
        ]);

        if ($normalizedEmail === '') {
            Log::warning('Email verification failed: empty/invalid email after normalization.', [
                'shop_id' => $shop->id,
                'raw_email' => $email,
            ]);

            throw new RuntimeException(self::INVALID_EMAIL_MESSAGE);
        }

        if ($this->isWhitelisted($normalizedEmail)) {
            Log::info('Email verification passed via whitelist.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
            ]);

            return [
                'normalized_email' => $normalizedEmail,
                'is_mail_verified_failed' => false,
            ];
        }

        if ($domain !== null && $this->isFakeDomain($domain)) {
            $this->recordBlockedEmail(
                $shop,
                $normalizedEmail,
                $domain,
                'fake_domain_table',
                'domain_in_fake_table',
                null
            );

            Log::warning('Email verification blocked by fake domain table.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
            ]);

            throw new RuntimeException(self::TEMPORARY_EMAIL_MESSAGE);
        }

        if ($this->isStripePaymentMode($paymentMode)) {
            Log::info('Email verification skipped for Stripe payment mode.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
            ]);

            return [
                'normalized_email' => $normalizedEmail,
                'is_mail_verified_failed' => false,
            ];
        }

        return $this->verifyUsingAbstractApi($shop, $normalizedEmail, $domain);
    }

    /**
     * @return array{normalized_email: string, is_mail_verified_failed: bool}
     */
    private function verifyUsingAbstractApi(Shop $shop, string $normalizedEmail, ?string $domain): array
    {
        if (! $this->isAbstractEnabled()) {
            Log::info('Email verification passed because Abstract API is disabled.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
            ]);

            return [
                'normalized_email' => $normalizedEmail,
                'is_mail_verified_failed' => false,
            ];
        }

        $apiKey = trim((string) config('services.abstract_email.api_key', ''));
        if ($apiKey === '') {
            Log::warning('Email verification cannot call Abstract API: missing API key.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
            ]);

            return $this->handleApiFailure($shop, $normalizedEmail, $domain, 'missing_api_key');
        }

        try {
            Log::info('Email verification calling Abstract API.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
                'endpoint' => $this->abstractEndpoint(),
            ]);

            $response = Http::timeout($this->abstractTimeoutSeconds())
                ->get($this->abstractEndpoint(), [
                    'api_key' => $apiKey,
                    'email' => $normalizedEmail,
                ]);
        } catch (\Throwable $exception) {
            return $this->handleApiFailure(
                $shop,
                $normalizedEmail,
                $domain,
                'request_exception',
                ['error' => $exception->getMessage()]
            );
        }

        if (! $response->successful()) {
            Log::warning('Abstract API returned non-success status.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
                'status' => $response->status(),
            ]);

            return $this->handleApiFailure(
                $shop,
                $normalizedEmail,
                $domain,
                'http_error',
                $response->json()
            );
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            Log::warning('Abstract API returned non-array payload.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
            ]);

            return $this->handleApiFailure($shop, $normalizedEmail, $domain, 'invalid_json');
        }

        if (! empty(data_get($payload, 'error'))) {
            Log::warning('Abstract API returned explicit error payload.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
                'api_error' => data_get($payload, 'error'),
            ]);

            return $this->handleApiFailure($shop, $normalizedEmail, $domain, 'api_error_payload', $payload);
        }

        $isDisposable = $this->extractBoolean($payload, 'is_disposable_email', false);
        if ($isDisposable) {
            $this->recordBlockedEmail(
                $shop,
                $normalizedEmail,
                $domain,
                'abstract_api',
                'disposable_email',
                $payload
            );

            Log::warning('Email verification blocked by Abstract API: disposable email.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
            ]);

            throw new RuntimeException(self::TEMPORARY_EMAIL_MESSAGE);
        }

        $isValidFormat = $this->extractBoolean($payload, 'is_valid_format', true);
        if (! $isValidFormat) {
            $this->recordBlockedEmail(
                $shop,
                $normalizedEmail,
                $domain,
                'abstract_api',
                'invalid_format',
                $payload
            );

            Log::warning('Email verification blocked by Abstract API: invalid format.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
            ]);

            throw new RuntimeException(self::INVALID_EMAIL_MESSAGE);
        }

        Log::info('Email verification passed by Abstract API.', [
            'shop_id' => $shop->id,
            'email' => $normalizedEmail,
            'domain' => $domain,
            'is_disposable_email' => $isDisposable,
            'is_valid_format' => $isValidFormat,
            'is_catchall_email' => $this->extractBoolean($payload, 'is_catchall_email', false),
            'is_smtp_valid' => $this->extractBoolean($payload, 'is_smtp_valid', false),
            'deliverability' => data_get($payload, 'deliverability'),
        ]);

        return [
            'normalized_email' => $normalizedEmail,
            'is_mail_verified_failed' => false,
        ];
    }

    /**
     * @param array<string, mixed>|null $context
     * @return array{normalized_email: string, is_mail_verified_failed: bool}
     */
    private function handleApiFailure(
        Shop $shop,
        string $normalizedEmail,
        ?string $domain,
        string $failureType,
        ?array $context = null
    ): array {
        if ($this->isFailOpenEnabled()) {
            Log::warning('Abstract email verification failed. Allowing order because fail_open=true.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
                'failure_type' => $failureType,
                'context' => $context,
            ]);

            return [
                'normalized_email' => $normalizedEmail,
                'is_mail_verified_failed' => true,
            ];
        }

        $this->recordBlockedEmail(
            $shop,
            $normalizedEmail,
            $domain,
            'abstract_api',
            'api_failure_' . $failureType,
            $context
        );

        Log::error('Abstract email verification failed. Blocking order because fail_open=false.', [
            'shop_id' => $shop->id,
            'email' => $normalizedEmail,
            'domain' => $domain,
            'failure_type' => $failureType,
            'context' => $context,
        ]);

        throw new RuntimeException(self::API_FAILURE_MESSAGE);
    }

    public function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private function extractDomain(string $normalizedEmail): ?string
    {
        $position = strrpos($normalizedEmail, '@');
        if ($position === false || $position === strlen($normalizedEmail) - 1) {
            return null;
        }

        $domain = ltrim(substr($normalizedEmail, $position + 1), '@');
        $domain = strtolower(trim($domain));

        return $domain !== '' ? $domain : null;
    }

    private function isWhitelisted(string $normalizedEmail): bool
    {
        return WhitelistMail::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->exists();
    }

    private function isFakeDomain(string $domain): bool
    {
        return FakeEmailDomain::query()
            ->whereRaw('LOWER(domain) = ?', [$domain])
            ->where('is_active', true)
            ->exists();
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    private function recordBlockedEmail(
        Shop $shop,
        string $email,
        ?string $domain,
        string $source,
        string $reason,
        ?array $payload
    ): void {
        try {
            BlockedEmailVerification::query()->create([
                'shop_id' => $shop->id,
                'email' => $email,
                'domain' => $domain,
                'source' => $source,
                'reason' => $reason,
                'response_payload' => $payload,
            ]);
        } catch (\Throwable $exception) {
            Log::warning('Unable to store blocked email verification record.', [
                'shop_id' => $shop->id,
                'email' => $email,
                'domain' => $domain,
                'source' => $source,
                'reason' => $reason,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function extractBoolean(array $payload, string $key, bool $default): bool
    {
        $value = data_get($payload, $key . '.value', null);
        if ($value === null) {
            $value = data_get($payload, $key, null);
        }

        if ($value === null) {
            return $default;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return ((int) $value) === 1;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));
            if (in_array($normalized, ['1', 'true', 'yes', 'y'], true)) {
                return true;
            }
            if (in_array($normalized, ['0', 'false', 'no', 'n'], true)) {
                return false;
            }
        }

        return $default;
    }

    private function isAbstractEnabled(): bool
    {
        return (bool) config('services.abstract_email.enabled', true);
    }

    private function isFailOpenEnabled(): bool
    {
        return (bool) config('services.abstract_email.fail_open', true);
    }

    private function abstractEndpoint(): string
    {
        return (string) config('services.abstract_email.endpoint', 'https://emailvalidation.abstractapi.com/v1/');
    }

    private function abstractTimeoutSeconds(): int
    {
        $timeout = (int) config('services.abstract_email.timeout', 8);

        return max(2, min(30, $timeout));
    }

    private function isStripePaymentMode(string $paymentMode): bool
    {
        return strtolower(trim($paymentMode)) === AppSettingKeys::SHOP_PAYMENT_MODE_STRIPE;
    }
}
