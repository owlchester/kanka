<?php

namespace App\Models;

use App\Enums\EntityTypeCode;
use App\Enums\Widget;
use App\Facades\Dashboard;
use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasCampaign;
use App\Models\Concerns\LastSync;
use App\Models\Concerns\Taggable;
use App\Observers\CampaignDashboardWidgetObserver;
use App\Services\FilterService;
use Exception;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Class CampaignDashboardWidget
 *
 * @property int $id
 * @property int $entity_id
 * @property int $dashboard_id
 * @property ?int $entity_type_id
 * @property Widget $widget
 * @property array $config
 * @property int $width
 * @property int $position
 * @property Entity $entity
 * @property CampaignDashboard $dashboard
 * @property CampaignDashboardWidgetTag[] $dashboardWidgetTags
 * @property ?EntityType $entityType
 * @property ?Image $cardImage
 *
 * @method static self|Builder positioned()
 * @method static self|Builder onDashboard(?CampaignDashboard $dashboard = null)
 */
#[ObservedBy(CampaignDashboardWidgetObserver::class)]
class CampaignDashboardWidget extends Model
{
    use Blameable;
    use HasCampaign;
    use HasFactory;
    use LastSync;
    use Taggable;

    protected $fillable = [
        'campaign_id',
        'entity_id',
        'target_type',
        'target_id',
        'widget',
        'config',
        'position',
        'width',
        'dashboard_id',
        'entity_type_id',
    ];

    protected $casts = [
        'config' => 'array',
        'widget' => Widget::class,
    ];

    protected Paginator $cachedEntities;

    /**
     * @return BelongsTo<Entity, $this>
     */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<EntityType, $this>
     */
    public function entityType(): BelongsTo
    {
        return $this->belongsTo(EntityType::class);
    }

    /**
     * @return BelongsTo<CampaignDashboard, $this>
     */
    public function dashboard(): BelongsTo
    {
        return $this->belongsTo(CampaignDashboard::class, 'dashboard_id', 'id');
    }

    /**
     * @return BelongsToMany<
     *     Tag,
     *     $this,
     *     CampaignDashboardWidgetTag
     * >
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            Tag::class,
            'campaign_dashboard_widget_tags',
            'widget_id',
            'tag_id'
        )->using(CampaignDashboardWidgetTag::class)
            ->with('entity')
            ->has('entity');
    }

    /**
     * @return HasMany<CampaignDashboardWidgetTag, $this>
     */
    public function dashboardWidgetTags(): HasMany
    {
        return $this->hasMany(CampaignDashboardWidgetTag::class, 'widget_id', 'id');
    }

    /**
     * Get the column size
     */
    public function colSize(): int
    {
        if ($this->widget == Widget::Campaign || $this->widget == Widget::Onboarding) {
            return 12;
        }
        if (! empty($this->width)) {
            return $this->width;
        }

        return ($this->widget == Widget::Preview || $this->widget == Widget::Random || $this->widget == Widget::Gallery ||
            ($this->widget == Widget::Recent && $this->conf('singular')))
            ? 4 : 6;
    }

    /**
     * Get the column size for tablet devices
     */
    public function mdColSize(): int
    {
        if ($this->widget == Widget::Campaign || $this->widget == Widget::Onboarding) {
            return 12;
        }
        if (! empty($this->width)) {
            return max(6, $this->width);
        }

        return ($this->widget == Widget::Preview || $this->widget == Widget::Random || $this->widget == Widget::Gallery ||
            ($this->widget == Widget::Recent && $this->conf('singular')))
            ? 6 : 6;
    }

    public function scopePositioned(Builder $query): Builder
    {
        return $query->orderBy('position');
    }

    public function scopeOnDashboard(Builder $query, ?CampaignDashboard $dashboard = null): Builder
    {
        if (empty($dashboard)) {
            return $query->whereNull('dashboard_id');
        }

        return $query->where('dashboard_id', $dashboard->id);
    }

    /**
     * @param  string  $value
     */
    public function conf($value)
    {
        return Arr::get($this->config, $value, null);
    }

    /**
     * Copy a dashboard to another target
     */
    public function copyTo(CampaignDashboard $target)
    {
        $new = $this->replicate(['dashboard_id']);
        $new->dashboard_id = $target->id;
        $new->save();
        foreach ($this->dashboardWidgetTags as $tag) {
            $newTag = $tag->replicate(['widget_id']);
            $newTag->widget_id = $new->id;
            $newTag->save();
        }
    }

    public function hasAdvancedOptions(): bool
    {
        return $this->conf('attributes') == 1 ||
            $this->conf('members') == '1' ||
            $this->conf('entity-header') == '1' ||
            $this->conf('relations') == '1';
    }

    public function showAttributes(): bool
    {
        if ($this->conf('attributes') != '1') {
            return false;
        }
        if (! in_array($this->widget, [Widget::Preview, Widget::Recent, Widget::Random])) {
            return false;
        }
        if ($this->widget == Widget::Recent) {
            return true;
        }

        return ! empty($this->entity);
    }

