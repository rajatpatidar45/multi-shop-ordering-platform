<?php

return [
    'cache' => [
        /*
        | Drivers: memory|illuminate|batch
        */
        'driver' => env('EXCEL_CACHE_DRIVER', 'illuminate'),

        'batch' => [
            'memory_limit' => (int) env('EXCEL_CACHE_BATCH_MEMORY_LIMIT', 60000),
        ],

        'illuminate' => [
            'store' => env('EXCEL_CACHE_STORE', 'file'),
        ],

        // Keep cached cell values available for long-running large exports.
        'default_ttl' => null,
    ],

    'temporary_files' => [
        'local_path' => storage_path('framework/cache/laravel-excel'),
    ],
];

