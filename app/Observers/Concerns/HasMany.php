<?php

namespace App\Observers\Concerns;

use App\Facades\EntityLogger;
use App\Models\MiscModel;

trait HasMany
{
    protected function saveMany(MiscModel $model, string $relation, array $values, string $classname, ?string $pivotRelation = null, ?string $pivotId = null): void
    {
        $relationName = $pivotRelation ?? $relation;
        $relationID = $pivotId ?? 'id';

        $currentOrder = [];
        $existingPrivates = [];
        $hasDuplicates = false;
        $hasPrivacyColumn = false;

        foreach ($model->$relationName as $rel) {
            $id = (int) $rel->$relationID;
            if (array_key_exists($id, $existingPrivates)) {
                $hasDuplicates = true;

                continue;
            }
            $currentOrder[] = $id;
            $attributes = $rel->getAttributes();
            if (array_key_exists('is_private', $attributes)) {
                $hasPrivacyColumn = true;
                $existingPrivates[$id] = (bool) $attributes['is_private'];
            } else {
                $existingPrivates[$id] = null;
            }
        }

        $orderedIds = [];
        $seen = [];
        $find = new $classname;
        foreach ($values as $rawId) {
            $id = (int) $rawId;
            if ($id <= 0 || isset($seen[$id])) {
                continue;
            }
            if (! array_key_exists($id, $existingPrivates) && empty($find::find($id))) {
                continue;
            }
            $seen[$id] = true;
            $orderedIds[] = $id;
        }

        if (! $hasDuplicates && $orderedIds === $currentOrder) {
            return;
        }

        $isAppendOnly = ! $hasDuplicates
            && count($orderedIds) >= count($currentOrder)
            && array_slice($orderedIds, 0, count($currentOrder)) === $currentOrder;

        if ($isAppendOnly) {
            foreach (array_slice($orderedIds, count($currentOrder)) as $newId) {
                $model->$relation()->attach($newId);
            }
            EntityLogger::dirty($relation, null);

            return;
        }

        if (! empty($currentOrder) || $hasDuplicates) {
            $model->$relation()->detach();
        }

        foreach ($orderedIds as $id) {
            $pivotData = $hasPrivacyColumn && isset($existingPrivates[$id])
                ? ['is_private' => $existingPrivates[$id]]
                : [];
            $model->$relation()->attach($id, $pivotData);
        }

        EntityLogger::dirty($relation, null);
    }
}
