<?php

namespace App\Services\Entity;

use App\Enums\EntityTypeCode;
use App\Models\Campaign;
use App\Models\CategoryStatus;
use App\Models\EntityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class ColumnDefinitionService
{
    /** @var array<string, array<int, CategoryStatus>> */
    protected array $statusCache = [];

    /** @var array<string, array<int, array<string, mixed>>> */
    protected array $columnsCache = [];

    public function columns(EntityType $entityType, Campaign $campaign): array
    {
        $cacheKey = $campaign->id . ':' . $entityType->id;
        if (isset($this->columnsCache[$cacheKey])) {
            return $this->columnsCache[$cacheKey];
        }

        $method = Str::camel($entityType->code);
        if (method_exists($this, $method)) {
            $columns = $this->{$method}();
        } else {
            $columns = $this->defaultColumns();
        }

        // Inject dynamic status column if the entity type has statuses
        $statusColumn = $this->statusColumn($entityType, $campaign);
        if ($statusColumn) {
            $tagsIndex = array_search('tags', array_column($columns, 'key'));
            if ($tagsIndex !== false) {
                array_splice($columns, $tagsIndex, 0, [$statusColumn]);
            } else {
                $columns[] = $statusColumn;
            }
        }

        return $this->columnsCache[$cacheKey] = $this->filterByModules($columns, $campaign);
    }

    /**
     * Optional columns shown in the generic entity children datagrid.
     * The full module column definitions remain the source of truth for availability.
     */
    public function childrenColumns(EntityType $entityType, Campaign $campaign): array
    {
        $available = array_column($this->columns($entityType, $campaign), 'key');
        $columns = [];

        if (in_array('status', $available, true)) {
            $columns[] = ['key' => 'status', 'sortKey' => 'status_id'];
        }
        if (in_array('calendar_date', $available, true)) {
            $columns[] = ['key' => 'calendar_date', 'sortKey' => 'calendar_date'];
        }
        if (in_array('locations', $available, true)) {
            $columns[] = ['key' => 'locations'];
        }
        if (in_array('author', $available, true)) {
            $columns[] = ['key' => 'author', 'sortKey' => 'author.name'];
        }
        if (in_array('instigator', $available, true)) {
            $columns[] = ['key' => 'instigator', 'sortKey' => 'instigator.name'];
        }

        return $columns;
    }

    /**
     * @return string[] Sort keys for all sortable columns
     */
    public function sortableFields(EntityType $entityType, Campaign $campaign): array
    {
        $columns = $this->columns($entityType, $campaign);

        return array_values(array_filter(array_map(
            fn (array $col) => $col['sortable'] ? ($col['sortKey'] ?? $col['key']) : null,
            $columns
        )));
    }

    public function defaultVisibleColumns(EntityType $entityType, Campaign $campaign): array
    {
        $columns = $this->columns($entityType, $campaign);

        return array_values(array_map(
            fn (array $col) => $col['key'],
            array_filter($columns, fn (array $col) => ! ($col['adminOnly'] ?? false))
        ));
    }

    public function relationMap(EntityType $entityType, Campaign $campaign): array
    {
        $map = ['entityType', 'image', 'tags', 'parent', 'status'];

        $typeRelations = $this->typeRelations();

        foreach ($this->columns($entityType, $campaign) as $col) {
            if (isset($typeRelations[$col['key']])) {
                $map = array_merge($map, $typeRelations[$col['key']]);
            }
        }

        $map = array_values(array_unique($map));

        if ($entityType->isStandard() && $entityType->hasEntity()) {
            $class = $entityType->getMiscClass()::class;
            $childRelations = [];
            $relationsByColumn = [
                'families' => ['characterFamilies.family.entity'],
                'races' => ['characterRaces.race.entity'],
                'location' => ['location.entity'],
                'author' => ['author'],
                'organisation' => ['organisation.entity'],
                'character' => ['character.entity'],
                'instigator' => ['instigator'],
                'creators' => ['itemCreators.creator'],
                'entity_type_name' => ['entityType'],
            ];
            foreach ($this->columns($entityType, $campaign) as $column) {
                $childRelations = array_merge($childRelations, $relationsByColumn[$column['key']] ?? []);
            }
            $counts = $this->childCountRelations($entityType, $campaign);
            $map['child'] = fn (MorphTo $child) => $child
                ->morphWith([$class => array_values(array_unique($childRelations))])
                ->morphWithCount([$class => $counts]);
        }

        return $map;
    }

    /**
     * @return array Child model relations and constraints for withCount
     */
    public function childCountRelations(EntityType $entityType, Campaign $campaign): array
    {
        $countColumns = [
            'members_count' => 'members',
            'elements_count' => 'elements',
            'eras_count' => 'eras',
            'entities_count' => 'entities',
            'participants_count' => 'participants',
        ];

        $needed = [];
        foreach ($this->columns($entityType, $campaign) as $col) {
            if (isset($countColumns[$col['key']])) {
                $relation = $countColumns[$col['key']];
                if ($relation === 'members' && $entityType->code === 'organisation') {
                    $needed[$relation] = fn (Builder $query) => $query->has('character.entity');
                } elseif ($relation === 'elements' && $entityType->code === 'quest') {
                    $needed[$relation] = fn (Builder $query) => $query->where(fn (Builder $element) => $element
                        ->whereNull('entity_id')
                        ->orHas('entity'));
                } elseif ($relation === 'participants' && (int) $entityType->id === (int) EntityTypeCode::Event->id()) {
                    $needed[$relation] = fn (Builder $query) => $query->has('entity');
                } else {
                    $needed[] = $relation;
                }
            }
        }

        return $needed;
    }

    /**
     * @return string[] Entity relation names that need withCount (e.g. ['attributes'])
     */
    public function entityCountRelations(EntityType $entityType, Campaign $campaign): array
    {
        $countColumns = [
            'attributes_count' => 'attributes',
        ];

        $needed = [];
        foreach ($this->columns($entityType, $campaign) as $col) {
            if (isset($countColumns[$col['key']])) {
                $needed[] = $countColumns[$col['key']];
            }
        }

        return $needed;
    }

    protected function typeRelations(): array
    {
        return [
            'locations' => ['locations.entity'],
            'calendar_date' => ['calendarDate.calendar.entity'],
        ];
    }

    protected function statusColumn(EntityType $entityType, Campaign $campaign): ?array
    {
        $cacheKey = $entityType->id . '-' . $campaign->id;
        if (! isset($this->statusCache[$cacheKey])) {
            $this->statusCache[$cacheKey] = CategoryStatus::inCampaign($campaign)
                ->where('category_id', $entityType->id)
                ->orderBy('sort_order')
                ->get()
                ->all();
        }

        $statuses = $this->statusCache[$cacheKey];

        if (empty($statuses)) {
            return null;
        }

        $icons = [];
        foreach ($statuses as $status) {
            $icons[$status->id] = [
                'icon' => $status->icon ? $status->icon() : null,
                'tooltip' => $status->setRelation('entityType', $entityType)->name(),
            ];
        }

        return [
            'key' => 'status',
            'type' => 'icon',
            'label' => __('entities.status'),
            'sortable' => true,
            'sortKey' => 'status_id',
            'icons' => $icons,
        ];
    }

    protected function filterByModules(array $columns, Campaign $campaign): array
    {
        return array_values(array_filter($columns, function (array $col) use ($campaign) {
            if (! empty($col['moduleGate'])) {
                return $campaign->enabled($col['moduleGate']);
            }

            return true;
        }));
    }

    // --- Entity type column definitions ---

    protected function defaultColumns(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'locations', 'type' => 'entities', 'label' => __('entities.locations'), 'sortable' => false, 'moduleGate' => 'locations'],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function character(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'title', 'type' => 'text', 'label' => __('characters.fields.title'), 'sortable' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'families', 'type' => 'entities', 'label' => __('entities.families'), 'sortable' => false, 'moduleGate' => 'families'],
            ['key' => 'locations', 'type' => 'entities', 'label' => __('entities.locations'), 'sortable' => false, 'moduleGate' => 'locations'],
            ['key' => 'races', 'type' => 'entities', 'label' => __('entities.races'), 'sortable' => false, 'moduleGate' => 'races'],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'sex', 'type' => 'text', 'label' => __('characters.fields.sex'), 'sortable' => true],
            ['key' => 'pronouns', 'type' => 'text', 'label' => __('characters.fields.pronouns'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function location(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'title', 'type' => 'text', 'label' => __('locations.fields.title'), 'sortable' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function organisation(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'locations', 'type' => 'entities', 'label' => __('entities.locations'), 'sortable' => false, 'moduleGate' => 'locations'],
            ['key' => 'members_count', 'type' => 'count', 'label' => __('organisations.fields.members'), 'sortable' => false, 'moduleGate' => 'characters'],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function family(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'locations', 'type' => 'entities', 'label' => __('entities.locations'), 'sortable' => false, 'moduleGate' => 'locations'],
            ['key' => 'members_count', 'type' => 'count', 'label' => __('organisations.fields.members'), 'sortable' => false],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function journal(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'locations', 'type' => 'entities', 'label' => __('entities.locations'), 'sortable' => false, 'moduleGate' => 'locations'],
            ['key' => 'date', 'type' => 'text', 'label' => __('journals.fields.date'), 'sortable' => true],
            ['key' => 'calendar_date', 'type' => 'calendar_date', 'label' => __('crud.fields.calendar_date'), 'sortable' => true],
            ['key' => 'author', 'type' => 'entity', 'label' => __('journals.fields.author'), 'sortable' => true, 'sortKey' => 'author.name'],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function quest(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'instigator', 'type' => 'entity', 'label' => __('quests.fields.instigator'), 'sortable' => true, 'sortKey' => 'instigator.name'],
            ['key' => 'locations', 'type' => 'entities', 'label' => __('entities.locations'), 'sortable' => false, 'moduleGate' => 'locations'],
            ['key' => 'elements_count', 'type' => 'count', 'label' => __('quests.show.tabs.elements'), 'sortable' => false],
            ['key' => 'date', 'type' => 'text', 'label' => __('journals.fields.date'), 'sortable' => true],
            ['key' => 'calendar_date', 'type' => 'calendar_date', 'label' => __('crud.fields.calendar_date'), 'sortable' => true],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function calendar(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function map(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'explore', 'type' => 'explore', 'label' => __('maps.actions.explore'), 'sortable' => false],
            ['key' => 'location', 'type' => 'entity', 'label' => __('entities.location'), 'sortable' => true, 'sortKey' => 'location.name', 'moduleGate' => 'locations'],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function whiteboard(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'draw', 'type' => 'draw', 'label' => __('whiteboards.actions.draw'), 'sortable' => false],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function timeline(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'eras_count', 'type' => 'count', 'label' => __('timelines.fields.eras'), 'sortable' => false],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function race(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function creature(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'locations', 'type' => 'entities', 'label' => __('entities.locations'), 'sortable' => false, 'moduleGate' => 'locations'],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function item(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'price', 'type' => 'text', 'label' => __('items.fields.price'), 'sortable' => true],
            ['key' => 'size', 'type' => 'text', 'label' => __('items.fields.size'), 'sortable' => true],
            ['key' => 'weight', 'type' => 'text', 'label' => __('items.fields.weight'), 'sortable' => true],
            ['key' => 'locations', 'type' => 'entities', 'label' => __('entities.locations'), 'sortable' => false, 'moduleGate' => 'locations'],
            ['key' => 'creators', 'type' => 'entities', 'label' => __('items.fields.creators'), 'sortable' => false],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function event(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'date', 'type' => 'text', 'label' => __('events.fields.date'), 'sortable' => true],
            ['key' => 'calendar_date', 'type' => 'calendar_date', 'label' => __('crud.fields.calendar_date'), 'sortable' => true],
            ['key' => 'participants_count', 'type' => 'count', 'label' => __('events.participants.title'), 'sortable' => true],
            ['key' => 'locations', 'type' => 'entities', 'label' => __('entities.locations'), 'sortable' => false, 'moduleGate' => 'locations'],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function note(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function ability(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'entities_count', 'type' => 'count', 'label' => __('entities.entries'), 'sortable' => false],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function attributeTemplate(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'entity_type_name', 'type' => 'text', 'label' => __('attribute_templates.fields.auto_apply'), 'sortable' => false],
            ['key' => 'is_enabled', 'type' => 'icon', 'label' => __('attribute_templates.fields.is_enabled'), 'sortable' => true, 'icon' => 'fa-regular fa-wand-magic', 'tooltip' => __('attribute_templates.fields.is_enabled')],
            ['key' => 'attributes_count', 'type' => 'count', 'label' => __('entities.properties'), 'sortable' => false],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function diceRoll(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'character', 'type' => 'entity', 'label' => __('entities.character'), 'sortable' => true, 'sortKey' => 'character.name', 'moduleGate' => 'characters'],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }

    protected function tag(): array
    {
        return [
            ['key' => 'avatar', 'type' => 'avatar', 'sortable' => false, 'alwaysVisible' => true],
            ['key' => 'name', 'type' => 'name', 'label' => __('crud.fields.name'), 'sortable' => true, 'alwaysVisible' => true],
            ['key' => 'type', 'type' => 'text', 'label' => __('crud.fields.type'), 'sortable' => true],
            ['key' => 'parent', 'type' => 'entity', 'label' => __('crud.fields.parent'), 'sortable' => true, 'sortKey' => 'parent.name'],
            ['key' => 'colour', 'type' => 'text', 'label' => __('crud.fields.colour'), 'sortable' => true],
            ['key' => 'entities_count', 'type' => 'count', 'label' => __('tags.fields.children'), 'sortable' => false],
            ['key' => 'is_auto_applied', 'type' => 'icon', 'label' => __('attribute_templates.fields.auto_apply'), 'sortable' => true, 'icon' => 'fa-regular fa-wand-magic', 'tooltip' => __('tags.fields.is_auto_applied')],
            ['key' => 'is_hidden', 'type' => 'icon', 'label' => __('campaigns.privacy.hidden'), 'sortable' => true, 'icon' => 'fa-regular fa-eye-slash', 'tooltip' => __('tags.fields.is_hidden')],
            ['key' => 'tags', 'type' => 'tags', 'label' => __('entities.tags'), 'sortable' => true],
            ['key' => 'is_private', 'type' => 'private', 'label' => __('crud.fields.is_private'), 'sortable' => true, 'adminOnly' => true],
        ];
    }
}
