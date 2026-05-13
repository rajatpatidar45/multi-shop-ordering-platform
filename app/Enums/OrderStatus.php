<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case READY = 'ready';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases()
        );
    }

    public static function default(): string
    {
        return self::PENDING->value;
    }

    public static function labels(): array
    {
        return [
            self::PENDING->value => 'Pending',
            self::CONFIRMED->value => 'Confirmed',
            self::READY->value => 'Ready',
            self::COMPLETED->value => 'Completed',
            self::CANCELLED->value => 'Cancelled',
        ];
    }

    public static function isValid(string $status): bool
    {
        return in_array(strtolower(trim($status)), self::values(), true);
    }

    public static function canTransition(string $fromStatus, string $toStatus): bool
    {
        $from = self::normalizeForTransition($fromStatus);
        $to = self::normalizeForTransition($toStatus);

        if ($from === null || $to === null) {
            return false;
        }

        if ($from === $to) {
            return true;
        }

        $transitions = [
            self::PENDING->value => [self::CONFIRMED->value, self::CANCELLED->value],
            self::CONFIRMED->value => [self::READY->value, self::CANCELLED->value],
            self::READY->value => [self::COMPLETED->value, self::CANCELLED->value],
            self::COMPLETED->value => [],
            self::CANCELLED->value => [],
        ];

        if (! isset($transitions[$from])) {
            return false;
        }

        return in_array($to, $transitions[$from], true);
    }

    public static function allowedTransitionsFrom(string $fromStatus): array
    {
        $from = self::normalizeForTransition($fromStatus);

        if ($from === null) {
            return [];
        }

        return match ($from) {
            self::PENDING->value => [self::CONFIRMED->value, self::CANCELLED->value],
            self::CONFIRMED->value => [self::READY->value, self::CANCELLED->value],
            self::READY->value => [self::COMPLETED->value, self::CANCELLED->value],
            default => [],
        };
    }

    private static function normalizeForTransition(string $status): ?string
    {
        $normalizedStatus = strtolower(trim($status));

        if (in_array($normalizedStatus, self::values(), true)) {
            return $normalizedStatus;
        }

        return match ($normalizedStatus) {
            'new' => self::PENDING->value,
            'preparing', 'processing' => self::READY->value,
            default => null,
        };
    }
}
