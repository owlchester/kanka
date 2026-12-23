<?php

namespace App\Http\Middleware;

use App\Facades\Domain;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceCustomDomain
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Domain::isCustom()) {
            return $next($request);
        }

        if (! Domain::isAllowedCustomDomainInboundRoute($request->route())) {
            abort(404);
        }

        Auth::shouldUse('guest');
        $request->setUserResolver(fn () => null);

        return $next($request);
    }
}
