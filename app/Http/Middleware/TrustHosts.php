<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustHosts as Middleware;

class TrustHosts extends Middleware
{
    public function hosts(): array
    {
        $raw = (string) env('TRUSTED_BASE_DOMAINS', 'nubestellen.be');

        $domains = array_values(array_filter(array_map(
            static fn (string $value): string => strtolower(trim($value)),
            explode(',', $raw)
        )));

        $patterns = [];

        foreach ($domains as $domain) {
            $quoted = preg_quote($domain, '/');
            $patterns[] = '^' . $quoted . '$';
            $patterns[] = '^([a-z0-9-]+)\.' . $quoted . '$';
        }

        if (app()->environment('local')) {
            $patterns[] = '^localhost$';
            $patterns[] = '^127\.0\.0\.1$';
            $patterns[] = '^::1$';
            $patterns[] = '^\[::1\]$';
        }

        return array_values(array_unique($patterns));
    }
}
