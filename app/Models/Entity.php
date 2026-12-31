<?php

namespace App\Models;

use App\Enums\EntityTypeCode;
use App\Facades\CampaignLocalization;
use App\Models\Concerns\Acl;
use App\Models\Concerns\Blameable;
use App\Models\Concerns\EntityLogs;
use App\Models\Concerns\EntityType;
use App\Models\Concerns\HasCampaign;
use App\Models\Concerns\HasEntry;
use App\Models\Concerns\HasLocations;
use App\Models\Concerns\HasMentions;
use App\Models\Concerns\HasReminder;
use App\Models\Concerns\HasSuggestions;
use App\Models\Concerns\LastSync;
use App\Models\Concerns\Paginatable;
use App\Models\Concerns\Sanitizable;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\SortableTrait;
use App\Models\Concerns\Taggable;
use App\Models\Concerns\Templatable;
use App\Models\Concerns\TouchSilently;
use App\Models\Relations\EntityRelations;
use App\Models\Scopes\EntityScopes;
use App\Observers\EntityObserver;
use App\Services\Entity\CustomStatusAssignmentService;
use App\Services\Images\Img;
use App\Services\Search\SearchIndex;
use App\Services\Search\SearchText;
use App\Services\SpoilerService;
use Carbon\Carbon;
use Collator;
use Exception;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable as Scout;
use Staudenmeir\LaravelAdjacencyList\Eloquent\HasRecursiveRelationships;

/**
 * Class Entity
 *
 * @property int $id
 * @property ?int $entity_id
 * @property ?string $child_type
 * @property string $name
 * @property ?string $type
 * @property ?string $entry
 * @property int $type_id
 * @property int $created_by
 * @property int $updated_by
 * @property int $deleted_by
 * @property bool|int $is_private
 * @property bool|int $is_attributes_private
 * @property bool $is_claimable
 * @property string $tooltip
 * @property ?string $header_image
 * @property ?string $image_uuid
 * @property ?string $header_uuid
 * @property ?string $marketplace_uuid
 * @property ?int $parent_id
 * @property ?int $focus_x
 * @property ?int $focus_y
 * @property ?int $status_id
 * @property ?string $image_path
 * @property string $source
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon $deleted_at
 * @property ?Carbon $archived_at
 */
#[ObservedBy(EntityObserver::class)]
class Entity extends Model
{
    /**
     * Sources representing entities explicitly created by a user (excluding seeded starter/onboarding entities).
     */
    public const USER_CREATED_SOURCES = ['user', 'onboarding_widget'];

    public const CREATION_FIELDS = [
        'name',
        'is_private',
        'type',
        'parent_id',
        'status_id',
        'header_image',
        'image_uuid',
        'header_uuid',
    ];

    use Acl;
    use Blameable;
    use EntityLogs;
    use EntityRelations;
    use EntityScopes;
    use EntityType;
    use HasCampaign;
    use HasEntry;
    use HasLocations;
    use HasMentions;
    use HasRecursiveRelationships;
    use HasReminder;
    use HasSuggestions;
    use LastSync;
    use Paginatable;
    use Sanitizable;
    use Scout;
    use Searchable;
    use SoftDeletes;
    use SortableTrait;
    use Taggable;
    use Templatable;
    use TouchSilently;

    protected static function booted(): void
    {
        static::creating(function (self $entity): void {
            // Privacy is only configurable by campaign admins, so regular
            // entity creation may submit a null value.
            if ($entity->is_private === null) {
                $entity->is_private = false;
            }
        });

        static::forceDeleting(function (self $entity): void {
            $entity->conversationParticipants()->delete();
            $entity->conversationMessages()->update(['participant_type' => null, 'participant_id' => null]);
        });
    }

    public function save(array $options = [])
    {
        return app(CustomStatusAssignmentService::class)
            ->save($this, fn () => parent::save($options));
    }

    protected $fillable = [
        'campaign_id',
        'name',
        'is_private',
        'is_attributes_private',
        'header_image',
        'image_uuid',
        'header_uuid',
        'is_template',
        'is_claimable',
        'type',
        'entry',
        'parent_id',
        'status_id',
        'source',
    ];

