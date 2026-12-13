<?php

namespace App\Observers;

use App\Models\Bookmark;
use App\Models\Character;
use App\Models\Entity;
use App\Models\EntityAsset;
use App\Models\MapMarker;
use App\Models\QuestElement;
use App\Models\TimelineElement;
use App\Services\Caches\SuggestionCache;
use Illuminate\Database\Eloquent\Model;

class SuggestionObserver
{
    public function __construct(
        private readonly SuggestionCache $suggestions = new SuggestionCache,
    ) {}

    public function saved(Model $model): void
    {
        if (! $this->shouldInvalidate($model)) {
            return;
        }

        $this->suggestions->forgetForModel($model);
    }

    public function deleted(Model $model): void
    {
        $this->suggestions->forgetForModel($model);
    }

    private function shouldInvalidate(Model $model): bool
    {
        if ($model->wasRecentlyCreated) {
            return true;
        }

        return match (true) {
            $model instanceof Entity => $model->wasChanged('type'),
            $model instanceof Character => $model->wasChanged(['sex', 'pronouns']),
            $model instanceof Bookmark => $model->wasChanged('icon'),
            $model instanceof QuestElement => $model->wasChanged('role'),
            $model instanceof EntityAsset => $model->wasChanged('metadata'),
            $model instanceof MapMarker => $model->wasChanged('custom_icon'),
            $model instanceof TimelineElement => $model->wasChanged('icon'),
            default => true,
        };
    }
}
