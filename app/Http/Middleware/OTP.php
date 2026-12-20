<?php

namespace App\Http\Middleware;

use App\Facades\Identity;
use App\Models\OTPAuthentication;
use Closure;
use Illuminate\Http\Request;

class OTP
{
    /**
     * Handle an incoming request.
     *
     * @param  Request  $request
     */
    public function handle($request, Closure $next)
    {
        if (config('auth.driver') === 'sso' || $request->routeIs('sso.callback')) {
            return $next($request);
        }

        if (! config('google2fa.enabled') || auth()->guest()) {
            return $next($request);
        }
        if ($request->is('settings/security/cancel2fa')) {
            auth()->logout();

            return $next($request);
        }
        // If the user is impersonating someone that has 2FA, don't ask for the user's OTP
        if ($request->user() && Identity::isImpersonating()) {
            return $next($request);
        }
        // Send requested logging User to OTP Authentication Support
        /** @var OTPAuthentication $authentication */
        $authentication = app(OTPAuthentication::class)->boot($request);

        if ($authentication->isAuthenticated()) {
            $redirectTo = session()->get('2fa_redirect');
            if ($redirectTo) {
                session()->remove('2fa_redirect');

                return redirect($redirectTo);
            }

            return $next($request);
        }

        return $authentication->makeRequestOneTimePasswordResponse();
    }
}