    public function showRelations(): bool
    {
        if ($this->conf('relations') != '1') {
            return false;
        }
        if (! in_array($this->widget, [Widget::Preview, Widget::Recent, Widget::Random])) {
            return false;
        }
        if ($this->widget == Widget::Recent) {
            return true;
        }

        return ! empty($this->entity);
    }

    /*
     * Show members of families and organisations
     * @param Entity|null $entity
     * @return bool
     */
    public function showMembers(?Entity $entity = null): bool
    {
        if ($this->conf('members') !== '1') {
            return false;
        }
        if (! in_array($this->widget, [Widget::Preview, Widget::Recent, Widget::Random])) {
            return false;
        }
        $types = [
            EntityTypeCode::Family->id(),
            EntityTypeCode::Organisation->id(),
        ];

        // Preview, check the linked entity
        $entity = ! empty($entity) ? $entity : $this->entity;

        return $entity !== null && in_array($entity->typeId(), $types);
    }

    /**
     * Get the entities of a widget
     */
    public function entities(int $page = 1, int $perPage = 10)
    {
        if (isset($this->cachedEntities) && $this->cachedEntities->currentPage() === $page && $this->cachedEntities->perPage() === $perPage) {
            return $this->cachedEntities;
        }
        $base = new Entity;

        $excludedTypes = [];

        if ($this->filterUnmentioned()) {
            $base = $base->unmentioned()
                ->whereNotIn($base->getTable() . '.type_id', $excludedTypes);
        } elseif ($this->filterMentionless()) {
            $base = $base->mentionless()
                ->whereNotIn($base->getTable() . '.type_id', $excludedTypes);
        }
        // Get only non archived entities
        $base = $base->whereNull('entities.archived_at');
        $base = $base->select([
            'entities.id',
            'entities.campaign_id',
            'entities.child_type',
            'entities.status_id',
            'entities.name',
            'entities.is_private',
            'entities.type_id',
            'entities.entity_id',
            'entities.image_path',
            'entities.created_by',
            'entities.updated_by',
            'entities.updated_at',
            'entities.image_uuid',
        ]);
        if ($this->conf('singular')) {
            $base->select('entities.*');
        }

        // Ordering
        $order = Arr::get($this->config, 'order', null);
        if (empty($order)) {
            $base = $base->recentlyModified();
        } elseif ($order == 'oldest') {
            $base = $base->oldestModified();
        } else {
            [$field, $order] = explode('_', $order);
            $base = $base->orderBy($field, $order);
        }
        $relations = [
            'image:campaign_id,id,ext,focus_x,focus_y,version',
            'entityType:id,code,is_special,icon,campaign_id',
            'status',
        ];

        // Use the same canonical filter path as entity lists and saved bookmarks.
        if ($this->entityType && ! empty($this->config['filters']) && $this->entityType->isStandard()) {
            /** @var Character|mixed $model */
            $model = $this->entityType->getClass();

            /** @var FilterService $filterService */
            $filterService = app()->make('App\Services\FilterService');
            $filterService
                ->session(false)
                ->options($this->filterOptions())
                ->model($model)
                ->entityType($this->entityType)
                ->make('dashboard');

            $base = $base->filter($filterService->filters(), $this->entityType);
        }

        $this->cachedEntities = $base
            ->inTags($this->tags->pluck('id')->toArray())
            ->inTypes($this->entityType?->id)
            ->with($relations)
            ->simplePaginate($perPage, ['*'], 'page', $page);

        if ($this->conf('singular')) {
            $singularRelations = [
                'header',
                'mentions',
                'mentions.target',
                'mentions.target.tags:id,name,slug',
                'mentions.target.entityType:id,code,is_special,icon,campaign_id',
                'child' => fn ($child) => $child
                    ->morphWith(self::previewChildRelations())
                    ->morphWithCount([Conversation::class => ['participants']]),
            ];
            if ($this->showAttributes()) {
                $singularRelations[] = 'pinnedAttributes';
            }
            if ($this->showRelations()) {
                $singularRelations[] = 'pinnedRelations';
            }

            $this->cachedEntities->getCollection()->take(1)->loadMissing($singularRelations);
        }

        return $this->cachedEntities;
    }

    /**
     * Get a random entity
     * Todo: refactor this code with the code from the quick link?
     *
     * @throws BindingResolutionException
     */
    public function randomEntity()
    {
        $base = new Entity;

        if ($this->entityType) {
            if ($this->entityType->isCustom()) {
                $query = $base
                    ->filter($this->filterOptions())
                    ->inTags($this->tags->pluck('id')->toArray())
                    ->whereNotIn('entities.id', Dashboard::excluding())
                    ->inTypes($this->entityType->id);

                return $this->pickRandomEntity($query, ['image', 'entityType', 'header', 'status', 'tags']);
            }
            $model = $this->entityType->getClass();

            /** @var FilterService $filterService */
            $filterService = app()->make('App\Services\FilterService');
            $filterService->entityType($this->entityType);

            $filterService
                ->session(false)
                ->options($this->filterOptions())
                ->model($model)
                ->make('dashboard');

            $base = $base->filter($filterService->filters(), $this->entityType);
        }

        $query = $base
            ->inTags($this->tags->pluck('id')->toArray())
            ->whereNotIn('type_id', [EntityTypeCode::AttributeTemplate->id(), EntityTypeCode::Conversation->id(), EntityTypeCode::Tag->id()])
            ->whereNotIn('entities.id', Dashboard::excluding())
            ->inTypes($this->entityType?->id);

        return $this->pickRandomEntity($query, [
            'image',
            'entityType',
            'header',
            'status',
            'tags',
            'child' => fn ($child) => $child
                ->morphWith(self::previewChildRelations())
                ->morphWithCount([Conversation::class => ['participants']]),
        ]);
    }

