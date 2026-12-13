<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;
use App\Facades\Module;
use App\Models\Character;
use App\Models\Entity;
use App\Models\Family;
use App\Models\Location;
use App\Models\Organisation;
use App\Models\Race;
use App\Models\Tag;
use App\Traits\CampaignAware;
use App\Traits\EntityTypeAware;
use Illuminate\Support\Facades\Auth;

class DatagridFilter
{
    use CampaignAware;
    use EntityTypeAware;

    /** @var array Filters to be rendered */
    protected array $filters = [];

    public function buildFor(string $key): self
    {
        $this->filters = [];

        match ($key) {
            'ability', 'calendar', 'note', 'timeline', 'standard_tree' => $this
                ->add('name')
                ->add('type')
                ->parent($this->entityType->id)
                ->standardFilters(),
            'attribute_template' => $this
                ->add('name')
                ->parent(EntityTypeCode::AttributeTemplate->id())
                ->add('is_enabled')
                ->isPrivate()
                ->template()
                ->archived()
                ->hasAttributes()
                ->tags()
                ->attributes()
                ->connections(),
            'character' => $this
                ->add('name')
                ->add('title')
                ->families()
                ->locations()
                ->races()
                ->organisations()
                ->add('type')
                ->add('age')
                ->add('sex')
                ->add('pronouns')
                ->add('status_id')
                ->standardFilters(),
            'conversation' => $this
                ->add('name')
                ->add('type')
                ->add('is_closed')
                ->isPrivate()
                ->archived()
                ->tags(),
            'creature' => $this
                ->add('name')
                ->add('type')
                ->parent(EntityTypeCode::Creature->id())
                ->locations()
                ->add('status_id')
                ->standardFilters(),
            'custom' => $this
                ->add('name')
                ->add('type')
                ->add('status_id')
                ->parent($this->entityType->id)
                ->locations()
                ->standardFilters(),
            'dice_roll' => $this
                ->add('name')
                ->character()
                ->isPrivate()
                ->archived()
                ->tags(),
            'event' => $this
                ->add('name')
                ->add('type')
                ->parent(EntityTypeCode::Event->id())
                ->add('date')
                ->locations()
                ->add([
                    'field' => 'participants',
                    'label' => __('events.participants.title'),
                    'type' => 'selectMultiple',
                    'route' => route('search.entities-with-relations', $this->campaign),
                    'placeholder' => __('crud.placeholders.search'),
                    'model' => Entity::class,
                    'multiple' => true,
                ])
                ->standardFilters(),
            'family' => $this
                ->add('name')
                ->add('type')
                ->parent(EntityTypeCode::Family->id())
                ->locations()
                ->character('member_id')
                ->add('status_id')
                ->standardFilters(),
            'item' => $this
                ->add('name')
                ->add('type')
                ->parent(EntityTypeCode::Item->id())
                ->add('price')
                ->add('size')
                ->add('weight')
                ->add('is_equipped')
                ->locations()
                ->character()
                ->standardFilters(),
            'journal' => $this
                ->add('name')
                ->add('type')
                ->parent(EntityTypeCode::Journal->id())
                ->dateRange()
                ->add([
                    'field' => 'author_id',
                    'label' => __('journals.fields.author'),
                    'type' => 'select2',
                    'route' => route('search.entities-with-relations', $this->campaign),
                    'placeholder' => __('journals.placeholders.author'),
                    'model' => Entity::class,
                ])
                ->locations()
                ->standardFilters(),
            'location' => $this
                ->add('name')
                ->add('title')
                ->add('type')
                ->add('status_id')
                ->parent(EntityTypeCode::Location->id())
                ->standardFilters(),
            'map' => $this
                ->add('name')
                ->add('type')
                ->parent(EntityTypeCode::Map->id())
                ->location()
                ->standardFilters(),
            'organisation' => $this
                ->add('name')
                ->add('type')
                ->parent(EntityTypeCode::Organisation->id())
                ->locations()
                ->character('member_id')
                ->add('status_id')
                ->standardFilters(),
            'quest' => $this
                ->add('name')
                ->add('type')
                ->dateRange()
                ->add('status_id')
                ->add([
                    'field' => 'instigator_id',
                    'label' => __('quests.fields.instigator'),
                    'type' => 'select2',
                    'route' => route('search.entities-with-relations', $this->campaign),
                    'placeholder' => __('search.placeholders.entry'),
                    'model' => Entity::class,
                ])
                ->locations()
                ->parent(EntityTypeCode::Quest->id())
                ->add([
                    'field' => 'quest_element_id',
                    'label' => __('fields.entry.label'),
                    'type' => 'select2',
                    'route' => route('search.entities-with-relations', $this->campaign),
                    'placeholder' => __('quests.placeholders.entity'),
                    'model' => Entity::class,
                ])
                ->add('element_role')
                ->standardFilters(),
            'race' => $this
                ->add('name')
                ->add('type')
                ->parent(EntityTypeCode::Race->id())
                ->locations()
                ->add('status_id')
                ->standardFilters(),
            'relation' => $this
                ->add([
                    'field' => 'owner_id',
                    'label' => __('entities/relations.fields.owner'),
                    'type' => 'select2',
                    'route' => route('search.entities-with-relations', $this->campaign),
                    'placeholder' => __('search.placeholders.entry'),
                    'model' => Entity::class,
                ])
                ->add([
                    'field' => 'target_id',
                    'label' => __('entities/relations.fields.target'),
                    'type' => 'select2',
                    'route' => route('search.entities-with-relations', $this->campaign),
                    'placeholder' => __('search.placeholders.entry'),
                    'model' => Entity::class,
                ])
                ->add([
                    'field' => 'relation',
                    'label' => __('entities/relations.fields.role'),
                    'type' => 'text',
                    'placeholder' => __('entities/relations.placeholders.role'),
                ])
                ->add('attitude')
                ->add('is_pinned'),
            'tag' => $this
                ->add('name')
                ->add('type')
                ->parent(EntityTypeCode::Tag->id())
                ->add('is_auto_applied')
                ->isPrivate()
                ->template()
                ->archived()
                ->hasImage()
                ->hasEntry()
                ->hasPosts()
                ->hasEntityFiles()
                ->hasAttributes()
                ->attributes()
                ->connections(),
            'whiteboard' => $this
                ->add('name')
                ->add('type')
                ->parent(EntityTypeCode::Whiteboard->id())
                ->isPrivate()
                ->template()
                ->hasImage()
                ->hasEntityFiles()
                ->hasAttributes()
                ->tags()
                ->attributes()
                ->connections(),
            default => null,
        };

        return $this;
    }

