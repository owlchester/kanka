<?php

namespace App\Services\Entity;

use App\Enums\ConversationMessageKind;
use App\Models\Character;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Entity;
use App\Models\Post;
use App\Models\Quest;
use App\Models\QuestElement;
use App\Models\Relation;
use App\Models\Timeline;
use App\Models\User;
use App\Services\Abilities\AbilityService;
use App\Services\Entity\MarkdownExport\SpoilerConverter;
use App\Services\MarkdownMentionsService;
use App\Traits\CampaignAware;
use App\Traits\EntityAware;
use App\Traits\UserAware;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use League\HTMLToMarkdown\Converter\LinkConverter;
use League\HTMLToMarkdown\Converter\TableConverter;
use League\HTMLToMarkdown\HtmlConverter;

class MarkdownExportService
{
    use CampaignAware;
    use EntityAware;
    use UserAware;

    protected array $index = [];

    protected string $module = '';

    protected bool $isSingle = false;

    public function __construct(
        protected MarkdownMentionsService $markdownMentionsService
    ) {}

    public function single(bool $isSingle = true)
    {
        $this->isSingle = $isSingle;

        return $this;
    }

    /**
     * Main function for the Entity to Markdown conversion.
     *
     * @return string|mixed
     */
    public function markdown()
    {
        $converter = new HtmlConverter;
        $converter->getConfig()->setOption('strip_tags', true);
        $converter->getEnvironment()->addConverter(new TableConverter);
        $converter->getEnvironment()->addConverter(new LinkConverter);
        $converter->getEnvironment()->addConverter(new SpoilerConverter);
        $entityData = $this->entityData();

        if (! $this->isSingle) {
            $this->addToIndex();
        }

        return Blade::render('entities.markdown.base', ['entity' => $this->entity, 'entityData' => $entityData, 'converter' => $converter, 'campaign' => $this->campaign]);
    }

    public function addToIndex()
    {
        $moduleName = $this->entity->entityType->plural() . '_' . $this->entity->entityType->id;

        if (! isset($this->index[$moduleName])) {
            $this->index[$moduleName] = [];
        }

        $this->index[$moduleName][$this->entity->id] = '* [' . $this->entity->name . '](' . str_replace(' ', '-', $this->module) . '/' . str_replace(' ', '-', Str::slug($this->entity->name)) . '_' . $this->entity->id . ')
';
    }

    public function exportIndex()
    {
        return Blade::render('entities.markdown.index', ['index' => $this->index]);
    }

    public function module(string $module)
    {
        $this->module = $module;

        return $this;
    }

    /**
     * Main function for the Campaign to Markdown conversion.
     *
     * @return string|mixed
     */
    public function campaignMarkdown()
    {
        $converter = new HtmlConverter;
        $converter->getConfig()->setOption('strip_tags', true);
        $converter->getEnvironment()->addConverter(new TableConverter);
        $converter->getEnvironment()->addConverter(new SpoilerConverter);

        return Blade::render('campaigns.markdown', ['converter' => $converter, 'campaign' => $this->campaign]);
    }

