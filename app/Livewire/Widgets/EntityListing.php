<?php

namespace App\Livewire\Widgets;

use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EntityListing extends Component
{
    #[Locked]
    public array $entityIds = [];

    #[Locked]
    public CampaignDashboardWidget $widget;

    #[Locked]
    public Campaign $campaign;

    #[Locked]
    public int $pageNumber = 1;

    #[Locked]
    public bool $hasMorePages;

    protected ?EloquentCollection $loadedEntities = null;

    public function mount(Campaign $campaign, CampaignDashboardWidget $widget): void
    {
        $this->campaign = $campaign;
        $this->widget = $widget;
        $entities = $widget->entities(1);
        $this->loadedEntities = new EloquentCollection($entities->items());
        $this->entityIds = $this->loadedEntities->modelKeys();
        $this->hasMorePages = $entities->hasMorePages();
    }

    public function placeholder(): string
    {
        return <<<'BLADE'
            <div class="text-center py-6">
                <x-icon class="loading" />
            </div>
        BLADE;
    }

    public function loadEntities(): void
    {
        $this->pageNumber += 1;
        $entities = $this->widget->entities($this->pageNumber);

        $this->hasMorePages = $entities->hasMorePages();
        $this->loadedEntities = null;

        $newIds = (new EloquentCollection($entities->items()))->modelKeys();
        $this->entityIds = array_values(array_unique(array_merge($this->entityIds, $newIds)));
        unset($this->entities);
    }

    #[Computed]
    public function entities(): EloquentCollection
    {
        if ($this->loadedEntities !== null) {
            return $this->loadedEntities;
        }

        if ($this->entityIds === []) {
            return new EloquentCollection;
        }

        $order = array_flip($this->entityIds);

        return Entity::whereIn('entities.id', $this->entityIds)
            ->select([
                'entities.id',
                'entities.campaign_id',
                'entities.child_type',
                'entities.status_id',
                'entities.name',
                'entities.source',
                'entities.is_private',
                'entities.type_id',
                'entities.entity_id',
                'entities.image_path',
                'entities.created_by',
                'entities.updated_by',
                'entities.updated_at',
                'entities.image_uuid',
            ])
            ->with([
                'image:campaign_id,id,ext,focus_x,focus_y,version',
                'entityType:id,code,is_special,icon,campaign_id',
                'status',
            ])
            ->get()
            ->sortBy(fn (Entity $entity) => $order[$entity->id] ?? PHP_INT_MAX)
            ->values();
    }

    public function render()
    {
        $entities = $this->entities()->loadMissing([
            'creator:id,name',
            'updater:id,name',
            'tags' => fn ($tags) => $tags->where('tags.is_hidden', false)->orderBy('tags.id'),
        ]);

        return view('livewire.dashboards.entity-listing', [
            'entities' => $entities,
        ]);
    }
}
