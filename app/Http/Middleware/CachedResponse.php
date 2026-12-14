<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CachedResponse
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            $request->isMethod('GET')
            && $request->attributes->get(ConditionalStartSession::STATELESS_ATTRIBUTE) === true
            && auth()->guest()
            && ! $request->cookies->has('kanka_locale')
            && ! $request->has('lang')
            && $response->getStatusCode() === 200
            && $response->headers->getCookies() === []
        ) {
            $response->headers->set('Cache-Control', 'public, max-age=0, s-maxage=300');
            $response->headers->set('Cloudflare-CDN-Cache-Control', 'max-age=300');
        }

        return $response;
    }
}
