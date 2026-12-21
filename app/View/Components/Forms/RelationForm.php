<?php

namespace App\View\Components\Forms;

use App\Enums\Kinship;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\Relation;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class RelationForm extends Component
{
    public function __construct(
        public Campaign $campaign,
        public ?Entity $entity = null,
        public ?Relation $relation = null,
    ) {}

    public function render(): View
    {
        $owner = $this->entity ?? $this->relation?->owner;
        $targets = collect([$this->relation?->target])->filter();
        if (session()->hasOldInput('owner_id')) {
            $ids = (array) old('targets', [old('target_id')]);
            $entries = Entity::where('campaign_id', $this->campaign->id)
                ->whereIn('id', [...$ids, old('owner_id')])
                ->get(['id', 'name', 'type_id'])->keyBy('id');
            $owner = $this->entity ?? $entries->get(old('owner_id'));
            $targets = $entries->only($ids);
        }

        $kinships = [];
        foreach (Kinship::cases() as $kinship) {
            $kinships[$kinship->value] = [
                'label' => $kinship->defaultLabel(),
                'inverse' => $kinship->inverse()->value,
                'subtypes' => collect($kinship->allowedSubtypes())
                    ->mapWithKeys(fn ($type) => [$type->value => $type->label()]),
            ];
        }

        $config = [
            'kinships' => $kinships,
            'characters' => collect([...$targets, $owner])->filter(fn ($entry) => $entry?->isCharacter())->pluck('id'),
            'owner' => $this->entity?->name,
            'ownerCharacter' => $this->entity?->isCharacter(),
            'mirror' => $this->relation?->mirror?->relation,
            'strings' => __('entities/relations.preview'),
        ];

        return view('components.forms.relation-form', compact('owner', 'targets', 'config', 'kinships'));
    }
}
