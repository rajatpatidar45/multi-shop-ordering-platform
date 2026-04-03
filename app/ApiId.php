<?php

namespace App;

use RuntimeException;

class ApiId
{
    public static function encode(int $id): string|int
    {
        return self::encodeUsing((bool) config('api.encrypt_ids'), $id);
    }

    public static function decode(string|int|null $value, string $message = 'Invalid id.'): int
    {
        return self::decodeUsing((bool) config('api.encrypt_ids'), $value, $message);
    }

    public static function encodeUsing(bool $shouldEncrypt, int $id): string|int
    {
        return $shouldEncrypt ? encrypt($id) : $id;
    }

    public static function decodeUsing(bool $shouldEncrypt, string|int|null $value, string $message = 'Invalid id.'): int
    {
        if (! $shouldEncrypt) {
            if (! is_numeric($value)) {
                throw new RuntimeException($message);
            }

            return (int) $value;
        }

        try {
            return (int) decrypt($value);
        } catch (\Throwable) {
            throw new RuntimeException($message);
        }
    }
}