    public function entityData()
    {
        // Move to service
        $entityData = [];
        $entityData['tags'] = [];
        $entityData['attributes'] = [];
        $entityData['abilities'] = [];
        $entityData['inventory'] = [];
        $entityData['assets'] = [];
        $entityData['relations'] = '';
        $entityData['locations'] = [];
        $entityData['pinnedAliases'] = [];
        $entityData['entry'] = $this->markdownEntry();
        $entityData['posts'] = [];
        $entityData['parent'] = '';
        $entityData['characterFamilies'] = [];
        $entityData['characterRaces'] = [];
        $entityData['characterOrganisations'] = [];
        $entityData['questElements'] = [];
        $entityData['timelineEras'] = [];
        $entityData['conversationParticipants'] = [];
        $entityData['conversationMessages'] = [];
        $entityData['source'] = $this->isSingle
            ? $this->entity->url()
            : rtrim((string) config('app.url'), '/') . route('entities.show', [$this->campaign, $this->entity], false);

        if ($this->entity->parent) {
            $parent = $this->entity->parent;
            $parentName = html_entity_decode($parent->name, ENT_QUOTES, 'UTF-8');

            if ($this->isSingle) {
                $entityData['parent'] = '[' . $parentName . '](' . $parent->url() . ')';
            } elseif ($parent->entityType->isCustom()) {
                $moduleName = $parent->entityType->code . '_' . $parent->entityType->id;
                $entityData['parent'] = '[' . $parentName . '](' . Str::slug($moduleName) . '/' . Str::slug($parent->name) . '_' . $parent->id . ')';
            } else {
                $entityData['parent'] = '[' . $parentName . '](' . str_replace(' ', '-', $parent->entityType->pluralCode()) . '/' . Str::slug($parent->name) . '_' . $parent->id . ')';
            }
        }

        if ($this->isSingle) {
            foreach ($this->entity->tags as $tag) {
                $entityData['tags'][] = '[' . html_entity_decode($tag->entity->name, ENT_QUOTES, 'UTF-8') . '](' . $tag->entity->url() . ')';
            }
        } else {
            foreach ($this->entity->tags as $tag) {
                $entityData['tags'][] = '[' . html_entity_decode($tag->entity->name, ENT_QUOTES, 'UTF-8') . '](tags/' . Str::slug($tag->entity->name) . '_' . $tag->entity->id . ')';
            }
        }

        foreach ($this->entity->locations as $location) {
            $locationName = html_entity_decode($location->entity->name, ENT_QUOTES, 'UTF-8');
            $entityData['locations'][] = $this->isSingle
                ? '[' . $locationName . '](' . $location->entity->url() . ')'
                : $locationName;
        }

        foreach ($this->entity->pinnedAliases as $asset) {
            $entityData['pinnedAliases'][] = $asset->name;
        }

        foreach ($this->entity->posts as $post) {
            if (! $post->layout_id) {
                $entityData['posts'][$post->id] = $this->markdownPost($post);
            }
        }

        foreach ($this->entity->attributes as $attribute) {
            $entityData['attributes'][] = [
                'name' => $attribute->name(),
                'value' => $attribute->mappedValue(),
            ];
        }

        $entityData['abilities'] = $this->markdownAbilities();
        $entityData['inventory'] = $this->markdownInventory();
        $entityData['assets'] = $this->markdownAssets();

        if ($this->entity->isQuest() && $this->entity->child instanceof Quest) {
            $elements = $this->entity->child->elements;
            foreach ($elements->sortBy(fn (QuestElement $element) => [$element->role, $element->entity->name ?? $element->name]) as $element) {
                if ($element->entity_id && ! $element->entity) {
                    continue;
                }

                $entry = $element->copy_entity_entry && $element->entity
                    ? $this->markdownMentionsService->single($this->isSingle)->parseForMarkdown($element->entity)
                    : $this->markdownMentionsService->single($this->isSingle)->parseForMarkdown($element);
                $entityData['questElements'][] = [
                    'name' => $element->name(),
                    'role' => $element->role,
                    'entity' => $element->entity ? $this->entityLink($element->entity) : null,
                    'entry' => $entry,
                ];
            }
        }

        if ($this->entity->isTimeline() && $this->entity->child instanceof Timeline) {
            foreach ($this->entity->child->eras->sortBy(fn ($era) => [
                $era->position,
                $era->start_year,
                $era->end_year,
                $era->name,
            ]) as $era) {
                $elements = [];
                foreach ($era->orderedElements as $element) {
                    if (! $element->visible()) {
                        continue;
                    }

                    $entry = $this->markdownMentionsService->single($this->isSingle)->parseForMarkdown($element);
                    if ($element->use_entity_entry && $element->entity?->hasEntry()) {
                        $entry .= "\n\n" . $this->markdownMentionsService->single($this->isSingle)->parseForMarkdown($element->entity);
                    }
                    $elements[] = [
                        'name' => $element->elementName(),
                        'entity' => $element->entity ? $this->entityLink($element->entity) : null,
                        'date' => $element->displayDate(),
                        'entry' => $entry,
                    ];
                }

                $entityData['timelineEras'][] = [
                    'name' => $era->name,
                    'abbreviation' => $era->abbreviation,
                    'ages' => $era->ages(),
                    'entry' => $this->markdownMentionsService->single($this->isSingle)->parseForMarkdown($era),
                    'elements' => $elements,
                ];
            }
        }

        foreach ($this->entity->allRelationships as $relation) {
            $entityData['relations'] .= $this->markdownRelation($relation);
        }

        if ($this->entity->isCharacter() && $this->entity->child instanceof Character) {
            $character = $this->entity->child;

            foreach ($character->characterFamilies->unique('family_id') as $characterFamily) {
                if ($characterFamily->family?->entity) {
                    $entityData['characterFamilies'][] = $this->entityLink($characterFamily->family->entity);
                }
            }

            foreach ($character->characterRaces->unique('race_id') as $characterRace) {
                if ($characterRace->race?->entity) {
                    $entityData['characterRaces'][] = $this->entityLink($characterRace->race->entity);
                }
            }

            $character->loadMissing('organisationMemberships.organisation.entity');
            foreach ($character->organisationMemberships as $membership) {
                if (! $membership->organisation?->entity) {
                    continue;
                }

                $organisation = $this->entityLink($membership->organisation->entity);
                if (! empty($membership->role)) {
                    $organisation .= ' (' . html_entity_decode($membership->role, ENT_QUOTES, 'UTF-8') . ')';
                }
                $entityData['characterOrganisations'][] = $organisation;
            }
        }

        if ($this->entity->isConversation() && $this->entity->child instanceof Conversation) {
            $viewer = isset($this->user) ? $this->user : auth()->user();
            if ($viewer !== null) {
                $this->markdownMentionsService->user($viewer);
            }
            $conversation = $this->entity->child;
            $conversation->loadMissing([
                'participants.participant' => fn (MorphTo $morph) => $morph->morphWith([
                    Entity::class => ['entityType'],
                ]),
            ]);

            foreach ($conversation->participants as $row) {
                $participant = $row->participant;
                if ($participant instanceof Entity) {
                    if (Gate::forUser($viewer)->allows('view', $participant)) {
                        $entityData['conversationParticipants'][] = $this->entityLink($participant);
                    }
                } elseif ($participant instanceof User) {
                    $entityData['conversationParticipants'][] = html_entity_decode($participant->name, ENT_QUOTES, 'UTF-8');
                }
            }

            $messages = $conversation->messages()
                ->visibleTo($viewer)
                ->with([
                    'participant' => fn (MorphTo $morph) => $morph->morphWith([
                        Entity::class => ['entityType'],
                    ]),
                    'locationEntity.entityType',
                    'recipients:id,name',
                ])
                ->oldest('id')
                ->get();

            /** @var ConversationMessage $msg */
            foreach ($messages as $msg) {
                $kind = ($msg->kind ?? ConversationMessageKind::Message)->value;
                $speaker = match (true) {
                    $msg->participant instanceof Entity => $this->entityLink($msg->participant),
                    $msg->participant instanceof User => html_entity_decode($msg->participant->name, ENT_QUOTES, 'UTF-8'),
                    default => __('crud.users.unknown'),
                };
                $location = $msg->locationEntity && Gate::forUser($viewer)->allows('view', $msg->locationEntity)
                    ? $this->entityLink($msg->locationEntity)
                    : null;
                $rawMessage = (string) $msg->message;
                $isAction = $kind === 'message' && str_starts_with(ltrim($rawMessage), '/me ');
                $body = match ($kind) {
                    'scene' => html_entity_decode($rawMessage, ENT_QUOTES, 'UTF-8'),
                    'roll' => $rawMessage,
                    default => (string) preg_replace(
                        '/<a href="([^"]+)">([^<]+)<\/a>/',
                        '[$2]($1)',
                        $this->markdownMentionsService->single($this->isSingle)->parseForMarkdown(
                            $isAction ? new ConversationMessage(['message' => mb_substr(ltrim($rawMessage), 4)]) : $msg,
                            'message'
                        )
                    ),
                };

                $entityData['conversationMessages'][] = [
                    'kind' => $kind,
                    'speaker' => $speaker,
                    'body' => trim($body),
                    'is_action' => $isAction,
                    'in_game_date' => $msg->in_game_date,
                    'location' => $location,
                    'is_whisper' => (bool) $msg->is_whisper,
                    'whisper_recipients' => $msg->is_whisper
                        ? $msg->recipients->pluck('name')->implode(', ')
                        : null,
                    'metadata' => $msg->metadata,
                ];
            }
        }

        return $entityData;
    }

