<?php

namespace App\Models;

use App\Enums\EntityEventTypes;
use App\Enums\Visibility;
use App\Models\Concerns\Acl;
use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasEntry;
use App\Models\Concerns\HasLocation;
use App\Models\Concerns\HasReminder;
use App\Models\Concerns\HasVisibility;
use App\Models\Concerns\Paginatable;
use App\Models\Concerns\Sanitizable;
use App\Models\Concerns\SortableTrait;
use App\Models\Concerns\Taggable;
use App\Models\Concerns\Templatable;
use App\Models\Concerns\TouchSilently;
use App\Observers\PostObserver;
use App\Services\MentionsService;
use App\Services\Search\SearchIndex;
use App\Services\Search\SearchText;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Laravel\Scout\Searchable;

/**
 * Class Post
 *
 * @property int $id
 * @property int $entity_id
 * @property string $name
 * @property string $value
 * @property string $entry
 * @property Visibility $visibility_id
 * @property ?int $layout_id
 * @property ?string $marketplace_uuid
 * @property int $deleted_by
 * @property bool $is_template
 * @property int $position
 * @property array $settings
 * @property ?Entity $entity
 * @property PostLayout|null $layout
 * @property EntityMention[]|Collection $mentions
 * @property PostPermission[]|Collection $permissions
 * @property ImageMention[]|Collection $imageMentions
 * @property PostTag[] $postTags
 * @property Carbon $deleted_at
 *
 * @method static Builder|self pinned()
 */
#[ObservedBy(PostObserver::class)]
class Post extends Model
{
    use Acl;
    use Blameable;
    use HasEntry;
    use HasFactory;
    use HasLocation;
    use HasReminder;
    use HasVisibility;
    use Paginatable;
    use Sanitizable;
    use Searchable;
    use SoftDeletes;
    use SortableTrait;
    use Taggable;
    use Templatable;
    use TouchSilently;

    protected $fillable = [
        'entity_id',
        'name',
        'entry',
        'created_by',
        'is_pinned',
        'position',
        'visibility_id',
        'settings',
        'location_id',
        'layout_id',
        'is_template',
    ];

    /** @var string[] Fields that can be used to order by */
    protected array $sortable = [
        'name',
        'deleted_at',
    ];

    /** @var array<string, string> */
    public $casts = [
        'settings' => 'array',
        'visibility_id' => Visibility::class,
        'is_template' => 'boolean',
    ];

    protected array $sanitizable = [
        'name',
    ];

    /**
     * @return BelongsTo<Entity, $this>
     */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'entity_id');
    }

    /**
     * @return BelongsTo<PostLayout, $this>
     */
    public function layout(): BelongsTo
    {
        return $this->belongsTo(PostLayout::class, 'layout_id');
    }

    /**
     * @return HasMany<PostPermission, $this>
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(PostPermission::class, 'post_id', 'id');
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

    /**
     * List of images that mention this entity
     *
     * @return HasMany<ImageMention, $this>
     */
    public function imageMentions(): HasMany
    {
        return $this->hasMany(ImageMention::class, 'post_id', 'id');
    }

    /**
     * Copy a post to another target
     */
    public function copyTo(Entity $target, bool $sameCampaign): Post
    {
        $without = ['entity_id', 'created_by', 'updated_by', 'is_template'];
        if (! $sameCampaign) {
            $without[] = 'location_id';
        }
        $new = $this->replicate($without);
        $new->entity_id = $target->id;
        $new->created_by = auth()->user()->id;
        /** @var MentionsService $mentionsService */
        $mentionsService = app()->make(MentionsService::class);

        $newEntry = $mentionsService->mapCopiedEntry($new->entry);
        $new->entry = $newEntry;
        $new->saveQuietly();

        if (! $sameCampaign) {
            return $new;
        }
        foreach ($this->permissions as $perm) {
            $newPerm = $perm->replicate(['post_id']);
            $newPerm->post_id = $new->id;
            $newPerm->save();
        }
        foreach ($this->postTags as $tag) {
            $newTag = $tag->replicate(['post_id']);
            $newTag->post_id = $new->id;
            $newTag->save();
        }

        return $new;
    }

    /**
     * @return HasMany<PostTag, $this>
     */
    public function postTags(): HasMany
    {
        return $this->hasMany(PostTag::class, 'post_id', 'id');
    }

    public function export(): array
    {
        $post = $this->toArray();
        if (array_key_exists('post_tags', $post)) {
            foreach ($post['post_tags'] as $postTag) {
                $post['postTags'][] = ['tag_id' => $postTag['tag_id']];
            }
            unset($post['post_tags']);
        }

        return $post;
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderBy('position');
    }

    public function collapsed(): bool
    {
        return Arr::get($this->settings, 'collapsed', false);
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
        return $this->belongsToMany(User::class, 'entity_user', 'post_id')
            ->using(EntityUser::class)
            ->withPivot('type_id');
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
        return SearchIndex::forCampaign($this->entity?->campaign_id);
    }

    public function shouldBeSearchable(): bool
    {
        return (bool) $this->entity?->campaign?->canUseFullTextSearch();
    }

    protected function makeAllSearchableUsing($query)
    {
        $query
            ->select([$this->getTable() . '.*', 'entities.id as entity_id', 'entities.campaign_id as campaign_id'])
            ->leftJoin('entities', $this->getTable() . '.entity_id', '=', 'entities.id')
            ->has('entity')
            ->with('entity.campaign');

        if (config('entities.fulltext_premium_only', false)) {
            $query
                ->join('campaigns', 'entities.campaign_id', '=', 'campaigns.id')
                ->where('campaigns.boost_count', '>=', 4);
        }

        return $query;
    }

    public function toSearchableArray()
    {
        if (! $this->entity) {
            return [];
        }

        return [
            'campaign_id' => $this->entity->campaign_id,
            'entity_id' => $this->entity_id,
            'name' => $this->name,
            'type' => 'post',
            'entry' => SearchText::truncate($this->entry),
        ];
    }

    /**
     * @return MorphMany<Reminder, $this>
     */
    public function reminders(): MorphMany
    {
        return $this->morphMany(Reminder::class, 'remindable');
    }

    /**
     * @return MorphMany<EntityLog, $this>
     */
    public function logs(): MorphMany
    {
        return $this->morphMany(EntityLog::class, 'parent');
    }

    /**
     * Calendar Date Events are used by Journals and Quests to link them directly to a calendar
     */
    public function calendarDateEvents(): MorphMany
    {
        return $this->reminders()
            ->with('calendar')
            ->has('calendar')
            ->calendarDate();
    }

    /**
     * @return MorphOne<Reminder, $this>
     */
    public function calendarDate(): MorphOne
    {
        return $this->morphOne(Reminder::class, 'remindable')
            ->with('calendar')
            ->has('calendar')
            ->where('type_id', EntityEventTypes::calendarDate);
    }

    public function elapsedEvents(): MorphMany
    {
        return $this->reminders()->with('calendar')->whereNotNull('type_id');
    }
}
