<?php

namespace App\Models;

use App\Enums\Visibility;
use App\Models\Concerns\Blameable;
use App\Models\Concerns\HasEntry;
use App\Models\Concerns\HasSuggestions;
use App\Models\Concerns\HasVisibility;
use App\Models\Concerns\Sanitizable;
use App\Models\Concerns\SimpleSortableTrait;
use App\Services\Search\SearchIndex;
use App\Services\Search\SearchText;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Laravel\Scout\Searchable;

/**
 * Class QuestCharacter
 *
 * @property int $entity_id
 * @property string $name
 * @property int $quest_id
 * @property string $entry
 * @property string $role
 * @property string $colour
 * @property bool $copy_entity_entry
 * @property Quest|null $quest
 * @property ?Entity $entity
 */
class QuestElement extends Model
{
    use Blameable;
    use HasEntry;
    use HasFactory;
    use HasSuggestions;
    use HasVisibility;
    use Sanitizable;
    use Searchable;
    use SimpleSortableTrait;

    protected $fillable = [
        'quest_id',
        'name',
        'entity_id',
        'entry',
        'copy_entity_entry',
        'role',
        'colour',
        'visibility_id',
    ];

    public $casts = [
        'visibility_id' => Visibility::class,
        'copy_entity_entry' => 'boolean',
    ];

    protected $attributes = [
        'copy_entity_entry' => false,
    ];

    protected array $sanitizable = [
        'name',
        'role',
        'colour',
    ];

    /**
     * @return BelongsTo<Quest, $this>
     */
    public function quest(): BelongsTo
    {
        return $this->belongsTo(Quest::class, 'quest_id');
    }

    /**
     * @return BelongsTo<Entity, $this>
     */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'entity_id');
    }

    public function colourClass(): string
    {
        if (empty($this->colour)) {
            return 'bg-none';
        }

        return $this->colour == 'grey' ? 'bg-gray' : 'bg-' . $this->colour;
    }

    public function name(): string
    {
        if (empty($this->name) && $this->entity) {
            return $this->entity->name;
        }

        return (string) $this->name;
    }

    /**
     * For the legacy editor
     */
    public function hasEntity(): bool
    {
        return false;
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
        return SearchIndex::forCampaign($this->quest->campaign_id ?? $this->quest?->entity?->campaign_id);
    }

    public function shouldBeSearchable(): bool
    {
        return (bool) $this->quest?->entity?->campaign?->canUseFullTextSearch();
    }

    protected function makeAllSearchableUsing($query)
    {
        $query
            ->select([$this->getTable() . '.*', 'entities.id as entity_id'])
            ->leftJoin('quests', 'quests.id', '=', 'quest_elements.quest_id')
            ->leftJoin('entities', function ($join) {
                $join->on('entities.entity_id', $this->getTable() . '.id');
            })
            ->has('quest')
            ->has('quest.entity')
            ->with(['quest', 'quest.entity', 'quest.entity.campaign']);

        if (config('entities.fulltext_premium_only', false)) {
            $query
                ->join('campaigns', 'quests.campaign_id', '=', 'campaigns.id')
                ->where('campaigns.boost_count', '>=', 4);
        }

        return $query;
    }

    public function toSearchableArray()
    {
        if (! $this->quest || ! $this->quest->entity) {
            return [];
        }

        return [
            'campaign_id' => $this->quest->entity->campaign_id,
            'entity_id' => $this->quest->entity->id,
            'name' => $this->name,
            'type' => 'quest_element',
            'entry' => SearchText::truncate($this->entry),
        ];
    }
}
