<?php

namespace App\Observers;

use App\Facades\CampaignCache;
use App\Models\Campaign;
use App\Models\CampaignDomain;
use Illuminate\Support\Facades\Cache;

class CampaignDomainObserver
{
    public function saving(CampaignDomain $campaignDomain): void
    {
        $campaignDomain->domain = CampaignDomain::normalize($campaignDomain->domain);
    }

    public function saved(CampaignDomain $campaignDomain): void
    {
        Cache::forget(CampaignDomain::cacheKey($campaignDomain->domain));
        $this->clearCampaignCache($campaignDomain->campaign_id, $campaignDomain->relationLoaded('campaign') ? $campaignDomain->campaign : null);

        if ($campaignDomain->wasChanged('domain')) {
            $original = $campaignDomain->getOriginal('domain');
            if (is_string($original) && $original !== '') {
                Cache::forget(CampaignDomain::cacheKey($original));
            }
        }

        if ($campaignDomain->wasChanged('campaign_id')) {
            $originalCampaignId = $campaignDomain->getOriginal('campaign_id');
            if (is_numeric($originalCampaignId)) {
                $this->clearCampaignCache((int) $originalCampaignId);
            }
        }
    }

    public function deleted(CampaignDomain $campaignDomain): void
    {
        Cache::forget(CampaignDomain::cacheKey($campaignDomain->domain));
        $this->clearCampaignCache($campaignDomain->campaign_id, $campaignDomain->relationLoaded('campaign') ? $campaignDomain->campaign : null);
    }

    protected function clearCampaignCache(int $campaignId, ?Campaign $campaign = null): void
    {
        $target = $campaign ?? Campaign::find($campaignId);
        if ($target !== null) {
            CampaignCache::campaign($target)->clear();

            return;
        }

        Cache::forget('campaign_' . $campaignId);
    }
}