    protected function standardFilters(): self
    {
        return $this->isPrivate()
            ->template()
            ->archived()
            ->hasImage()
            ->hasEntry()
            ->hasPosts()
            ->hasEntityFiles()
            ->hasAttributes()
            ->tags()
            ->attributes()
            ->connections();
    }

    /**
     * Get the filters
     */
    public function filters(): array
    {
        return $this->filters;
    }

    /**
     * @param  string|array  $name
     */
    protected function add($name): self
    {
        $this->filters[] = $name;

        return $this;
    }

    protected function location(): self
    {
        $name = Module::for(EntityTypeCode::Location)->customSingular();
        $placeholder = ! empty($name)
            ? __('crud.placeholders.fallback', ['module' => $name])
            : __('crud.placeholders.location');

        $this->filters[] = [
            'field' => 'location_id',
            'label' => Module::for(EntityTypeCode::Location)->singular(),
            'type' => 'select2',
            'route' => route('search-list', [$this->campaign, EntityTypeCode::Location->id()]),
            'placeholder' => $placeholder,
            'model' => Location::class,
            'withChildren' => true,
        ];

        return $this;
    }

    protected function locations(): self
    {
        return $this->entityMultiFilter(EntityTypeCode::Location, 'locations', Location::class);
    }

    protected function races(): self
    {
        return $this->entityMultiFilter(EntityTypeCode::Race, 'races', Race::class);
    }

