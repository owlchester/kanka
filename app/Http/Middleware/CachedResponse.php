<?php

namespace App\Http\Middleware;

use App\Facades\Domain;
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

        $cacheControl = strtolower((string) $response->headers->get('Cache-Control', ''));
        $isPrivateOrNoStore = str_contains($cacheControl, 'no-store') || str_contains($cacheControl, 'private');

        if (
            $request->isMethod('GET')
            && $request->attributes->get(ConditionalStartSession::STATELESS_ATTRIBUTE) === true
            && auth()->guest()
            && ! $request->cookies->has('kanka_locale')
            && ! $request->has('lang')
            && ! $isPrivateOrNoStore
            && ! (Domain::isCustom() && Domain::customCampaign()?->isPrivate())
            && $response->getStatusCode() === 200
            && $response->headers->getCookies() === []
        ) {
            $response->headers->set('Cache-Control', 'public, max-age=0, s-maxage=300');
            $response->headers->set('Cloudflare-CDN-Cache-Control', 'max-age=300');
        }

        return $response;
    }
}
