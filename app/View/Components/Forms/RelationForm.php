<?php

namespace App\View\Components\Forms;

use App\Enums\Kinship;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\Preset;
use App\Models\PresetType;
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

        $presets = Preset::where('campaign_id', $this->campaign->id)
            ->inType(PresetType::RELATION)
            ->orderBy('name')
            ->get()
            ->map(fn (Preset $preset) => [
                'id' => $preset->id,
                'name' => $preset->name,
                'config' => $preset->config ?? [],
                'update_url' => route('relations.presets.update', [$this->campaign, $preset]),
                'destroy_url' => route('relations.presets.destroy', [$this->campaign, $preset]),
            ])
            ->values()
            ->all();

        $canManagePresets = auth()->user()?->can('relationPresets', $this->campaign) ?? false;

        $config = [
            'kinships' => $kinships,
            'characters' => collect([...$targets, $owner])->filter(fn ($entry) => $entry?->isCharacter())->pluck('id'),
            'owner' => $this->entity?->name,
            'ownerCharacter' => $this->entity?->isCharacter(),
            'mirror' => $this->relation?->mirror?->relation,
            'strings' => __('entities/relations.preview'),
            'presets' => $presets,
            'canManagePresets' => $canManagePresets,
            'presetStoreUrl' => route('relations.presets.store', $this->campaign),
            'presetStrings' => __('entities/relations.templates'),
        ];

        $defaultKinship = null;
        if (! $this->relation) {
            $requestedKinship = request()->query('kinship');
            if (is_string($requestedKinship)) {
                $defaultKinship = Kinship::tryFrom($requestedKinship)?->value;
            }
        }

        $defaultTwoWay = ! $this->relation && (
            request()->has('two_way')
                ? request()->boolean('two_way')
                : $defaultKinship !== null
        );

        return view('components.forms.relation-form', compact(
            'owner',
            'targets',
            'config',
            'kinships',
            'presets',
            'canManagePresets',
            'defaultKinship',
            'defaultTwoWay',
        ));
    }
}
