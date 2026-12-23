<?php

namespace App\Services\Caches\Traits\Campaign;

use App\Models\CampaignDomain;

trait CustomDomainCache
{
    /**
     * @return array{domain: string, grace_ends_at: int|null}|null
     */
    public function customDomain(): ?array
    {
        $campaignId = $this->activeCampaign()->id;
        $primary = $this->primary($campaignId);

        if (! $primary->has('custom_domain')) {
            $value = $this->append($campaignId, 'custom_domain', $this->formatCustomDomain());

            return is_array($value) ? $value : null;
        }

        $value = $primary->get('custom_domain');

        return is_array($value) ? $value : null;
    }

    /**
     * @return array{domain: string, grace_ends_at: int|null}|null
     */
    protected function formatCustomDomain(): ?array
    {
        $domain = CampaignDomain::active()
            ->where('campaign_id', $this->activeCampaign()->id)
            ->first(['domain', 'grace_ends_at']);

        if ($domain === null) {
            return null;
        }

        return [
            'domain' => $domain->domain,
            'grace_ends_at' => $domain->grace_ends_at?->getTimestamp(),
        ];
    }
}
