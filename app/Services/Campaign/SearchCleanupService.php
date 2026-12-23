<?php

namespace App\Services\Campaign;

use App\Services\Search\SearchIndex;
use App\Traits\CampaignAware;
use Meilisearch\Client;

class SearchCleanupService
{
    use CampaignAware;

    /**
     * Send cleanup request
     */
    public function cleanup()
    {
        if (config('scout.driver') !== 'meilisearch') {
            return;
        }

        // Cleanup deleted campaign entries from meilisearch
        $client = new Client(config('scout.meilisearch.host'), config('scout.meilisearch.key'));
        $client->getKeys();

        $client->index(SearchIndex::forCampaign($this->campaign->id))->deleteDocuments(['filter' => 'campaign_id = ' . $this->campaign->id]);
    }
}
