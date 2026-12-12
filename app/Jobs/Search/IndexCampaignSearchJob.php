<?php

namespace App\Jobs\Search;

use App\Models\Campaign;
use App\Models\Entity;
use App\Models\Post;
use App\Models\QuestElement;
use App\Models\Scopes\AclScope;
use App\Models\Scopes\CampaignScope;
use App\Models\Scopes\VisibilityIDScope;
use App\Models\TimelineElement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class IndexCampaignSearchJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public int $campaignId) {}

    /**
     * Index all searchable records for a campaign that became premium.
     */
    public function handle(): void
    {
        $campaign = Campaign::find($this->campaignId);
        if (! $campaign || ! $campaign->canUseFullTextSearch()) {
            return;
        }

        Entity::withoutGlobalScopes([AclScope::class, CampaignScope::class])
            ->where('campaign_id', $campaign->id)
            /** @phpstan-ignore method.notFound */
            ->chunkById(500, fn (Collection $entities) => $entities->searchable());

        Post::withoutGlobalScopes([AclScope::class, VisibilityIDScope::class])
            ->whereHas('entity', fn (Builder $q) => $q
                ->withoutGlobalScopes([AclScope::class, CampaignScope::class])
                ->where('campaign_id', $campaign->id))
            ->with(['entity' => fn ($q) => $q->withoutGlobalScopes([AclScope::class, CampaignScope::class])])
            /** @phpstan-ignore method.notFound */
            ->chunkById(500, fn (Collection $posts) => $posts->searchable());

        QuestElement::withoutGlobalScopes([VisibilityIDScope::class])
            ->whereHas('quest', fn (Builder $q) => $q
                ->withoutGlobalScopes([AclScope::class, CampaignScope::class])
                ->where('campaign_id', $campaign->id))
            ->with([
                'quest' => fn ($q) => $q->withoutGlobalScopes([AclScope::class, CampaignScope::class]),
                'quest.entity' => fn ($q) => $q->withoutGlobalScopes([AclScope::class, CampaignScope::class]),
            ])
            /** @phpstan-ignore method.notFound */
            ->chunkById(500, fn (Collection $elements) => $elements->searchable());

        TimelineElement::withoutGlobalScopes([VisibilityIDScope::class])
            ->whereHas('timeline', fn (Builder $q) => $q
                ->withoutGlobalScopes([AclScope::class, CampaignScope::class])
                ->where('campaign_id', $campaign->id))
            ->with([
                'timeline' => fn ($q) => $q->withoutGlobalScopes([AclScope::class, CampaignScope::class]),
                'timeline.entity' => fn ($q) => $q->withoutGlobalScopes([AclScope::class, CampaignScope::class]),
            ])
            /** @phpstan-ignore method.notFound */
            ->chunkById(500, fn (Collection $elements) => $elements->searchable());
    }
}
