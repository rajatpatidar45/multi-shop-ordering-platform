<?php

namespace App\Services;

use App\Models\BlockedMail;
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
    private const API_FAILURE_MESSAGE = 'Unable to verify email address at the moment. Please try again.';
    private const VALIDATION_MESSAGE_DISPOSABLE_KEY = 'abstract_email.disposable';
    private const VALIDATION_MESSAGE_INVALID_FORMAT_KEY = 'abstract_email.invalid_format';
    private const VALIDATION_MESSAGE_RISKY_KEY = 'abstract_email.risky';
    private const VALIDATION_MESSAGE_BLOCKED_MAIL_ABUSE_KEY = 'abstract_email.blocked_mail_abuse';
    private const BLOCKED_MAIL_REASONS_TO_PERSIST = [
        'disposable_email',
        'invalid_format',
        'catchall_email',
        'risky_email',
    ];

    public function __construct(
        private readonly ValidationMessageService $validationMessageService
    ) {
    }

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

            throw new RuntimeException($this->invalidFormatEmailMessage($shop));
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

        if ($this->isBlockedMail($shop, $normalizedEmail)) {
            $this->recordBlockedEmail(
                $shop,
                $normalizedEmail,
                $domain,
                'blocked_mail_table',
                'email_in_blocked_mail_table',
                null
            );

            Log::warning('Email verification blocked by blocked mail table.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
            ]);

            throw new RuntimeException($this->blockedMailAbuseMessage($shop));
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

            throw new RuntimeException($this->temporaryEmailMessage($shop));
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
            Log::info('response from Abstract API received.', [
                'response_status' => $response->status(),
                'response_body' => $response->body(),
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

        $isDisposable = $this->extractBooleanFromPaths($payload, [
            'is_disposable_email',
            'is_disposable',
            'email_quality.is_disposable',
        ], false);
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

            throw new RuntimeException($this->temporaryEmailMessage($shop));
        }

        $isValidFormat = $this->extractBooleanFromPaths($payload, [
            'is_valid_format',
            'is_format_valid',
            'email_deliverability.is_format_valid',
        ], true);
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

            throw new RuntimeException($this->invalidFormatEmailMessage($shop));
        }

        $isCatchall = $this->extractBooleanFromPaths($payload, [
            'is_catchall_email',
            'is_catchall',
            'email_quality.is_catchall',
        ], false);
        if ($isCatchall) {
            $this->recordBlockedEmail(
                $shop,
                $normalizedEmail,
                $domain,
                'abstract_api',
                'catchall_email',
                $payload
            );

            Log::warning('Email verification blocked by Abstract API: catch-all email.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
            ]);

            throw new RuntimeException($this->temporaryEmailMessage($shop));
        }

        $deliverability = strtoupper($this->extractStringFromPaths($payload, [
            'deliverability',
            'status',
            'email_deliverability.status',
        ]) ?? '');
        $status = strtoupper($this->extractStringFromPaths($payload, [
            'status_detail',
            'email_deliverability.status_detail',
            'email_risk.address_risk_status',
        ]) ?? '');
        $qualityScore = $this->extractFloatFromPaths($payload, [
            'quality_score',
            'email_quality.score',
        ]);
        $isSmtpValid = $this->extractBooleanFromPaths($payload, [
            'is_smtp_valid',
            'email_deliverability.is_smtp_valid',
        ], true);
        $isMxFound = $this->extractBooleanFromPaths($payload, [
            'is_mx_found',
            'email_deliverability.is_mx_valid',
        ], true);
        $riskySignals = [];

        if ($deliverability === 'UNDELIVERABLE') {
            $riskySignals[] = 'deliverability_undeliverable';
        }
        if ($deliverability === 'RISKY') {
            $riskySignals[] = 'deliverability_risky';
        }
        if ($status === 'UNDELIVERABLE') {
            $riskySignals[] = 'status_undeliverable';
        }
        if ($status === 'RISKY') {
            $riskySignals[] = 'status_risky';
        }
        if ($qualityScore !== null && $qualityScore < 0.5) {
            $riskySignals[] = 'quality_score_below_0_5';
        }
        if (! $isSmtpValid) {
            $riskySignals[] = 'smtp_invalid';
        }
        if (! $isMxFound) {
            $riskySignals[] = 'mx_not_found';
        }

        if (count($riskySignals) >= 4) {
            $blockedPayload = $payload;
            $blockedPayload['_risk_assessment'] = [
                'risky_count' => count($riskySignals),
                'signals' => $riskySignals,
                'deliverability' => $deliverability === '' ? null : $deliverability,
                'status' => $status === '' ? null : $status,
                'quality_score' => $qualityScore,
                'is_smtp_valid' => $isSmtpValid,
                'is_mx_found' => $isMxFound,
            ];

            $this->recordBlockedEmail(
                $shop,
                $normalizedEmail,
                $domain,
                'abstract_api',
                'risky_email',
                $blockedPayload
            );

            Log::warning('Email verification blocked by Abstract API: risky email.', [
                'shop_id' => $shop->id,
                'email' => $normalizedEmail,
                'domain' => $domain,
                'risky_count' => count($riskySignals),
                'risky_signals' => $riskySignals,
            ]);

            throw new RuntimeException($this->riskyEmailMessage($shop));
        }

        Log::info('Email verification passed by Abstract API.', [
            'shop_id' => $shop->id,
            'email' => $normalizedEmail,
            'domain' => $domain,
            'is_disposable_email' => $isDisposable,
            'is_valid_format' => $isValidFormat,
            'is_catchall_email' => $isCatchall,
            'is_smtp_valid' => $isSmtpValid,
            'is_mx_found' => $isMxFound,
            'deliverability' => $deliverability === '' ? null : $deliverability,
            'status' => $status === '' ? null : $status,
            'quality_score' => $qualityScore,
            'risky_count' => count($riskySignals),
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

    private function isBlockedMail(Shop $shop, string $normalizedEmail): bool
    {
        return BlockedMail::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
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
            if ($this->shouldPersistToBlockedMails($source, $reason)) {
                BlockedMail::query()->updateOrCreate(
                    [
                        'shop_id' => $shop->id,
                        'email' => $email,
                    ],
                    [
                        'is_active' => true,
                    ]
                );
            }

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

    private function shouldPersistToBlockedMails(string $source, string $reason): bool
    {
        return $source === 'abstract_api'
            && in_array($reason, self::BLOCKED_MAIL_REASONS_TO_PERSIST, true);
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

    /**
     * @param array<string, mixed> $payload
     */
    private function extractString(array $payload, string $key): ?string
    {
        $value = data_get($payload, $key . '.value', null);
        if ($value === null) {
            $value = data_get($payload, $key, null);
        }

        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $normalized = trim($value);

            return $normalized === '' ? null : $normalized;
        }

        if (is_scalar($value)) {
            $normalized = trim((string) $value);

            return $normalized === '' ? null : $normalized;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function extractFloat(array $payload, string $key): ?float
    {
        $value = data_get($payload, $key . '.value', null);
        if ($value === null) {
            $value = data_get($payload, $key, null);
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (is_string($value)) {
            $normalized = trim($value);
            if ($normalized !== '' && is_numeric($normalized)) {
                return (float) $normalized;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<int, string> $keys
     */
    private function extractBooleanFromPaths(array $payload, array $keys, bool $default): bool
    {
        foreach ($keys as $key) {
            $value = $this->extractRawPayloadValue($payload, $key);
            $parsed = $this->parseBooleanValue($value);

            if ($parsed !== null) {
                return $parsed;
            }
        }

        return $default;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<int, string> $keys
     */
    private function extractStringFromPaths(array $payload, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = $this->extractRawPayloadValue($payload, $key);
            $parsed = $this->parseStringValue($value);

            if ($parsed !== null) {
                return $parsed;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<int, string> $keys
     */
    private function extractFloatFromPaths(array $payload, array $keys): ?float
    {
        foreach ($keys as $key) {
            $value = $this->extractRawPayloadValue($payload, $key);
            $parsed = $this->parseFloatValue($value);

            if ($parsed !== null) {
                return $parsed;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function extractRawPayloadValue(array $payload, string $key): mixed
    {
        $sentinel = new \stdClass();

        $value = data_get($payload, $key . '.value', $sentinel);
        if ($value !== $sentinel) {
            return $value;
        }

        $value = data_get($payload, $key, $sentinel);

        return $value === $sentinel ? null : $value;
    }

    private function parseBooleanValue(mixed $value): ?bool
    {
        if ($value === null) {
            return null;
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

        return null;
    }

    private function parseStringValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            $normalized = trim($value);

            return $normalized === '' ? null : $normalized;
        }

        if (is_scalar($value)) {
            $normalized = trim((string) $value);

            return $normalized === '' ? null : $normalized;
        }

        return null;
    }

    private function parseFloatValue(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (is_string($value)) {
            $normalized = trim($value);

            if ($normalized !== '' && is_numeric($normalized)) {
                return (float) $normalized;
            }
        }

        return null;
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

    private function temporaryEmailMessage(Shop $shop): string
    {
        return $this->resolveValidationMessage(
            self::VALIDATION_MESSAGE_DISPOSABLE_KEY,
            $this->resolveShopMessage(
                $shop,
                AppSettingKeys::EMAIL_VERIFICATION_DISPOSABLE_MESSAGE,
                AppSettingKeys::DEFAULT_EMAIL_VERIFICATION_DISPOSABLE_MESSAGE
            )
        );
    }

    private function invalidFormatEmailMessage(Shop $shop): string
    {
        return $this->resolveValidationMessage(
            self::VALIDATION_MESSAGE_INVALID_FORMAT_KEY,
            $this->resolveShopMessage(
                $shop,
                AppSettingKeys::EMAIL_VERIFICATION_INVALID_FORMAT_MESSAGE,
                AppSettingKeys::DEFAULT_EMAIL_VERIFICATION_INVALID_FORMAT_MESSAGE
            )
        );
    }

    private function riskyEmailMessage(Shop $shop): string
    {
        return $this->resolveValidationMessage(
            self::VALIDATION_MESSAGE_RISKY_KEY,
            $this->resolveShopMessage(
                $shop,
                AppSettingKeys::EMAIL_VERIFICATION_RISKY_MESSAGE,
                AppSettingKeys::DEFAULT_EMAIL_VERIFICATION_RISKY_MESSAGE
            )
        );
    }

    private function blockedMailAbuseMessage(Shop $shop): string
    {
        return $this->resolveValidationMessage(
            self::VALIDATION_MESSAGE_BLOCKED_MAIL_ABUSE_KEY,
            'Dit e-mailadres is geblokkeerd wegens herhaald misbruik van ons bestelsysteem. Gebruik een geldig e-mailadres of neem contact op met de winkel.'
        );
    }

    private function resolveValidationMessage(string $fieldRule, string $fallback): string
    {
        $message = trim((string) $this->validationMessageService->getFieldRuleMessage($fieldRule));

        return $message !== '' ? $message : $fallback;
    }

    private function resolveShopMessage(Shop $shop, string $key, string $fallback): string
    {
        $message = trim((string) $shop->appSettingValue($key, $fallback));

        return $message !== '' ? $message : $fallback;
    }

}
