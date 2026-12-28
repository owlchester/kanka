<?php

namespace App\Datagrids\Filters;

use App\Enums\EntityTypeCode;
use App\Facades\Module;
use App\Models\Character;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\Family;
use App\Models\Journal;
use App\Models\Location;
use App\Models\Organisation;
use App\Models\Race;
use App\Models\Tag;
use App\Models\User;
use App\Traits\CampaignAware;
use App\Traits\EntityTypeAware;
use Illuminate\Support\Facades\Auth;

/**
 * This abstract class sets up all the stuff needed for rendering filters on entity datagrids.
 * Each entity has a class that extends this class and in the constructor sets the fields available.
 * Filters that are re-used multiple times or have their own rendering logic are added as functions
 * directly on this class.
 */
abstract class DatagridFilter
{
    use CampaignAware;
    use EntityTypeAware;

    public const array COMMON = ['name', 'type', 'parent_id', 'tags'];

    public static function forType(EntityType $type): self
    {
        $class = match (true) {
            $type->isCustom() => CustomEntityFilter::class,
            in_array($type->code, ['ability', 'calendar', 'note', 'timeline'], true) => StandardTreeFilter::class,
            default => __NAMESPACE__ . '\\' . class_basename($type->getClass()) . 'Filter',
        };

        return app($class)->entityType($type);
    }

    /** @var array Filters to be rendered */
    protected array $filters = [];

    public function build() {}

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