    /**
     * Prepare attached abilities using the same charge and description mapping as the UI.
     */
    protected function markdownAbilities(): array
    {
        $service = app(AbilityService::class)
            ->campaign($this->campaign)
            ->entity($this->entity);
        if ($this->user) {
            $service->user($this->user);
        }

        $groups = [];
        foreach ($service->get()['groups'] as $group) {
            $abilities = [];
            foreach ($group['abilities'] as $ability) {
                $ability['url'] = $this->isSingle
                    ? $ability['actions']['view']
                    : 'abilities/' . Str::slug($ability['name']) . '_' . $ability['entity']['id'] . '.md';
                $abilities[] = $ability;
            }

            if (! empty($abilities)) {
                $groups[] = [
                    'name' => $group['name'],
                    'abilities' => $abilities,
                ];
            }
        }

        return $groups;
    }

    /**
     * Prepare inventory entries in their configured position and name order.
     */
    protected function markdownInventory(): array
    {
        $items = $this->entity->relationLoaded('inventories')
            ? $this->entity->inventories
            : $this->entity->orderedInventory()->flatten(1);
        $inventory = [];

        foreach ($items as $item) {
            if ($item->item_id && (! $item->item || ! $item->item->entity)) {
                continue;
            }

            $position = $item->position ?: __('entities/inventories.default_position');
            $inventory[$position][] = $item;
        }

        $collator = new \Collator(app()->getLocale());
        $positions = array_keys($inventory);
        $collator->asort($positions);
        $data = [];

        foreach ($positions as $position) {
            $items = collect($inventory[$position])->sortBy(fn ($item) => $item->itemName());
            foreach ($items as $item) {
                $description = $item->description;
                if ($item->item && $item->copy_item_entry) {
                    $description = $item->item->entity->parsedEntry();
                }

                $data[] = [
                    'position' => $position,
                    'name' => $item->itemName(),
                    'url' => $item->item?->entity ? $this->entityLink($item->item->entity) : null,
                    'amount' => $item->amount,
                    'equipped' => $item->isEquipped(),
                    'description' => $description,
                    'price' => $item->item?->price,
                    'size' => $item->item?->size,
                    'weight' => $item->item?->weight,
                ];
            }
        }

        return $data;
    }

