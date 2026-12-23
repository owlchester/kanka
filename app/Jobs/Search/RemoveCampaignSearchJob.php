<?php

namespace App\Jobs\Search;

use App\Models\Campaign;
use App\Services\Campaign\SearchCleanupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RemoveCampaignSearchJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public int $campaignId) {}

    /**
     * Remove all indexed records for a campaign that is no longer premium.
     */
    public function handle(SearchCleanupService $cleanupService): void
    {
        $campaign = Campaign::find($this->campaignId);
        if (! $campaign || $campaign->canUseFullTextSearch()) {
            return;
        }

        if (config('scout.driver') !== 'meilisearch') {
            return;
        }

        $cleanupService->campaign($campaign)->cleanup();
    }
}
