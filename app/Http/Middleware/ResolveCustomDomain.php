<?php

namespace App\Http\Middleware;

use App\Enums\CampaignDomainStatus;
use App\Facades\AdCache;
use App\Facades\CampaignLocalization;
use App\Facades\Domain;
use App\Services\Auth\SsoClientService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ResolveCustomDomain
{
    public const COOKIE_NAME = 'kanka_cd_session';

    public const HOST_COOKIE_NAME = '__Host-kanka_cd_session';

    public const BASE_SESSION_LIFETIME_ATTRIBUTE = '_custom_domain_base_session_lifetime';

    public function __construct(protected SsoClientService $ssoClient) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Domain::isCustom()) {
            Domain::clearCustomDomain();
        }

        $campaignDomain = Domain::resolveForHost($request->getHost());
        if ($campaignDomain === null) {
            return $next($request);
        }

        if (! $campaignDomain->isServable()) {
            return response()
                ->view('errors.custom-domain-inactive', [
                    'domain' => $campaignDomain->domain,
                    'isPending' => $campaignDomain->status === CampaignDomainStatus::Pending,
                ], 404, ['Cache-Control' => 'no-store']);
        }

        $ssoEnabled = $this->ssoClient->isEnabled();

        if (! $ssoEnabled) {
            $allowedReadMethod = in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
            $allowedLivewirePost = $request->isMethod('POST')
                && $request->is('livewire/update', 'livewire/update/*');

            if (! $allowedReadMethod && ! $allowedLivewirePost) {
                abort(403);
            }
        }

        $campaign = $campaignDomain->campaign;
        if ($campaign === null) {
            abort(404);
        }

        // Never accept global remember_web_* recaller cookies on custom domains.
        foreach ($request->cookies->keys() as $cookieName) {
            if (str_starts_with($cookieName, 'remember_web_')) {
                $request->cookies->remove($cookieName);
            }
        }

        Domain::setCustomDomain($campaignDomain, $campaign);
        AdCache::adless();

        $previousSessionDomain = config('session.domain');
        $previousSessionSameSite = config('session.same_site');
        $previousSessionCookie = config('session.cookie');
        $previousSessionSecure = config('session.secure');
        $previousSessionLifetime = (int) config('session.lifetime', 120);
        $previousGuard = Auth::getDefaultDriver();
        $previousCampaignDefault = URL::getDefaultParameters()['campaign'] ?? null;
        $previousCampaign = CampaignLocalization::hasCampaign() ? CampaignLocalization::getCampaign() : null;

        $useHostPrefix = (bool) $previousSessionSecure || $request->isSecure();
        $customCookieName = $useHostPrefix ? self::HOST_COOKIE_NAME : self::COOKIE_NAME;
        $rememberLifetime = max(
            $previousSessionLifetime,
            (int) config('domains.custom.remember_lifetime', 60 * 24 * 30),
        );

        $request->attributes->set(self::BASE_SESSION_LIFETIME_ATTRIBUTE, $previousSessionLifetime);

        $sessionConfigOverrides = [
            'session.domain' => null,
            'session.same_site' => 'lax',
            'session.cookie' => $customCookieName,
            'session.secure' => $useHostPrefix ? true : $previousSessionSecure,
        ];

        $resetSessionDriver = false;
        if ($ssoEnabled && $rememberLifetime > $previousSessionLifetime) {
            $sessionConfigOverrides['session.lifetime'] = $rememberLifetime;
            // Rebuild persistent session handlers (file, database, redis) so read/write use the extended TTL.
            $resetSessionDriver = config('session.driver') !== 'array';
        }

        config($sessionConfigOverrides);
        if ($resetSessionDriver) {
            app('session')->forgetDrivers();
        }

        URL::defaults(['campaign' => $campaign->getRouteKey()]);
        CampaignLocalization::forceCampaign($campaign);

        try {
            return $next($request);
        } finally {
            config([
                'session.domain' => $previousSessionDomain,
                'session.same_site' => $previousSessionSameSite,
                'session.cookie' => $previousSessionCookie,
                'session.secure' => $previousSessionSecure,
                'session.lifetime' => $previousSessionLifetime,
            ]);
            if ($resetSessionDriver) {
                app('session')->forgetDrivers();
            }
            Auth::shouldUse($previousGuard);
            URL::defaults(['campaign' => $previousCampaignDefault]);
            Domain::clearCustomDomain();

            if ($previousCampaign !== null) {
                CampaignLocalization::forceCampaign($previousCampaign);
            } else {
                CampaignLocalization::clearCampaign();
            }
        }
    }
}