    protected function organisations(): self
    {
        return $this->entityMultiFilter(EntityTypeCode::Organisation, 'organisations', Organisation::class);
    }

    protected function families(): self
    {
        return $this->entityMultiFilter(EntityTypeCode::Family, 'families', Family::class);
    }

    /**
     * @param  class-string  $model
     */
    protected function entityMultiFilter(EntityTypeCode $code, string $field, string $model): self
    {
        $name = Module::for($code)->customPlural();
        $placeholder = ! empty($name)
            ? __('crud.placeholders.fallback', ['module' => $name])
            : __('crud.placeholders.search');

        $this->filters[] = [
            'field' => $field,
            'label' => Module::for($code)->plural(),
            'type' => 'selectMultiple',
            'route' => route('search-list', [$this->campaign, $code->id()]),
            'placeholder' => $placeholder,
            'model' => $model,
            'multiple' => true,
            'withChildren' => true,
        ];

        return $this;
    }

    protected function character(string $field = 'character_id'): self
    {
        $name = Module::for(EntityTypeCode::Character)->customSingular();
        $placeholder = ! empty($name)
            ? __('crud.placeholders.fallback', ['module' => $name])
            : __('crud.placeholders.search');

        $this->filters[] = [
            'field' => $field,
            'label' => Module::for(EntityTypeCode::Character)->singular(),
            'type' => 'select2',
            'route' => route('search-list', [$this->campaign, EntityTypeCode::Character->id()]),
            'placeholder' => $placeholder,
            'model' => Character::class,
        ];

        return $this;
    }

    protected function tags(): self
    {
        $name = Module::for(EntityTypeCode::Tag)->customSingular();
        $placeholder = ! empty($name)
            ? __('crud.placeholders.fallback', ['module' => $name])
            : __('crud.placeholders.tag');

        $this->filters[] = [
            'field' => 'tags',
            'label' => Module::for(EntityTypeCode::Tag)->plural(),
            'type' => 'tag',
            'route' => route('search-list', [$this->campaign, EntityTypeCode::Tag->id()]),
            'placeholder' => $placeholder,
            'model' => Tag::class,
        ];

        return $this;
    }

    protected function isPrivate(): self
    {
        // Add the is_private filter only for admins.
        if (Auth::check() && Auth::user()->can('admin', $this->campaign)) {
            $this->filters[] = 'is_private';
        }

        return $this;
    }

    protected function hasImage(): self
    {
        $this->filters[] = 'has_image';

        return $this;
    }

    protected function parent(int $entityTypeId): self
    {
        $this->filters[] = [
            'field' => 'parent_id',
            'label' => __('crud.fields.parent'),
            'type' => 'select2',
            'route' => route('search-list', [$this->campaign, $entityTypeId, 'entity' => true]),
            'placeholder' => __('crud.placeholders.search'),
            'model' => Entity::class,
        ];

        return $this;
    }

    protected function hasPosts(): self
    {
        $this->filters[] = 'has_posts';

        return $this;
    }

    protected function hasEntry(): self
    {
        $this->filters[] = 'has_entry';

        return $this;
    }

    protected function hasAttributes(): self
    {
        $this->filters[] = 'has_attributes';
        $this->filters[] = 'has_character_sheet';

        return $this;
    }

    protected function hasEntityFiles(): self
    {
        $this->filters[] = 'has_entity_files';

        return $this;
    }

    protected function attributes(): self
    {
        $this->filters[] = 'attributes';

        return $this;
    }

    protected function connections(): self
    {
        $this->filters[] = 'connections';

        return $this;
    }

    protected function dateRange(): self
    {
        $this->filters[] = 'date_range';

        return $this;
    }

    protected function template(): self
    {
        $this->filters[] = 'template';

        return $this;
    }

    protected function archived(): self
    {
        $this->filters[] = 'archived';

        return $this;
    }
}
