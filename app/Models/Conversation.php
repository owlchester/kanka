<?php

namespace App\Models;

use App\Enums\ConversationStyle;
use App\Enums\ConversationTarget;
use App\Enums\EntityTypeCode;
use App\Models\Concerns\Acl;
use App\Models\Concerns\HasCampaign;
use App\Models\Concerns\Sanitizable;
use App\Observers\ConversationObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Conversation
 *
 * @property string $name
 * @property string $image
 * @property string $type
 * @property ConversationTarget $target_id
 * @property ConversationStyle|null $style
 * @property bool $is_private
 * @property bool $is_closed
 * @property ConversationParticipant[]|Collection $participants
 * @property ConversationMessage[]|Collection $messages
 */
#[ObservedBy(ConversationObserver::class)]
class Conversation extends MiscModel
{
    use Acl;
    use HasCampaign;
    use HasFactory;
    use Sanitizable;

    protected $fillable = [
        'campaign_id',
        'target_id',
        'style',
        'is_private',
        'is_closed',
    ];

    public $casts = [
        'target_id' => ConversationTarget::class,
        'style' => ConversationStyle::class,
        'is_private' => 'boolean',
        'is_closed' => 'boolean',
    ];

    /**
     * Searchable fields
     */
    protected array $searchableColumns = ['name'];

    /**
     * Fields that can be sorted on
     */
    protected array $sortableColumns = [
        'target_id',
        'colour',
    ];

    protected array $sanitizable = [
        'name',
    ];

    /**
     * Set to false if this entity type doesn't have relations
     */
    public bool $hasRelations = false;

    /**
     * @var string[] Extra relations loaded for the API endpoint
     */
    public array $apiWith = ['messages', 'participants'];

    /**
     * @return HasMany<ConversationMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class, 'conversation_id');
    }

    /**
     * @return HasMany<ConversationParticipant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class, 'conversation_id')
            ->with('participant');
    }

    /**
     * Get a list of participants
     *
     * @return array
     */
    public function participantsList(bool $withNames = true, bool $users = false)
    {
        $participants = [];
        foreach ($this->participants as $participant) {
            if ($participant->participant instanceof User) {
                if ($users) {
                    $participants[$participant->id()] = $participant->name();
                }

                continue;
            }
            if (! ($participant->participant instanceof Entity)) {
                continue;
            }
            if (auth()->check() && auth()->user()->can('update', $participant->participant)) {
                $participants[$participant->id()] = $participant->name();
            } elseif ($users == true) {
                $participants[$participant->id()] = $participant->name();
            }
        }

        if (! $withNames) {
            return array_keys($participants);
        }

        return $participants;
    }

    /**
     * @return array<int, Entity>
     */
    public function postingParticipants(User $user): array
    {
        if (! $this->forEntities()) {
            return [];
        }

        $participants = [];
        foreach ($this->participants->sortBy('id') as $row) {
            $entity = $row->participant;
            if ($entity instanceof Entity && $entity->campaign_id === $this->campaign_id && $user->can('update', $entity)) {
                $participants[$entity->id] = $entity;
            }
        }

        return $participants;
    }

    /**
     * Get the entity_type id from the entity_types table
     */
    public function entityTypeId(): int
    {
        return (int) EntityTypeCode::Conversation->id();
    }

    public function forEntities(): bool
    {
        return $this->target_id === ConversationTarget::entities;
    }

    public function style(): ConversationStyle
    {
        return $this->style ?? ConversationStyle::Chat;
    }

    /**
     * Determine if the model has profile data to be displayed
     */
    public function showProfileInfo(): bool
    {
        return true;
    }

    /**
     * Define the fields unique to this model that can be used on filters
     *
     * @return string[]
     */
    public function filterableColumns(): array
    {
        return [
            'target_id',
            'is_closed',
        ];
    }
}
