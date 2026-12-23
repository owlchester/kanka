<?php

namespace App\Http\Middleware;

use App\Enums\CampaignDomainStatus;
use App\Facades\AdCache;
use App\Facades\CampaignLocalization;
use App\Facades\Domain;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ResolveCustomDomain
{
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

        $allowedReadMethod = in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
        $allowedLivewirePost = $request->isMethod('POST')
            && $request->is('livewire/update', 'livewire/update/*');

        if (! $allowedReadMethod && ! $allowedLivewirePost) {
            abort(403);
        }

        $campaign = $campaignDomain->campaign;
        if ($campaign === null) {
            abort(404);
        }

        Domain::setCustomDomain($campaignDomain, $campaign);
        AdCache::adless();

        $previousSessionDomain = config('session.domain');
        $previousGuard = Auth::getDefaultDriver();
        $previousCampaignDefault = URL::getDefaultParameters()['campaign'] ?? null;
        $previousCampaign = CampaignLocalization::hasCampaign() ? CampaignLocalization::getCampaign() : null;

        config(['session.domain' => null]);
        URL::defaults(['campaign' => $campaign->getRouteKey()]);
        CampaignLocalization::forceCampaign($campaign);

        try {
            return $next($request);
        } finally {
            config(['session.domain' => $previousSessionDomain]);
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
