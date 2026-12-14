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

        $candidateIds = [];
        $seen = [];
        foreach ($values as $rawId) {
            $id = (int) $rawId;
            if ($id <= 0 || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $candidateIds[] = $id;
        }

        $missingIds = array_values(array_filter(
            $candidateIds,
            fn (int $id) => ! array_key_exists($id, $existingPrivates)
        ));

        $validNewIds = [];
        if ($missingIds !== []) {
            $keyName = (new $classname)->getKeyName();
            $validNewIds = array_flip(
                $classname::whereIn($keyName, $missingIds)->pluck($keyName)->all()
            );
        }

        $orderedIds = array_values(array_filter(
            $candidateIds,
            fn (int $id) => array_key_exists($id, $existingPrivates) || isset($validNewIds[$id])
        ));

        if (! $hasDuplicates && $orderedIds === $currentOrder) {
            return;
        }

        $isAppendOnly = ! $hasDuplicates
            && count($orderedIds) >= count($currentOrder)
            && array_slice($orderedIds, 0, count($currentOrder)) === $currentOrder;

        if ($isAppendOnly) {
            $toAttach = array_slice($orderedIds, count($currentOrder));
            if ($toAttach !== []) {
                $model->$relation()->attach($toAttach);
            }
            EntityLogger::dirty($relation, null);

            return;
        }

        if (! empty($currentOrder) || $hasDuplicates) {
            $model->$relation()->detach();
        }

        if ($orderedIds !== []) {
            $attachMap = [];
            foreach ($orderedIds as $id) {
                $attachMap[$id] = $hasPrivacyColumn
                    ? ['is_private' => (bool) ($existingPrivates[$id] ?? false)]
                    : [];
            }
            $model->$relation()->attach($attachMap);
        }

        EntityLogger::dirty($relation, null);
    }
}
