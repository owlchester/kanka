<?php

namespace App\Services\Search;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Engines\MeilisearchEngine;
use Laravel\Scout\Jobs\RemoveableScoutCollection;

class ShardedMeilisearchEngine extends MeilisearchEngine
{
    /**
     * Update the given models across their respective shard indexes.
     *
     * @param  Collection<int, Model>  $models
     */
    public function update($models): void
    {
        if ($models->isEmpty()) {
            return;
        }

        /** @phpstan-ignore method.notFound */
        $models->groupBy(fn ($model): string => $model->indexableAs())
            ->each(function (Collection $group): void {
                parent::update($group->values());
            });
    }

    /**
     * Delete the given models from their respective shard indexes.
     *
     * @param  Collection<int, Model>  $models
     */
    public function delete($models): void
    {
        if ($models->isEmpty()) {
            return;
        }

        $isRemoveable = $models instanceof RemoveableScoutCollection;

        /** @phpstan-ignore method.notFound */
        $models->groupBy(fn ($model): string => $model->indexableAs())
            ->each(function (Collection $group) use ($isRemoveable): void {
                $batch = $isRemoveable
                    ? RemoveableScoutCollection::make($group->values())
                    : $group->values();

                parent::delete($batch);
            });
    }
}
