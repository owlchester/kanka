<?php

namespace App\Http\Middleware;

use App\Facades\Domain;
use App\Facades\Identity;
use App\Services\Auth\SsoClientService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceCustomDomain
{
    public const SESSION_DOMAIN_HOST_KEY = '_custom_domain_host';

    public const SESSION_DOMAIN_ID_KEY = '_custom_domain_id';

    public const SESSION_REMEMBER_KEY = '_custom_domain_remember';

    public const SESSION_EXPIRES_AT_KEY = '_custom_domain_expires_at';

    public function __construct(protected SsoClientService $ssoClient) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Domain::isCustom()) {
            if ($request->hasSession() && $request->session()->has(self::SESSION_DOMAIN_HOST_KEY)) {
                $this->invalidateUnboundSession($request);
            }

            return $next($request);
        }

        if (! Domain::isAllowedCustomDomainInboundRoute($request->route())) {
            abort(404);
        }

        if (! $this->ssoClient->isEnabled()) {
            Auth::shouldUse('guest');
            $request->setUserResolver(fn () => null);

            return $next($request);
        }

        $isStateless = $request->attributes->get(ConditionalStartSession::STATELESS_ATTRIBUTE) === true;

        if (! $isStateless || Auth::guard('web')->hasUser()) {
            $currentDomain = Domain::customDomain();
            $boundHost = $request->hasSession() ? $request->session()->get(self::SESSION_DOMAIN_HOST_KEY) : null;
            $boundId = $request->hasSession() ? $request->session()->get(self::SESSION_DOMAIN_ID_KEY) : null;

            $bindingMatches = is_string($boundHost)
                && $currentDomain !== null
                && $boundHost === $currentDomain->domain
                && (int) $boundId === $currentDomain->id;

            if (($boundHost !== null && ! $bindingMatches) || (Auth::guard('web')->check() && ! $bindingMatches)) {
                $this->invalidateUnboundSession($request);
            } elseif ($request->hasSession() && Auth::guard('web')->check()) {
                $expiresAt = $request->session()->get(self::SESSION_EXPIRES_AT_KEY);
                if (is_numeric($expiresAt) && (int) $expiresAt <= now()->getTimestamp()) {
                    $this->invalidateUnboundSession($request);
                } else {
                    $baseLifetime = (int) $request->attributes->get(
                        ResolveCustomDomain::BASE_SESSION_LIFETIME_ATTRIBUTE,
                        config('session.lifetime', 120),
                    );
                    $rememberLifetime = max(
                        $baseLifetime,
                        (int) config('domains.custom.remember_lifetime', 60 * 24 * 30),
                    );
                    $isRemembered = $request->session()->get(self::SESSION_REMEMBER_KEY) === true;
                    $request->session()->put(
                        self::SESSION_EXPIRES_AT_KEY,
                        now()->addMinutes($isRemembered ? $rememberLifetime : $baseLifetime)->getTimestamp(),
                    );

                    if (
                        Identity::isImpersonating()
                        && (int) Identity::getCampaignId() !== Domain::customCampaign()?->id
                    ) {
                        Identity::back();
                    }
                }
            }
        }

        return $next($request);
    }

    protected function invalidateUnboundSession(Request $request): void
    {
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $request->setUserResolver(fn () => null);
    }
}
