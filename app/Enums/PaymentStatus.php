<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case PENDING = 'pending';
    case UNPAID = 'unpaid';
    case PAID = 'paid';
    case EXPIRED = 'expired';
    case FAILED = 'failed';
    case CANCELLED = 'cancelled';
    case NOT_REQUIRED = 'not_required';

    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases()
        );
    }

    public static function normalize(?string $status): ?string
    {
        $normalized = strtolower(trim((string) $status));
        if ($normalized === '') {
            return null;
        }

        return in_array($normalized, self::values(), true) ? $normalized : null;
    }

    public static function isPaid(?string $status): bool
    {
        return self::normalize($status) === self::PAID->value;
    }

    public static function requiresVerification(?string $status): bool
    {
        $normalized = self::normalize($status);

        return in_array($normalized, [self::PENDING->value, self::UNPAID->value], true);
    }
}
