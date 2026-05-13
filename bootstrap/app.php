<?php

use App\Http\Middleware\ResolveShop;
use App\Http\Middleware\EnsureAdminShopContext;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\XssSanitization;
use App\Http\Middleware\EnsureAdminDomain;
use App\Http\Middleware\EnsureShopSubdomain;
use App\Console\Commands\SyncPendingStripePayments;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use App\Http\Middleware\TrustHosts;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        SyncPendingStripePayments::class,
    ])
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('payments:sync-pending-stripe')->everyFiveMinutes();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'resolve.shop' => ResolveShop::class,
            'admin.shop.context' => EnsureAdminShopContext::class,
            'super.admin' => EnsureSuperAdmin::class,
            'XssSanitizer' => XssSanitization::class,
            'admin.domain' => EnsureAdminDomain::class,
            'shop.subdomain' => EnsureShopSubdomain::class
        ]);

         $middleware->append(TrustHosts::class);
    })
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }
        return response()->json([
            'success' => false,
            'message' => 'Too many requests. Please try again later.',
            'data' => null,
            'errors' => [
                'rate_limit' => ['Too many requests. Please try again later.'],
                'type' => 'RATE_LIMIT',
            ],
        ], 429);
    });
})->create();
