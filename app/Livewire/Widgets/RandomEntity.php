<?php

namespace App\Livewire\Widgets;

use App\Facades\Dashboard;
use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\Entity;
use Livewire\Attributes\Locked;
use Livewire\Component;

class RandomEntity extends Component
{
    #[Locked]
    public CampaignDashboardWidget $widget;

    #[Locked]
    public ?Entity $entity = null;

    #[Locked]
    public Campaign $campaign;

    #[Locked]
    public ?string $customName = null;

    #[Locked]
    public string $specificPreview = '';

    public function mount(CampaignDashboardWidget $widget, Campaign $campaign): void
    {
        $this->widget = $widget;
        $this->campaign = $campaign;
        $this->loadEntity();
    }

    public function placeholder(): string
    {
        return <<<'BLADE'
            <div>
                <x-icon class="loading"></x-icon>
            </div>
        BLADE;
    }

    public function loadEntity(): void
    {
        $entity = $this->widget->randomEntity();
        if (! $entity) {
            return;
        }
        $this->entity = $entity;
        Dashboard::add($this->entity);
        $this->widget->setEntity($this->entity);

        $this->specificPreview = 'dashboard.widgets.previews.' . $this->entity->entityType->code;
        if ($entity->isMap()) {
            $this->specificPreview = 'dashboard.widgets.previews.random-map';
        }

        $this->customName = ! empty($this->widget->conf('text')) ? str_replace('{name}', $this->entity->name, $this->widget->conf('text')) : null;
    }

    public function render()
    {
        return view('livewire.widgets.random-entity');
    }
}
