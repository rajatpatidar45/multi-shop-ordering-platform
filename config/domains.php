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

$parseSubdomainShopIds = static function (?string $value): array {
    $raw = trim((string) $value);
    if ($raw === '') {
        return [];
    }

    $pairs = preg_split('/\s*,\s*/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $map = [];

    foreach ($pairs as $pair) {
        [$subdomain, $shopId] = array_pad(explode(':', $pair, 2), 2, null);
        $subdomain = strtolower(trim((string) $subdomain));
        $shopId = (int) trim((string) $shopId);

        if ($subdomain === '' || $shopId <= 0) {
            continue;
        }

        $map[$subdomain] = $shopId;
    }

    return $map;
};

return [
    'admin' => $normalizeDomainHost(env('ADMIN_DOMAIN', 'nubestellen.be'), 'nubestellen.be'),
    'base' => $normalizeDomainHost(env('BASE_DOMAIN', 'nubestellen.be'), 'nubestellen.be'),
    'shop_subdomain_ids' => $parseSubdomainShopIds(env('SHOP_SUBDOMAIN_SHOP_IDS', '')),
];
