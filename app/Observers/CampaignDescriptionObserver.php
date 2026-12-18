<?php

namespace App\Observers;

use App\Jobs\EntityMappingJob;
use App\Models\CampaignDescription;
use App\Services\Mentions\SaveService;

class CampaignDescriptionObserver
{
    use PurifiableTrait;

    public function __construct(protected SaveService $saveService) {}

    public function saving(CampaignDescription $description): void
    {
        $dirtyFields = array_filter(
            ['description', 'excerpt'],
            fn (string $field): bool => $description->isDirty($field),
        );
        if ($dirtyFields === []) {
            return;
        }

        $campaign = $description->campaign;

        foreach ($dirtyFields as $field) {
            $service = $this->saveService->campaign($campaign);
            $service = auth()->check()
                ? $service->user(auth()->user())
                : $service->userless();

            $description->$field = $this->purify(
                $service->text($description->$field)->save()
            );
        }
    }

    public function saved(CampaignDescription $description): void
    {
        if ($description->isClean('description')) {
            return;
        }

        $campaign = $description->campaign;
        if ($campaign && method_exists($campaign, 'mentions')) {
            EntityMappingJob::dispatch($campaign);
        }
    }
}
