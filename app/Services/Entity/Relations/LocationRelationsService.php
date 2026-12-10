<?php

namespace App\Services\Entity\Relations;

use App\Enums\EntityTypeCode;
use App\Facades\Domain;
use App\Facades\EntityLogger;
use App\Models\Location;
use App\Models\MiscModel;
use App\Services\Entity\Relations\Concerns\SupportsPatchMode;
use App\Traits\CreatesEntityFromName;
use App\Traits\EntityAware;

class LocationRelationsService implements RelationsServiceInterface
{
    use CreatesEntityFromName;
    use EntityAware;
    use SupportsPatchMode;

    public function save(MiscModel $model, array $data): void
    {
        $this->entity($model->entity)->process($data);
    }

    public function process(array $data): void
    {
        $hasLocations = array_key_exists('locations', $data);
        $hasSaveLocations = array_key_exists('save_locations', $data);

        if (! $hasLocations && ! $hasSaveLocations) {
            return;
        }

        if (Domain::isApi() && ! $hasLocations) {
            return;
        }

        $this->syncLocations((array) ($data['locations'] ?? []), true);
    }

    /**
     * Add-only location attach — used by BulkService which passes an explicit ID array
     * and never wants to detach existing locations.
     */
    public function attach(array $locationIds): void
    {
        $this->syncLocations($locationIds, false);
    }

    /** Sync entity locations, optionally detaching removed ones */
    protected function syncLocations(array $locations, bool $detach): void
    {
        if (! $detach) {
            $this->attachLocations($locations);

            return;
        }

        $currentOrder = [];
        $existingCreatedBy = [];
        $hasDuplicates = false;

        foreach ($this->entity->entityLocations()->orderBy('id')->get() as $pivot) {
            $locationId = (int) $pivot->location_id;
            if (array_key_exists($locationId, $existingCreatedBy)) {
                $hasDuplicates = true;

                continue;
            }
            $currentOrder[] = $locationId;
            $existingCreatedBy[$locationId] = $pivot->created_by;
        }

        $orderedIds = [];
        $seen = [];
        foreach ($locations as $raw) {
            if (! is_numeric($raw)) {
                foreach ($this->resolveNewModels([$raw], Location::class, EntityTypeCode::Location->id()) as $newId) {
                    $newId = (int) $newId;
                    if (! isset($seen[$newId])) {
                        $seen[$newId] = true;
                        $orderedIds[] = $newId;
                    }
                }

                continue;
            }

            $id = (int) $raw;
            if ($id <= 0 || isset($seen[$id])) {
                continue;
            }
            if (! array_key_exists($id, $existingCreatedBy) && empty(Location::find($id))) {
                continue;
            }
            $seen[$id] = true;
            $orderedIds[] = $id;
        }

        if (! $hasDuplicates && $orderedIds === $currentOrder) {
            return;
        }

        $userId = auth()->user()?->id;
        $isAppendOnly = ! $hasDuplicates
            && count($orderedIds) >= count($currentOrder)
            && array_slice($orderedIds, 0, count($currentOrder)) === $currentOrder;

        if ($isAppendOnly) {
            foreach (array_slice($orderedIds, count($currentOrder)) as $newId) {
                $this->entity->locations()->attach($newId, ['created_by' => $userId]);
            }
            EntityLogger::dirty('locations', null);

            return;
        }

        if (! empty($currentOrder) || $hasDuplicates) {
            $this->entity->locations()->detach();
        }

        foreach ($orderedIds as $id) {
            $this->entity->locations()->attach($id, [
                'created_by' => $existingCreatedBy[$id] ?? $userId,
            ]);
        }

        EntityLogger::dirty('locations', null);
    }

    /** Add-only location attach without reordering or detaching existing rows */
    protected function attachLocations(array $locations): void
    {
        $existing = $unique = [];
        foreach ($this->entity->locations as $location) {
            $existing[$location->id] = $location->id;
            $unique[$location->id] = $location->id;
        }

        $newLocations = [];
        $newNames = [];
        foreach ($locations as $id) {
            if (! empty($existing[$id]) || ! empty($unique[$id])) {
                continue;
            }
            if (! is_numeric($id)) {
                $newNames[] = $id;

                continue;
            }
            $location = Location::find($id);
            if (empty($location)) {
                continue;
            }
            $newLocations[] = $location->id;
            EntityLogger::dirty('locations', null);
        }

        foreach ($this->resolveNewModels($newNames, Location::class, EntityTypeCode::Location->id()) as $newId) {
            $newLocations[] = $newId;
            EntityLogger::dirty('locations', null);
        }

        $this->entity->locations()->attach($newLocations, ['created_by' => auth()->user()?->id]);
    }
}
