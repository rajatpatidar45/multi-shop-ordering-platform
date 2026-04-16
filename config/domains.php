<?php

$normalizeDomainHost = static function (?string $value, string $default): string {
    $candidate = trim((string) $value);
    if ($candidate === '') {
        $candidate = $default;
    }

    $host = parse_url($candidate, PHP_URL_HOST);
    if (! is_string($host) || trim($host) === '') {
        $host = parse_url('//' . ltrim($candidate, '/'), PHP_URL_HOST);
    }

    if (! is_string($host) || trim($host) === '') {
        $host = $candidate;
    }

    return strtolower(trim($host));
};

return [
    'admin' => $normalizeDomainHost(env('ADMIN_DOMAIN', 'nubestellen.be'), 'nubestellen.be'),
    'base' => $normalizeDomainHost(env('BASE_DOMAIN', 'nubestellen.be'), 'nubestellen.be'),
];