    /**
     * Add the location filters
     */
    protected function location(): self
    {
        $name = Module::for(EntityTypeCode::Location)->customSingular();
        $placeholder = __('crud.placeholders.location');
        if (! empty($name)) {
            $placeholder = __('crud.placeholders.fallback', ['module' => $name]);
        }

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

    /**
     * Add the locations filters
     */
    protected function locations(): self
    {
        $name = Module::for(EntityTypeCode::Location)->customPlural();
        $placeholder = __('crud.placeholders.search');
        if (! empty($name)) {
            $placeholder = __('crud.placeholders.fallback', ['module' => $name]);
        }
        $this->filters[] = [
            'field' => 'locations',
            'label' => Module::for(EntityTypeCode::Location)->plural(),
            'type' => 'selectMultiple',
            'route' => route('search-list', [$this->campaign, EntityTypeCode::Location->id()]),
            'placeholder' => $placeholder,
            'model' => Location::class,
            'multiple' => true,
            'withChildren' => true,
        ];

        return $this;
    }

    /**
     * Add the races filters
     */
    protected function races(): self
    {
        $name = Module::for(EntityTypeCode::Race)->customPlural();
        $placeholder = __('crud.placeholders.search');
        if (! empty($name)) {
            $placeholder = __('crud.placeholders.fallback', ['module' => $name]);
        }
        $this->filters[] = [
            'field' => 'races',
            'label' => Module::for(EntityTypeCode::Race)->plural(),
            'type' => 'selectMultiple',
            'route' => route('search-list', [$this->campaign, EntityTypeCode::Race->id()]),
            'placeholder' => $placeholder,
            'model' => Race::class,
            'multiple' => true,
            'withChildren' => true,
        ];

        return $this;
    }

    /**
     * Add the organisations filters
     */
    protected function organisations(): self
    {
        $name = Module::for(EntityTypeCode::Organisation)->customPlural();
        $placeholder = __('crud.placeholders.search');
        if (! empty($name)) {
            $placeholder = __('crud.placeholders.fallback', ['module' => $name]);
        }
        $this->filters[] = [
            'field' => 'organisations',
            'label' => Module::for(EntityTypeCode::Organisation)->plural(),
            'type' => 'selectMultiple',
            'route' => route('search-list', [$this->campaign, EntityTypeCode::Organisation->id()]),
            'placeholder' => $placeholder,
            'model' => Organisation::class,
            'multiple' => true,
            'withChildren' => true,
        ];

        return $this;
    }

    /**
     * Add the families filters
     */
    protected function families(): self
    {
        $name = Module::for(EntityTypeCode::Family)->customPlural();
        $placeholder = __('crud.placeholders.search');
        if (! empty($name)) {
            $placeholder = __('crud.placeholders.fallback', ['module' => $name]);
        }
        $this->filters[] = [
            'field' => 'families',
            'label' => Module::for(EntityTypeCode::Family)->plural(),
            'type' => 'selectMultiple',
            'route' => route('search-list', [$this->campaign, EntityTypeCode::Family->id()]),
            'placeholder' => $placeholder,
            'model' => Family::class,
            'multiple' => true,
            'withChildren' => true,
        ];

        return $this;
    }

    /**
     * Add the character filters
     */
    protected function character(string $field = 'character_id'): self
    {
        $name = Module::for(EntityTypeCode::Character)->customSingular();
        $placeholder = __('crud.placeholders.search');
        if (! empty($name)) {
            $placeholder = __('crud.placeholders.fallback', ['module' => $name]);
        }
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

    /**
     * Add the character filters
     */
    protected function journal(): self
    {
        $name = Module::for(EntityTypeCode::Journal)->customSingular();
        $placeholder = __('crud.placeholders.journal');
        if (! empty($name)) {
            $placeholder = __('crud.placeholders.fallback', ['module' => $name]);
        }
        $this->filters[] = [
            'field' => 'journal_id',
            'label' => Module::for(EntityTypeCode::Journal)->singular(),
            'type' => 'select2',
            'route' => route('search-list', [$this->campaign, EntityTypeCode::Journal->id()]),
            'placeholder' => $placeholder,
            'model' => Journal::class,
        ];

        return $this;
    }

    /**
     * Add the tags filters
     */
    protected function tags(): self
    {
        $name = Module::for(EntityTypeCode::Tag)->customSingular();
        $placeholder = __('crud.placeholders.tag');
        if (! empty($name)) {
            $placeholder = __('crud.placeholders.fallback', ['module' => $name]);
        }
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

    /**
     * Add the is_private
     */
    protected function isPrivate(): self
    {
        // Add the is_private filter only for admins.
        if (Auth::check() && Auth::user()->can('admin', $this->campaign)) {
            $this->filters[] = 'is_private';
        }

        return $this;
    }

    /**
     * Add the entity has an image
     */
    protected function hasImage(): self
    {
        $this->filters[] = 'has_image';

        return $this;
    }

    /**
     * Add the entity parent filter as a select2 for the given entity type
     */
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

    /**
     * Add the entity has posts
     */
    protected function hasPosts(): self
    {
        $this->filters[] = 'has_posts';

        return $this;
    }

    /**
     * Add the entity has entry
     */
    protected function hasEntry(): self
    {
        $this->filters[] = 'has_entry';

        return $this;
    }

    /**
     * Add the entity has attributes
     */
    protected function hasAttributes(): self
    {
        $this->filters[] = 'has_attributes';
        $this->filters[] = 'has_character_sheet';

        return $this;
    }

    /**
     * Add the has image
     */
    protected function hasEntityFiles(): self
    {
        $this->filters[] = 'has_entity_files';

        return $this;
    }

    /**
     * Add the (real) date filter
     */
    protected function date(): self
    {
        $this->filters[] = 'date';

        return $this;
    }

    /**
     * Add the attributes selector
     */
    protected function attributes(): self
    {
        $this->filters[] = 'attributes';

        return $this;
    }

    /**
     * Add the connection selector
     */
    protected function connections(): self
    {
        $this->filters[] = 'connections';

        return $this;
    }

    /**
     * Add the created by selector
     */
    protected function createdBy(): self
    {
        $this->filters[] = [
            'field' => 'created_by',
            'label' => __('crud.fields.created_by'),
            'type' => 'select2',
            'route' => route('find.members', [$this->campaign]),
            'placeholder' => __('crud.placeholders.user'),
            'model' => User::class,
        ];

        return $this;
    }

    /**
     * Add the updated by selector
     */
    protected function updatedBy(): self
    {
        $this->filters[] = [
            'field' => 'updated_by',
            'label' => __('crud.fields.updated_by'),
            'type' => 'select2',
            'route' => route('find.members', [$this->campaign]),
            'placeholder' => __('crud.placeholders.user'),
            'model' => User::class,
        ];

        return $this;
    }

    /**
     * Add the date range filter
     */
    protected function dateRange(): self
    {
        $this->filters[] = 'date_range';

        return $this;
    }

    /**
     * Add the is template filter
     */
    protected function template(): self
    {
        $this->filters[] = 'template';

        return $this;
    }

    /**
     * Add the is archived filter
     */
    protected function archived(): self
    {
        $this->filters[] = 'archived';

        return $this;
    }
}