    /**
     * Pick a single random entity using count + offset to avoid ORDER BY RAND() filesorts.
     */
    protected function pickRandomEntity(Builder $query, array $relations): ?Entity
    {
        $count = (clone $query)->count();
        if ($count === 0) {
            return null;
        }

        /** @var ?Entity $entity */
        $entity = $query
            ->with($relations)
            ->offset(random_int(0, $count - 1))
            ->limit(1)
            ->first();

        return $entity;
    }

    public static function previewChildRelations(): array
    {
        return [
            Quest::class => ['instigator'],
            Map::class => ['location.entity'],
            Conversation::class => [
                'messages' => fn ($query) => $query->with('participant')->orderByDesc('created_at')->limit(5),
            ],
        ];
    }

    /**
     * Get the widget filters
     */
    public function filterOptions(): array
    {
        if (empty($this->config['filters'])) {
            return [];
        }

        try {
            $filters = [];
            $segments = explode('&', $this->config['filters']);
            foreach ($segments as $segment) {
                $params = explode('=', $segment);
                $name = $params[0];
                if (Str::endsWith($name, '[]')) {
                    $filters[mb_substr($name, 0, -2)][] = $params[1];

                    continue;
                }
                $filters[$params[0]] = $params[1];
            }

            return $filters;
        } catch (Exception $e) {
            // Log::error('Widget error:' . $e->getMessage());
            return [];
        }
    }

    /**
     * A way to set the entity, typically for the random widget
     */
    public function setEntity(Entity $entity): self
    {
        $this->entity = $entity;

        return $this;
    }

    public function widgetIcon(): string
    {
        if ($this->widget === Widget::Recent) {
            return 'fa-regular fa-list';
        } elseif ($this->widget === Widget::Header) {
            return 'fa-regular fa-heading';
        } elseif ($this->widget === Widget::Preview) {
            return 'fa-regular fa-align-justify';
        } elseif ($this->widget === Widget::Calendar) {
            return 'fa-regular fa-calendar-days';
        } elseif ($this->widget === Widget::Random) {
            return 'fa-regular fa-dice-d20';
        } elseif ($this->widget === Widget::Campaign) {
            return 'fa-regular fa-th-list';
        } elseif ($this->widget === Widget::Welcome) {
            return 'fa-regular fa-party-horn';
        } elseif ($this->widget === Widget::Onboarding) {
            return 'fa-regular fa-calendar-check';
        } elseif ($this->widget === Widget::Gallery) {
            return 'fa-regular fa-images';
        }

        return 'fa-regular fa-question-circle';
    }

    public function customClass(): string
    {
        if (empty($this->conf('class'))) {
            return '';
        }

        return (string) $this->conf('class');
    }

    public function customSize(): string
    {
        if (empty($this->conf('size'))) {
            return 'h3';
        }

        return (string) $this->conf('size');
    }

    protected function filterUnmentioned(): bool
    {
        return Arr::get($this->config, 'adv_filter') === 'unmentioned';
    }

    protected function filterMentionless(): bool
    {
        return Arr::get($this->config, 'adv_filter') === 'mentionless';
    }

    /**
     * Determine if a widget is visible. This is a simple check on the linked entity, if there is one.
     */
    public function visible(): bool
    {
        if ($this->widget === Widget::Onboarding && auth()->check() && auth()->user()->cant('update', $this->campaign)) {
            return false;
        }

        // Not linked to an entity, easy
        if (empty($this->entity_id)) {
            return true;
        }

        // Linked but no entity or no child? Permission issue or deleted entity
        return ! empty($this->entity);
    }

    public function noGuest(): bool
    {
        return $this->widget == Widget::Onboarding;
    }

    /**
     * Some
     */
    public function missingEntity(): bool
    {
        return in_array($this->widget, [
            Widget::Calendar,
            Widget::Preview,
            Widget::Unmentioned,
        ]) && empty($this->entity);
    }

    public function setupClass(): string
    {
        return match ($this->widget) {
            Widget::Calendar => 'bg-green-100 text-green-800',
            Widget::Recent => 'bg-blue-100 text-blue-700',
            Widget::Random => 'bg-amber-100 text-amber-700',
            Widget::Preview => 'bg-violet-100 text-violet-800',
            Widget::Campaign => 'bg-red-100 text-red-700',
            Widget::Gallery => 'bg-fuchsia-100 text-fuchsia-800',
            default => 'bg-base-200 text-neutral-content',
        };
    }
}
