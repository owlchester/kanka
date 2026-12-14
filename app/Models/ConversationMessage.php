<?php

namespace App\Models;

use App\Enums\ConversationMessageKind;
use App\Enums\ConversationTarget;
use App\Enums\Permission;
use App\Models\Concerns\Blameable;
use App\Models\Concerns\LastSync;
use App\Observers\ConversationMessageObserver;
use App\Services\Permissions\EntityPermission;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;

/**
 * Class ConversationMessage
 *
 * @property int $id
 * @property int $conversation_id
 * @property int $participant_id
 * @property string $message
 * @property ConversationMessageKind|null $kind
 * @property string|null $in_game_date
 * @property int|null $location_entity_id
 * @property bool $is_whisper
 * @property array<string, mixed>|null $metadata
 * @property Entity|null $locationEntity
 * @property Collection<int, User> $recipients
 * @property Entity|User|null $participant
 * @property string|null $participant_type
 * @property Conversation $conversation
 * @property Carbon $created_at
 */
#[ObservedBy(ConversationMessageObserver::class)]
class ConversationMessage extends Model
{
    use Blameable;
    use HasFactory;
    use LastSync;

    protected $fillable = [
        'conversation_id',
        'created_by',
        'participant_id',
        'participant_type',
        'kind',
        'in_game_date',
        'location_entity_id',
        'is_whisper',
        'metadata',
        'message',
    ];

    protected $casts = [
        'kind' => ConversationMessageKind::class,
        'is_whisper' => 'boolean',
        'metadata' => 'array',
    ];

    /**
     * Fields that can be filtered on
     *
     * @var array
     */
    protected $filterableColumns = [
        'conversation_id',
        'created_at',
        'created_by',
    ];

    /** @return MorphTo<Model, $this> */
    public function participant(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }

    /**
     * @return BelongsTo<Entity, $this>
     */
    public function locationEntity(): BelongsTo
    {
        return $this->belongsTo(Entity::class, 'location_entity_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'conversation_message_recipients',
            'conversation_message_id',
            'user_id'
        );
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->where('is_whisper', false);
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('is_whisper', false)
                ->orWhere('created_by', $user->id)
                ->orWhereHas('recipients', fn (Builder $r) => $r->where('users.id', $user->id));
        });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWithThreadDetails(Builder $query): Builder
    {
        return $query->with(self::threadDetails());
    }

    public static function threadDetails(): array
    {
        return [
            'participant' => fn (MorphTo $morph) => $morph->morphWith([
                Entity::class => ['image', 'entityType'],
            ]),
            'locationEntity.image',
            'locationEntity.header',
            'locationEntity.entityType',
            'recipients:id,name',
        ];
    }

    public function visibleParticipant(Campaign $campaign, ?User $viewer): Entity|User|null
    {
        $participant = $this->participant;

        return $participant instanceof Entity
            ? $this->visibleEntity($participant, $campaign, $viewer)
            : $participant;
    }

    public function visibleLocation(Campaign $campaign, ?User $viewer): ?Entity
    {
        return $this->visibleEntity($this->locationEntity, $campaign, $viewer);
    }

    private function visibleEntity(?Entity $entity, Campaign $campaign, ?User $viewer): ?Entity
    {
        if (! $entity || $entity->campaign_id !== $campaign->id) {
            return null;
        }

        return app(EntityPermission::class)->canEntity($entity, Permission::View, $viewer, $campaign)
            ? $entity
            : null;
    }

    public function isVisibleTo(?User $user): bool
    {
        if (! $this->is_whisper) {
            return true;
        }

        if (! $user) {
            return false;
        }

        if ($this->created_by === $user->id) {
            return true;
        }

        return $this->relationLoaded('recipients')
            ? $this->recipients->contains('id', $user->id)
            : $this->recipients()->where('users.id', $user->id)->exists();
    }

    /**
     * @return int|null
     */
    public function target()
    {
        return $this->participant_type === Entity::class ? ConversationTarget::entities->value : ($this->participant_type === User::class ? ConversationTarget::users->value : null);
    }

    /**
     * @return string|null
     */
    public function author()
    {
        return $this->participant;
    }

    public function authorID(): ?int
    {
        return $this->participant_id;
    }

    public function isMine(): bool
    {
        return Auth::check() && $this->created_by == Auth::user()->id;
    }

    /**
     * Define the fields unique to this model that can be used on filters
     *
     * @return string[]
     */
    public function filterableColumns(): array
    {
        return [
        ];
    }
}