    /**
     * Prepare files and external links, omitting aliases and hidden gallery files.
     */
    protected function markdownAssets(): array
    {
        $assets = $this->entity->relationLoaded('assets')
            ? $this->entity->assets
            : $this->entity->assets()->with('image')->get();

        return $assets
            ->filter(fn ($asset) => ($asset->isFile() || $asset->isLink()) && ! $asset->hiddenImage())
            ->map(fn ($asset) => [
                'name' => $asset->name,
                'type' => $asset->isFile() ? 'file' : 'link',
                'url' => $asset->isFile() ? $asset->url() : ($asset->metadata['url'] ?? null),
                'pinned' => (bool) $asset->is_pinned,
            ])
            ->values()
            ->all();
    }

    protected function markdownRelation(Relation $relation): string
    {
        if (! $relation->target) {
            return '';
        }

        $role = html_entity_decode($relation->relation, ENT_QUOTES, 'UTF-8');
        $details = [];
        if ($relation->attitude !== null && $relation->attitude !== '') {
            $details[] = $relation->attitude;
        }
        if ($relation->colour !== '') {
            $details[] = $relation->colour;
        }
        if ($relation->isMirrored()) {
            $details[] = 'mirrored';
        }

        $metadata = $details === [] ? '' : ' (' . implode(', ', $details) . ')';

        return '* **' . $role . '**: ' . $this->entityLink($relation->target) . $metadata . "\n";
    }

    protected function entityLink(Entity $entity): string
    {
        $name = html_entity_decode($entity->name, ENT_QUOTES, 'UTF-8');
        if ($this->isSingle) {
            return '[' . $name . '](' . $entity->url() . ')';
        }

        if ($entity->entityType->isCustom()) {
            $moduleName = $entity->entityType->code . '_' . $entity->entityType->id;
        } else {
            $moduleName = $entity->entityType->pluralCode();
        }

        return '[' . $name . '](' . str_replace(' ', '-', Str::slug($moduleName)) . '/' . Str::slug($entity->name) . '_' . $entity->id . ')';
    }

    /**
     * Get the entry where mentions are made to look nice for the text editor
     */
    public function markdownEntry(): string
    {
        if (isset($this->user)) {
            $this->markdownMentionsService->user($this->user);
        }

        return $this->markdownMentionsService->single($this->isSingle)->parseForMarkdown($this->entity);
    }

    /**
     * Get the entry where mentions are made to look nice for the text editor
     */
    public function markdownPost(Post $post): string
    {
        if (isset($this->user)) {
            $this->markdownMentionsService->user($this->user);
        }

        return $this->markdownMentionsService->single($this->isSingle)->parseForMarkdown($post);
    }
}