    protected $attributes = [
        'is_private' => false,
        'is_template' => false,
        'is_attributes_private' => false,
        'is_claimable' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_private' => 'boolean',
            'is_attributes_private' => 'boolean',
            'is_template' => 'boolean',
            'is_claimable' => 'boolean',
        ];
    }

    protected array $sanitizable = [
        'type',
    ];

    protected string $tagPivotName = 'entity_tags';

    /** @var array Searchable fields */
    protected array $searchableColumns = [
        'name',
    ];

    /** @var string[] Fields that can be used to order by */
    protected array $sortable = [
        'name',
        'type',
        'type_id',
        'deleted_at',
    ];

    /**
     * Get the entity's legacy child model.
     *
     * @return MorphTo<Model, $this>
     */
    public function child(): MorphTo
    {
        return $this->morphTo('child', 'child_type', 'entity_id');
    }

    /**
     * Preview of the entity with mapped mentions. For map markers
     */
    public function mappedPreview(Campaign $campaign): string
    {
        if ($campaign->boosted()) {
            $boostedTooltip = strip_tags(SpoilerService::strip((string) $this->tooltip));
            if (! empty(mb_trim($boostedTooltip))) {
                $text = SpoilerService::strip($this->parsedEntry());

                return (string) strip_tags($text);
            }
        }
        if (! $this->hasEntry()) {
            return '';
        }

        return Str::limit(strip_tags(SpoilerService::strip($this->parsedEntry())), 500);
    }

    /**
     * @return string
     */
    public function url(string $action = 'show', array $options = [])
    {
        $campaign = CampaignLocalization::getCampaign();
        try {
            if ($action == 'index') {
                return route('entities.index', [$campaign, $this->entityType]);
            } elseif ($action === 'show') {
                return route('entities.show', [$campaign, $this] + $options);
            } elseif ($action === 'edit') {
                return route('entities.edit', [$campaign, $this] + $options);
            }
            $routeOptions = array_merge([$campaign, $this->entity_id], $options);

            return route($this->entityType->pluralCode() . '.' . $action, $routeOptions);
        } catch (Exception $e) {
            return route('dashboard', $campaign);
        }
    }

    /**
     * Get the entity's type id
     */
    public function typeId()
    {
        return $this->type_id;
    }

    public function isType(array|int $types): bool
    {
        if (! is_array($types)) {
            $types = [$types];
        }

        return in_array($this->type_id, $types);
    }

    /**
     * Get the image (or default image) of an entity
     *
     * @param  int  $width  = 200
     */
    public function thumbnail(int $width = 400, ?int $height = null, string $field = 'header_image'): string
    {
        if (empty($this->$field)) {
            return '';
        }

        return Img::for($this->$field)->crop($width, $height ?? $width)->url();
    }

    /**
     * If an entity has entity files
     */
    public function hasFiles(): bool
    {
        return $this->type_id != EntityTypeCode::Bookmark->id();
    }

    public function hasHeaderImage(): bool
    {
        if (! empty($this->header_image)) {
            return true;
        }

        return ! empty($this->header_uuid) && ! empty($this->header);
    }

    /**
     * Determine if an entity has an image that can be shown. This can be either uploaded
     * directly on them, or from the gallery
     */
    public function hasImage(bool $boosted = false): bool
    {
        return ! empty($this->image_path) || ! empty($this->image);
    }

    public function hasLinks(): bool
    {
        return $this->links()->count() > 0;
    }

    /**
     * Get the entity background header image
     */
    public function getHeaderUrl(int $width = 1200, int $height = 400): ?string
    {
        if (! empty($this->header_image)) {
            return $this->thumbnail($width, $height, 'header_image');
        }

        if (empty($this->header)) {
            return null;
        }

        return $this->header->getUrl($width, $height);
    }

    /**
     * Determine if an entity has pinned elements to display
     */
    public function hasPins(): bool
    {
        if ($this->pinnedRelations->isNotEmpty()) {
            return true;
        }
        if ($this->starredAttributes()->isNotEmpty()) {
            return true;
        }

        return (bool) ($this->pinnedFiles->isNotEmpty());
    }

    /**
     * @return array|string[]
     */
    public function postPositionOptions(?int $position = null): array
    {
        $options = $position ? [
            '' => __('posts.position.dont_change'),
        ] : [];

        $layers = $this->posts->sortBy('position');
        $hasFirst = false;
        foreach ($layers as $layer) {
            if (! $hasFirst) {
                $hasFirst = true;
                $options[$layer->position < 0 ? $layer->position - 1 : 1] = __('posts.position.first');
            }
            $key = $layer->position > 0 ? $layer->position + 1 : $layer->position;
            $lang = __('maps/layers.placeholders.position_list', ['name' => $layer->name]);
            if (config('app.debug')) {
                $lang .= ' (' . $key . ')';
            }
            $options[$key] = $lang;
        }

        // Didn't have a first option added, add one now
        if (! $hasFirst) {
            $options[1] = __('posts.position.first');
        }

        // If is the last position remove last+1 position from the options array
        /*if ($position == array_key_last($options) - 1 && count($options) > 1) {
            array_pop($options);
        }*/
        return $options;
    }

    public function export(): array
    {
        $fields = [
            'id',
            'entity_id',
            'parent_id',
            'type_id',
            'name',
            'type',
            'entry',
            'is_private',
            'tooltip',
            'is_template',
            'is_attributes_private',
            'focus_x',
            'focus_y',
            'created_at',
            'updated_at',
            'created_by',
            'updated_by',
            'image_path',
            'image_uuid',
            'header_image',
            'header_uuid',
            'marketplace_uuid',
            'status_id',
        ];
        $data = [];
        foreach ($fields as $field) {
            $data[$field] = $this->$field;
        }

        // Entity relations
        $relations = [
            'entityTags', 'relationships', 'posts', 'abilities', 'reminders',
            'entityAttributes', 'assets', 'mentions', 'inventories', 'entityLocations',
        ];
        foreach ($relations as $relation) {
            foreach ($this->$relation as $model) {
                if ($relation === 'abilities' && empty($model->ability)) {
                    continue;
                }
                if ($relation === 'inventories' && empty($model->item)) {
                    continue;
                }
                // here
                if (method_exists($model, 'exportFields')) {
                    $export = [];
                    foreach ($model->exportFields() as $field) {
                        $export[$field] = $model->$field;
                    }
                    $data[$relation][] = $export;
                } elseif (method_exists($model, 'export')) {
                    $data[$relation][] = $model->export();
                } else {
                    $data[$relation][] = $model->toArray();
                }
            }
        }

        return $data;
    }

    /**
     * List of inventory items, group by alphabetical position
     */
    public function orderedInventory(): Collection
    {
        $inventory = [];
        $items = $this->inventories()->with(['image', 'item', 'item.entity', 'item.entity.image'])->get();
        foreach ($items as $item) {
            if ($item->item_id && (empty($item->item) || empty($item->item->entity))) {
                continue;
            }
            $position = $item->position ?: __('entities/inventories.default_position');
            $inventory[$position][] = $item;
        }

        // We want the inventory ordered by position, then by item name
        $collator = new Collator(app()->getLocale());
        $positions = array_keys($inventory);
        $collator->asort($positions);

        $ordered = [];
        foreach ($positions as $position) {
            $items = new Collection($inventory[$position]);
            $ordered[$position] = $items->sortBy(function ($model) {
                /** @var Inventory $model */
                return [
                    (int) ($model->sort_order ?? 0),
                    mb_strtolower($model->itemName()),
                ];
            });
        }

        return new Collection($ordered);
    }

    public function hasChild(): bool
    {
        return $this->entityType->isStandard();
    }

    public function isMissingChild(): bool
    {
        return $this->entityType->isStandard() && empty($this->child);
    }

    /**
     * Get the status key from category_statuses
     */
    public function statusKey(): ?string
    {
        return $this->status?->key;
    }

    /**
     * Get the CSS class for the entity's current status
     */
    public function statusClass(): string
    {
        $status = $this->status;

        return $status !== null ? $this->entityType->code . '-' . $status->key : '';
    }

    /**
     * Generate the entity's body css classes
     */
    public function bodyClasses(): string
    {
        $classes = [
            'kanka-entity-' . $this->id,
            'kanka-entity-' . $this->entityType->code,
        ];

        $classes[] = 'kanka-type-' . Str::slug($this->type);

        foreach ($this->tags as $tag) {
            $classes[] = 'kanka-tag-' . $tag->id;
            $classes[] = 'kanka-tag-' . $tag->slug;

            if ($tag->tag_id) {
                $classes[] = 'kanka-tag-' . $tag->tag_id;
            }
        }

        // Entity status flag
        $statusClass = $this->statusClass();
        if ($statusClass !== '') {
            $classes[] = $statusClass;
        }

        if ($this->is_private) {
            $classes[] = 'kanka-entity-private';
        }

        if ($this->archived_at) {
            $classes[] = 'kanka-entity-archived';
        }

        if ($this->hasHeaderImage()) {
            $classes[] = 'entity-with-banner';
        }

        return (string) implode(' ', $classes);
    }

    /**
     * Get the value used to index the model.
     */
    public function getScoutKey()
    {
        return $this->getTable() . '_' . $this->id;
    }

    /**
     * Get the name of the index associated with the model.
     */
    public function searchableAs(): string
    {
        return SearchIndex::forCampaign($this->campaign_id);
    }

    public function shouldBeSearchable(): bool
    {
        return (bool) $this->campaign?->canUseFullTextSearch();
    }

    protected function makeAllSearchableUsing($query)
    {
        if (config('entities.fulltext_premium_only', false)) {
            $query
                ->select($this->getTable() . '.*')
                ->join('campaigns', $this->getTable() . '.campaign_id', '=', 'campaigns.id')
                ->where('campaigns.boost_count', '>=', 4);
        }

        return $query->with('campaign');
    }

    public function toSearchableArray()
    {
        return [
            'campaign_id' => $this->campaign_id,
            'entity_id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'entry' => SearchText::truncate($this->entry),
        ];
    }

    public function getLocationPivotTableName(): string
    {
        return 'entity_locations';
    }
}
