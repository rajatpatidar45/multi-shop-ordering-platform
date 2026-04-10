<?php

namespace App\Http\Middleware;

use App\Utils\Constants;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user && $user->role === Constants::USER_TYPE_SUPER_ADMIN,
            403,
            'Only super admin can access this page.'
        );

        return $next($request);
    }
}

