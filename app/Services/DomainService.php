<?php

namespace App\Services;

use App\Facades\CampaignCache;
use App\Models\Campaign;
use App\Models\CampaignDomain;
use App\Services\Auth\SsoClientService;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class DomainService
{
    protected ?CampaignDomain $customDomain = null;

    protected ?Campaign $customCampaign = null;

    /**
     * Check if the request is for the app/backend
     */
    public function isApp(): bool
    {
        return request()->host() === $this->app();
    }

    /**
     * Check if the request is for the api
     */
    public function isApi(): bool
    {
        return request()->is('api/*') || request()->host() === $this->api();
    }

    /**
     * Check if the request is for the frontend
     */
    public function isFront(): bool
    {
        return request()->host() === $this->front();
    }

    public function app(): string
    {
        return config('domains.app');
    }

    public function front(): string
    {
        return config('domains.front');
    }

    public function api(): string
    {
        return config('domains.api');
    }

    public function toFront(string $page): string
    {
        return '//' . $this->front() . '/' . $page;
    }

    public function setCustomDomain(CampaignDomain $campaignDomain, Campaign $campaign): void
    {
        $this->customDomain = $campaignDomain;
        $this->customCampaign = $campaign;
    }

    public function clearCustomDomain(): void
    {
        $this->customDomain = null;
        $this->customCampaign = null;
    }

    public function isCustom(): bool
    {
        return $this->customDomain !== null && $this->customCampaign !== null;
    }

    public function customDomain(): ?CampaignDomain
    {
        return $this->customDomain;
    }

    public function customCampaign(): ?Campaign
    {
        return $this->customCampaign;
    }

    public function appBaseUrl(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    public function appUrlHost(): string
    {
        return CampaignDomain::normalize((string) (parse_url($this->appBaseUrl(), PHP_URL_HOST) ?: $this->app()));
    }

    public function isReservedHost(string $host): bool
    {
        $normalized = CampaignDomain::normalize($host);
        if ($normalized === '') {
            return true;
        }

        $reserved = array_filter(array_map(
            fn (?string $value): string => $value ? CampaignDomain::normalize($value) : '',
            [
                $this->appUrlHost(),
                $this->app(),
                $this->api(),
                $this->front(),
                'localhost',
                '127.0.0.1',
            ]
        ));

        return in_array($normalized, $reserved, true);
    }

    public function resolveForHost(string $host): ?CampaignDomain
    {
        $normalized = CampaignDomain::normalize($host);
        if ($normalized === '' || $this->isReservedHost($normalized)) {
            return null;
        }

        $id = Cache::remember(
            CampaignDomain::cacheKey($normalized),
            now()->addMinutes(5),
            fn (): int => (int) (CampaignDomain::forDomain($normalized)->value('id') ?? 0)
        );

        if ($id === 0) {
            return null;
        }

        return CampaignDomain::with('campaign')->find($id);
    }

    public function isCustomDomainRoute(Route $route): bool
    {
        $uri = ltrim($route->uri(), '/');

        if (
            $uri === 'w/{campaign}'
            || str_starts_with($uri, 'w/{campaign}/')
            || $uri === '_ccapi/country'
            || $uri === 'locale'
            || $uri === 'livewire/livewire.js'
            || $uri === 'livewire/livewire.min.js.map'
            || $uri === 'livewire/update'
            || str_starts_with($uri, 'livewire/update/')
        ) {
            return true;
        }

        if (! app(SsoClientService::class)->isEnabled()) {
            return false;
        }

        return $uri === 'login'
            || $uri === 'logout'
            || $uri === 'auth/callback'
            || $uri === 'livewire/upload-file'
            || str_starts_with($uri, 'livewire/preview-file/')
            || $uri === 'broadcasting/auth'
            || $uri === 'search/systems'
            || $uri === 'settings/layout/navigation'
            || $uri === 'settings/notifications/refresh'
            || $uri === 'settings/notifications/read/{id}'
            || $uri === 'settings/appearance/entry-form-layout'
            || $uri === 'settings/tutorials/{code}/dismiss';
    }

    public function isAllowedCustomDomainInboundRoute(?Route $route): bool
    {
        if ($route === null) {
            return false;
        }

        return ltrim($route->uri(), '/') === '' || $this->isCustomDomainRoute($route);
    }

    public function activeDomainForCampaign(Campaign $campaign): ?string
    {
        if ($this->isCustom() && $this->customCampaign?->id === $campaign->id && $this->customDomain !== null) {
            return $this->customDomain->domain;
        }

        if ($campaign->isPrivate()) {
            return null;
        }

        $cached = CampaignCache::campaign($campaign)->customDomain();
        if ($cached === null) {
            return null;
        }

        $inGrace = isset($cached['grace_ends_at']) && $cached['grace_ends_at'] > now()->getTimestamp();

        return ($campaign->premium() || $inGrace) ? $cached['domain'] : null;
    }

    public function currentAppUrl(?Campaign $campaign = null): string
    {
        $base = $this->appBaseUrl();
        if ($campaign === null) {
            return $base;
        }

        $path = ltrim(request()->path(), '/');
        if ($path === '') {
            return $base . '/w/' . $campaign->getRouteKey();
        }

        if (str_starts_with($path, 'w/')) {
            return $base . '/' . $path;
        }

        return $base . '/w/' . $campaign->getRouteKey();
    }

    public function canonicalUrl(Request $request, ?Campaign $campaign = null): string
    {
        $cleanUrl = Str::before($request->fullUrl(), '%3');
        if ($campaign === null || (! $this->isCustom() && (auth()->check() || $campaign->isPrivate()))) {
            return $cleanUrl;
        }

        $activeDomain = $this->activeDomainForCampaign($campaign);
        if ($activeDomain === null) {
            return $cleanUrl;
        }

        $scheme = (app()->isProduction() || $request->isSecure()) ? 'https' : $request->getScheme();
        $path = ltrim($request->path(), '/');
        $isDashboardRoot = $path === ''
            || $path === 'w/' . $campaign->slug
            || $path === 'w/' . $campaign->id;

        $canonical = $isDashboardRoot
            ? "{$scheme}://{$activeDomain}"
            : "{$scheme}://{$activeDomain}/{$path}";

        if (! $isDashboardRoot && $request->getQueryString()) {
            $canonical .= '?' . Str::before($request->getQueryString(), '%3');
        }

        return $canonical;
    }
}
