<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     */
    protected $except = [
        'stripe/*',
        'api/*',
    ];

    protected function addCookieToResponse($request, $response)
    {
        if ($request->attributes->get(ConditionalStartSession::STATELESS_ATTRIBUTE)) {
            return $response;
        }

        return parent::addCookieToResponse($request, $response);
    }
}
