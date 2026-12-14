<?php

namespace App\Livewire\Widgets;

use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EntityListing extends Component
{
    #[Locked]
    public CampaignDashboardWidget $widget;

    #[Locked]
    public Campaign $campaign;

    #[Locked]
    public int $pageNumber = 1;

    #[Locked]
    public bool $hasMorePages = false;

    protected ?EloquentCollection $loadedEntities = null;

    public function mount(Campaign $campaign, CampaignDashboardWidget $widget): void
    {
        $this->campaign = $campaign;
        $this->widget = $widget;
        $entities = $widget->entities(1, 10);
        $this->loadedEntities = new EloquentCollection($entities->items());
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
        $entities = $this->widget->entities(1, $this->pageNumber * 10);

        $this->hasMorePages = $entities->hasMorePages();
        $this->loadedEntities = new EloquentCollection($entities->items());
        unset($this->entities);
    }

    #[Computed]
    public function entities(): EloquentCollection
    {
        if ($this->loadedEntities !== null) {
            return $this->loadedEntities;
        }

        return new EloquentCollection(
            $this->widget->entities(1, $this->pageNumber * 10)->items()
        );
    }

    public function render()
    {
        return view('livewire.dashboards.entity-listing', [
            'entities' => $this->entities(),
        ]);
    }
}
