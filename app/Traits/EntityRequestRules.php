<?php

namespace App\Traits;

use App\Enums\EntityTypeCode;
use App\Http\Requests\StoreCharacter;
use App\Http\Requests\StoreFamily;
use App\Http\Requests\StoreLocation;
use App\Http\Requests\StoreOrganisation;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\Location;
use App\Models\Tag;
use App\Rules\CategoryStatusAssignment;
use App\Rules\EntityField;
use App\Rules\EntryDates;
use App\Rules\Nested;
use App\Rules\UniqueAttributeNames;
use Illuminate\Validation\Rule;

trait EntityRequestRules
{
    public function quickCreatorRules(): array
    {
        return $this->rules();
    }

    protected function entityRules(array $rules): array
    {
        $parentRules = ['nullable', 'integer', 'exists:entities,id'];
        $entity = $this->route('entity') ?? request()->route('entity');
        if ($entity instanceof Entity) {
            $parentRules[] = new Nested($entity);
        }

        $rules += [
            'name' => 'required|string|max:191',
            'entry' => 'nullable|string',
            'type' => 'nullable|string|max:191',
            'attribute' => ['array', new UniqueAttributeNames],
            'tooltip' => 'nullable|string',
            'image_uuid' => 'nullable|exists:images,id',
            'header_uuid' => 'nullable|exists:images,id',
            'entity_image_uuid' => 'nullable|exists:images,id',
            'entity_header_uuid' => 'nullable|exists:images,id',
            'status_id' => ['nullable', 'integer', new CategoryStatusAssignment],
            'parent_id' => $parentRules,
            'locations' => ['nullable', 'array', new EntityField(EntityTypeCode::Location->id(), Location::class)],
            'tags' => ['nullable', 'array', new EntityField(EntityTypeCode::Tag->id(), Tag::class)],
            'save-tags' => 'nullable|boolean',
            'save_locations' => 'nullable|boolean',
            'remove-image' => 'nullable|boolean',
            'remove-header_image' => 'nullable|boolean',
            'copy_permissions' => 'nullable|boolean',
            'is_attributes_private' => 'nullable|boolean',
            'permissions_too_many' => 'nullable|boolean',
            'role' => 'nullable|array',
            'role.*' => 'array',
            'role.*.*' => 'in:allow,deny,inherit',
            'user' => 'nullable|array',
            'user.*' => 'array',
            'user.*.*' => 'in:allow,deny,inherit',
        ];

        $rules['is_private'] = [
            Rule::excludeIf(fn () => ! $this->user()?->can('admin', $this->route('campaign'))),
            'nullable',
            'boolean',
        ];

        $campaign = $this->route('campaign') ?? request()->route('campaign');
        if ($campaign instanceof Campaign && auth()->user()) {
            $typeId = $entity->type_id ?? match (static::class) {
                StoreCharacter::class => EntityTypeCode::Character->id(),
                StoreFamily::class => EntityTypeCode::Family->id(),
                StoreLocation::class => EntityTypeCode::Location->id(),
                StoreOrganisation::class => EntityTypeCode::Organisation->id(),
                default => 0,
            };
            $rules['entry_dates'] = ['sometimes', 'array', new EntryDates($campaign, $typeId, $entity instanceof Entity ? $entity : null, auth()->user())];
        }

        return $this->clean($rules);
    }
}
