<?php

namespace App\Observers;

use App\Events\Campaigns\EntityTypes\EntityTypeCreated;
use App\Events\Campaigns\EntityTypes\EntityTypeDeleted;
use App\Events\Campaigns\EntityTypes\EntityTypeUpdated;
use App\Models\EntityType;
use App\Services\Campaign\EntityTypeRegistry;

class EntityTypeObserver
{
    public function created(EntityType $entityType)
    {
        $this->flushDefaultRegistry($entityType);
        EntityTypeCreated::dispatch($entityType, auth()->user());
    }

    public function updated(EntityType $entityType)
    {
        $this->flushDefaultRegistry($entityType);
        EntityTypeUpdated::dispatch($entityType, auth()->user());
    }

    public function deleted(EntityType $entityType)
    {
        $this->flushDefaultRegistry($entityType);
        EntityTypeDeleted::dispatch($entityType, auth()->user());
    }

    private function flushDefaultRegistry(EntityType $entityType): void
    {
        if ($entityType->campaign_id === null) {
            app(EntityTypeRegistry::class)->flush();
        }
    }
}
