<?php

namespace App;

use App\Models\Shop;
use App\Models\User;
use App\Utils\Constants;

class AdminShopRouteId
{
    public static function encode(Shop|int|null $shop, ?User $user = null): string|int|null
    {
        if ($shop === null) {
            return null;
        }

        $shopId = $shop instanceof Shop ? (int) $shop->id : (int) $shop;

        if (! config('admin.encrypt_shop_context_ids')) {
            return $shopId;
        }

        if (($user?->role ?? null) !== Constants::USER_TYPE_SHOP_ADMIN) {
            return $shopId;
        }

        $payload = strtoupper(base_convert((string) ($shopId ^ self::mask()), 10, 36));
        $signature = substr(hash_hmac('sha256', $payload, self::secret()), 0, 8);

        return $payload . '-' . $signature;
    }

    public static function forRoute(Shop|int|null $shop, ?User $user = null): string|int|null
    {
        return self::encode($shop, $user);
    }

    public static function decode(string|int|null $value, string $message = 'Invalid shop id.'): int
    {
        if (is_numeric($value)) {
            return (int) $value;
        }

        if (! config('admin.encrypt_shop_context_ids')) {
            throw new \RuntimeException($message);
        }

        if (! is_string($value) || ! str_contains($value, '-')) {
            throw new \RuntimeException($message);
        }

        [$payload, $signature] = explode('-', $value, 2);
        $expectedSignature = substr(hash_hmac('sha256', $payload, self::secret()), 0, 8);

        if (! hash_equals($expectedSignature, $signature)) {
            throw new \RuntimeException($message);
        }

        $decoded = base_convert(strtolower($payload), 36, 10);

        if (! is_numeric($decoded)) {
            throw new \RuntimeException($message);
        }

        return ((int) $decoded) ^ self::mask();
    }

    private static function mask(): int
    {
        return abs(crc32(self::secret()));
    }

    private static function secret(): string
    {
        return (string) config('app.key');
    }
}
