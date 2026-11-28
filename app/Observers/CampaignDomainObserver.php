<?php

namespace App\Observers;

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
        Cache::forget(CampaignDomain::campaignCacheKey($campaignDomain->campaign_id));

        if ($campaignDomain->wasChanged('domain')) {
            $original = $campaignDomain->getOriginal('domain');
            if (is_string($original) && $original !== '') {
                Cache::forget(CampaignDomain::cacheKey($original));
            }
        }

        if ($campaignDomain->wasChanged('campaign_id')) {
            $originalCampaignId = $campaignDomain->getOriginal('campaign_id');
            if (is_numeric($originalCampaignId)) {
                Cache::forget(CampaignDomain::campaignCacheKey((int) $originalCampaignId));
            }
        }
    }

    public function deleted(CampaignDomain $campaignDomain): void
    {
        Cache::forget(CampaignDomain::cacheKey($campaignDomain->domain));
        Cache::forget(CampaignDomain::campaignCacheKey($campaignDomain->campaign_id));
    }
}
