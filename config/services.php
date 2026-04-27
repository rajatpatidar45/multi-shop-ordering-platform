<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'stripe' => [
        'checkout_expires_minutes' => env('STRIPE_CHECKOUT_EXPIRES_MINUTES', 30),
        'checkout_recreate_cooldown_seconds' => env('STRIPE_CHECKOUT_RECREATE_COOLDOWN_SECONDS', 30),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'webhook_replay_ttl_seconds' => env('STRIPE_WEBHOOK_REPLAY_TTL_SECONDS', 86400),
        'redirect_allowed_hosts' => array_values(array_filter(array_map(
            static fn ($host) => trim((string) $host),
            explode(',', (string) env('STRIPE_REDIRECT_ALLOWED_HOSTS', ''))
        ))),
    ],

    'turnstile' => [
        'enabled' => env('TURNSTILE_ENABLED', false),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'order_abuse' => [
        'threshold' => env('ORDER_ABUSE_THRESHOLD', 10),
        'enabled' => env('ORDER_ABUSE_ENABLED', env('ORDER_ABUSE_ALERT_ENABLED', true)),
    ],

    'order' => [
        'create_idempotency_seconds' => env('ORDER_CREATE_IDEMPOTENCY_SECONDS', 15),
    ],

    'abstract_email' => [
        'enabled' => env('ABSTRACT_EMAIL_ENABLED', true),
        'api_key' => env('ABSTRACT_EMAIL_API_KEY'),
        'endpoint' => env('ABSTRACT_EMAIL_ENDPOINT', 'https://emailvalidation.abstractapi.com/v1/'),
        'timeout' => env('ABSTRACT_EMAIL_TIMEOUT', 8),
        'fail_open' => env('ABSTRACT_EMAIL_FAIL_OPEN', true),
    ],

];
