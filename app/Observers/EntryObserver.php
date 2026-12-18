<?php

namespace App\Observers;

use App\Facades\CampaignLocalization;
use App\Jobs\EntityMappingJob;
use App\Services\Mentions\SaveService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class EntryObserver
{
    use PurifiableTrait;

    public function saving(Model $model)
    {
        // @phpstan-ignore-next-line
        $field = $model->entryFieldName();
        if (! $model->isDirty($field)) {
            return;
        }
        $attributes = $model->getAttributes();
        /** @var SaveService $service */
        $service = app()->make(SaveService::class);
        $campaign = CampaignLocalization::getCampaign();
        // When creating a campaign, there is no campaign yet
        if ($campaign) {
            $service->campaign($campaign);
        }
        $model->{$field} = $this->purify(
            $service
                ->user(auth()->user())
                ->text($model->{$field})
                ->save()
        );

        //        dd($model->{$field});

        // Word count
        if (! Arr::exists($attributes, 'words')) {
            return;
        }
        // @phpstan-ignore-next-line
        $model->words = str_word_count(strip_tags($model->{$field}));
    }

    public function saved(Model $model)
    {
        // @phpstan-ignore-next-line
        if ($model->isClean([$model->entryFieldName(), $model->tooltipFieldName()])) {
            return;
        }
        if (method_exists($model, 'mentions')) {
            EntityMappingJob::dispatch($model);
        }
    }
}
