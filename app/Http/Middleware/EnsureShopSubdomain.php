<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureShopSubdomain
{
    public function handle(Request $request, Closure $next)
    {
        if (app()->environment('local')) {
            return $next($request);
        }
        $host = $request->getHost();

        if ($host === config('domains.base')) {
            abort(404);
        }

        if (! str_ends_with($host, '.' . config('domains.base'))) {
            abort(404);
        }

        return $next($request);
    }
}