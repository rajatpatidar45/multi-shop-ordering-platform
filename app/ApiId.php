<?php

namespace App;

use RuntimeException;

class ApiId
{
    public static function encode(int $id): string|int
    {
        return config('api.encrypt_ids') ? encrypt($id) : $id;
    }

    public static function decode(string|int|null $value, string $message = 'Invalid id.'): int
    {
        if (! config('api.encrypt_ids')) {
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
