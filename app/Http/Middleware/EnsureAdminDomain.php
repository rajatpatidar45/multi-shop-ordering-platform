<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdminDomain
{
    public function handle(Request $request, Closure $next)
    {
        if (app()->environment('local')) {
            return $next($request);
        }
        if ($request->getHost() !== config('domains.admin')) {
            abort(404);
        }

        return $next($request);
    }
}