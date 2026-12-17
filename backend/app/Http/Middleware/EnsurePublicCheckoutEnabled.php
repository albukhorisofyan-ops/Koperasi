<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePublicCheckoutEnabled
{
    /**
     * Reject public checkout requests when the feature is disabled.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('koperasi.public_checkout')) {
            abort(404);
        }

        return $next($request);
    }
}
