<?php

namespace App\Http\Middleware;

use App\Facades\Domain;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RejectApiDomain
{
    /**
     * Reject web requests sent to the dedicated API subdomain when prefix mode is disabled.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Domain::apiUsesPrefix() && Domain::api() !== Domain::app() && $request->host() === Domain::api()) {
            abort(404);
        }

        return $next($request);
    }
}
