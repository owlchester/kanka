<?php

namespace App\Models;

use App\Enums\Visibility;
use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasEntry;
use App\Models\Concerns\HasSuggestions;
use App\Models\Concerns\HasVisibility;
use App\Models\Concerns\Sanitizable;
use App\Observers\TimelineElementObserver;
use App\Services\Search\SearchIndex;
use App\Services\Search\SearchText;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Laravel\Scout\Searchable;

/**
 * Class TimelineElement
 *
 * @property int $id
 * @property int $timeline_id
 * @property int $era_id
 * @property ?int $entity_id
 * @property string $name
 * @property string $date
 * @property int $position
 * @property string $colour
 * @property string $icon
 * @property bool $use_entity_entry
 * @property bool $is_collapsed
 * @property bool $use_event_date
 * @property Timeline $timeline
 * @property TimelineEra $era
 * @property Entity $entity
 *
 * @method static self|Builder ordered()
 */
#[ObservedBy(TimelineElementObserver::class)]
class TimelineElement extends Model
{
    use Blameable;
    use HasEntry;
    use HasFactory;
    use HasSuggestions;
    use HasVisibility;
    use Sanitizable;
    use Searchable;

    protected $fillable = [
        'timeline_id',
        'era_id',
        'entity_id',
        'name',
        'entry',
        'position',
        'colour',
        'visibility_id',
        'icon',
        'date',
        'is_collapsed',
        'use_entity_entry',
        'use_event_date',
    ];

    public $casts = [
        'visibility_id' => Visibility::class,
        'use_entity_entry' => 'boolean',
        'use_event_date' => 'boolean',
        'is_collapsed' => 'boolean',
    ];

    protected array $sanitizable = [
        'name',
        'date',
        'icon',
    ];

    /**
     * @return BelongsTo<Timeline, $this>
     */
    public function timeline(): BelongsTo
    {
        return $this->belongsTo(Timeline::class, 'timeline_id');
    }

    /**
     * @return BelongsTo<TimelineEra, $this>
     */
    public function era(): BelongsTo
    {
        return $this->belongsTo(TimelineEra::class, 'era_id');
    }

    /**
     * @return BelongsTo<Entity, $this>
     */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'entity_id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->with('entity.child')
            ->orderBy('position');
    }

    public function elementName(): string
    {
        if (! empty($this->entity_id)) {
            return $this->entity->name ?? __('crud.history.unknown');
        }

        return $this->name;
    }

    public function displayDate(): ?string
    {
        if ($this->use_event_date && $this->entity?->child instanceof Event) {
            return $this->entity->child->date ?? $this->date;
        }

        return $this->date;
    }

    public function mentionName(): string
    {
        if (! empty($this->name)) {
            return strip_tags(htmlentities($this->name));
        }

        return strip_tags($this->entity?->name);
    }

    /**
     * For legacy tinymce editor
     */
    public function hasEntity(): bool
    {
        return false;
    }

    public function collapsed(): bool
    {
        return $this->is_collapsed;
    }

    /**
     * Check if the element has an entity, but it's not accessible (permission issue for non-admins)
     */
    public function invisibleEntity(): bool
    {
        if (empty($this->entity_id)) {
            return false;
        }

        return empty($this->entity);
    }

    /**
     * @return BelongsToMany<
     *     User,
     *     $this,
     *     EntityUser
     * >
     */
    public function editingUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'entity_user')
            ->using(EntityUser::class)
            ->withPivot('type_id');
    }

    /**
     * List of entities that mention this entity
     *
     * @return MorphMany<EntityMention, $this>
     */
    public function mentions(): MorphMany
    {
        return $this->morphMany(EntityMention::class, 'mentionable');
    }

    public function visible(): bool
    {
        if (empty($this->entity_id)) {
            return true;
        }

        return $this->entity && ! $this->entity->isMissingChild();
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
        return SearchIndex::forCampaign($this->timeline->campaign_id ?? $this->timeline->entity->campaign_id ?? null);
    }

    public function shouldBeSearchable(): bool
    {
        return (bool) $this->timeline?->entity?->campaign?->canUseFullTextSearch();
    }

    protected function makeAllSearchableUsing($query)
    {
        $query
            ->select([$this->getTable() . '.*', 'entities.id as entity_id'])
            ->leftJoin('timelines', 'timelines.id', '=', 'timeline_elements.timeline_id')
            ->leftJoin('entities', function ($join) {
                $join->on('entities.entity_id', $this->getTable() . '.id');
            })
            ->has('timeline')
            ->has('timeline.entity')
            ->with(['timeline', 'timeline.entity', 'timeline.entity.campaign']);

        if (config('entities.fulltext_premium_only', false)) {
            $query
                ->join('campaigns', 'timelines.campaign_id', '=', 'campaigns.id')
                ->where('campaigns.boost_count', '>=', 4);
        }

        return $query;
    }

    public function toSearchableArray()
    {
        if (! $this->timeline || ! $this->timeline->entity) {
            return [];
        }

        return [
            'campaign_id' => $this->timeline->entity->campaign_id,
            'entity_id' => $this->timeline->entity->id,
            'name' => $this->name,
            'type' => 'timeline_element',
            'entry' => SearchText::truncate($this->entry),
        ];
    }
}
