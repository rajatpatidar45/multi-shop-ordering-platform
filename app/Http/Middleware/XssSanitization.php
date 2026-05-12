<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class XssSanitization
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->routeIs([
            'event.update.builder',
            'product.store',
            'product.update',
            'admin.shop.product.store',
            'admin.shop.product.update',
            'category.store',
            'category.update',
            'admin.shop.category.store',
            'admin.shop.category.update',
            'admin.shop.legal-page.update',
            'admin.mail-template.update-builder',
            'admin.mail-template.upload',
        ])) {
            return $next($request);
        }
        $input = $request->all();
        array_walk_recursive($input, function (&$value) {
            if (is_string($value)) {
                if ($this->containsHtml($value)) {
                    throw new HttpResponseException(response()->json([
                        'error' => 'Input contains HTML tags which are not allowed.',
                    ], 400));
                }
            }
        });

        array_walk_recursive($input, function (&$input) {
            if (is_string($input)) {
                $input = strip_tags($input); // Remove any HTML tags
            }
        });

        $request->merge($input);
        return $next($request);

    }
    private function containsHtml($value)
    {
        return preg_match('/<[^>]*>|\<\?php.*?\?>/', $value);
    }

}
