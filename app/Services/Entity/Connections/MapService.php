<?php

namespace App\Services\Entity\Connections;

use App\Enums\EntityTypeCode;
use App\Facades\Module;
use App\Models\Character;
use App\Models\Conversation;
use App\Models\DiceRoll;
use App\Models\Entity;
use App\Models\EntityMention;
use App\Models\Family;
use App\Models\Item;
use App\Models\Journal;
use App\Models\Location;
use App\Models\Map;
use App\Models\MapMarker;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Models\Quest;
use App\Models\QuestElement;
use App\Models\Relation;
use App\Services\Images\Avatar;
use App\Traits\CampaignAware;
use App\Traits\EntityAware;
use App\Traits\UserAware;
use Illuminate\Support\Arr;

class MapService
{
    use CampaignAware;
    use EntityAware;
    use UserAware;

    /** Entities */
    protected array $entities = [];

    /** Relations */
    protected array $relations = [];

    /** Loaded relation IDS */
    protected array $relationIds = [];

    /** Loaded org members to avoid things getting messy */
    protected array $orgMembers = [];

    /** @var array Mirrored IDs */
    protected array $mirrors = [];

    /** @var array Entities that have had their relations already loaded */
    protected array $entityIds = [];

    /** @var bool Enable loading entities on relations */
    protected bool $withEntity = false;

    protected ?string $option = null;

    public function __construct(protected LocationConnections $locationConnections) {}

    public function option(?string $option = null): self
    {
        if (! in_array($option, ['related', 'mentions', 'only_relations'])) {
            $option = null;
        }
        $this->option = $option;

        return $this;
    }

    protected function withEntity(bool $with = true): self
    {
        $this->withEntity = $with;

        return $this;
    }

    /**
     * Check if there is a special init loop for the entity type, or use a generic fallback one instead.
     */
    public function map(): array
    {
        $entityHook = 'init' . ucfirst($this->entity->entityType->code);
        if (method_exists($this, $entityHook)) {
            $this->$entityHook();
        } else {
            // Other: just relations
            $this->addEntity($this->entity)
                ->withEntity();

            $this->loadRelations();

            if ($this->withRelated()) {
                if ($this->entity->entityType->isStandard()) {
                    $this->addParent()
                        ->addLocation()
                        ->addQuests()
                        ->addLocations();
                } else {
                    $this->addCustom();
                }
                $this->addMapMarkers();
            }
        }

        if ($this->withRelated()) {
            $this->addConversations()
                ->addAuthorJournals();
        }

        $this->addMentions();

        $this->cleanup();

        return ['relations' => $this->relations, 'entities' => $this->entities];
    }

    /**
     * Remove any relations that don't match up
     */
    protected function cleanup()
    {
        $relations = [];
        foreach ($this->relations as $relation) {
            if (
                isset($this->entities[$relation['source']], $this->entities[$relation['target']])
            ) {
                $relations[] = $relation;
            }
        }

        $this->relations = $relations;
    }

    /**
     * Add an entity to the map, only loading its data if it hasn't been already into memory
     */
    protected function addEntity(Entity $entity, ?string $image = null): self
    {
        // dump('add entity ' . $entity->name);
        if (Arr::has($this->entities, (string) $entity->id)) {
            return $this;
        }
        // Make sure the child is accessible in case there is a permission mis-match
        if ($entity->isMissingChild()) {
            return $this;
        }

        $img = $image ?? Avatar::for($entity)->size(192)->campaignDefault()->thumbnail();
        if (empty($img)) {
            $img = '';
        }
        $params = [$this->campaign, $entity->id, 'mode' => 'map'];
        if ($this->option) {
            $params['option'] = $this->option;
        }
        $this->entities[$entity->id] = [
            'id' => $entity->id,
            'name' => $entity->name . "\n(" . $entity->entityType->name() . ')',
            'image' => $img,
            'icon' => $entity->entityType?->icon() ?: 'fa-regular fa-cube',
            'link' => route('entities.relations.index', $params),
            // 'tooltip' => route('entities.tooltip', $entity->id)
        ];

        return $this;
    }

    /**
     * Add a relation model to the map
     */
    protected function addRelations(Entity $entity): self
    {
        return $this->addRelationsForEntities([$entity]);
    }

    /**
     * Load relations for multiple owners in one query.
     *
     * @param  iterable<Entity>  $entities
     */
    protected function addRelationsForEntities(iterable $entities): self
    {
        $ids = [];
        foreach ($entities as $entity) {
            $ids[] = $entity->id;
        }

        return $this->addRelationsForEntityIds($ids);
    }

    /**
     * Load relations for multiple owner IDs in one query.
     *
     * @param  array<int, int>  $entityIds
     */
    protected function addRelationsForEntityIds(array $entityIds): self
    {
        $ownerIds = [];
        foreach ($entityIds as $id) {
            if (isset($this->entityIds[$id])) {
                continue;
            }

            $this->entityIds[$id] = true;
            $ownerIds[] = $id;
        }

        if ($ownerIds === []) {
            return $this;
        }

        $relations = Relation::query()
            ->whereIn('owner_id', $ownerIds)
            ->select('relations.*')
            ->with(['target', 'target.entityType', 'target.child', 'mirror', 'target.image'])
            ->has('target')
            ->get()
            ->groupBy('owner_id');

        foreach ($ownerIds as $ownerId) {
            foreach ($relations->get($ownerId, []) as $relation) {
                if ($relation->target === null) {
                    continue;
                }

                // Don't add mirrored relations
                if ($relation->isMirrored()) {
                    if (Arr::has($this->mirrors, $relation->mirror_id . '-' . $relation->id)) {
                        continue;
                    }
                }
                // Relation already loaded
                if (isset($this->relationIds[$relation->id])) {
                    continue;
                }

                if ($this->withEntity) {
                    $this->addEntity($relation->target);
                }

                $this->relations[] = [
                    'source' => $relation->owner_id,
                    'target' => $relation->target_id,
                    'text' => $relation->relation,
                    'colour' => $relation->colour,
                    'attitude' => $relation->attitude,
                    'type' => 'entity-relation',
                    'is_mirrored' => $relation->isMirrored(),
                    'shape' => $relation->isMirrored() && $relation->mirror && $relation->relation == $relation->mirror->relation ? 'none' : 'triangle',
                    'edit_url' => route('entities.relations.edit', [
                        'campaign' => $this->campaign,
                        'entity' => $relation->owner_id,
                        'relation' => $relation,
                        'from' => $this->entity->id,
                        'mode' => 'map',
                        'option' => $this->option,
                    ]),
                ];

                if ($relation->isMirrored() && $relation->mirror && $relation->relation && $relation->relation == $relation->mirror->relation) {
                    $this->mirrors[$relation->id . '-' . $relation->mirror_id] = true;
                }
                $this->relationIds[$relation->id] = true;
            }
        }

        return $this;
    }

    /**
     * Add the families of a character
     */
    protected function addFamily(): self
    {
        /** @var Character $character */
        $character = $this->entity->child;
        $families = $character->families()
            ->has('entity')
            ->with(['entity', 'entity.image', 'entity.entityType']);
        if (! $this->hasUser() || ! $this->user->can('admin', $this->campaign)) {
            $families->wherePivot('is_private', false);
        }
        $collected = [];
        foreach ($families->get() as $family) {
            $collected = array_merge($collected, $this->addFamilyRelations($family));
        }
        $this->addRelationsForEntities($collected);

        return $this;
    }

    protected function addRaces(): self
    {
        /** @var Character $character */
        $character = $this->entity->child;
        $races = $character->races()
            ->has('entity')
            ->with(['entity', 'entity.image', 'entity.entityType']);
        if (! $this->hasUser() || ! $this->user->can('admin', $this->campaign)) {
            $races->wherePivot('is_private', false);
        }
        $collected = [];
        foreach ($races->get() as $race) {
            $this->addEntity($race->entity);
            $collected[] = $race->entity;

            $this->relations[] = [
                'source' => $this->entity->id,
                'target' => $race->entity->id,
                'text' => Module::for(EntityTypeCode::Race)->singular(),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'character-race',
                'shape' => 'none',
            ];
        }
        $this->addRelationsForEntities($collected);

        return $this;
    }

    /**
     * Add the family or a character and the family's members
     *
     * @return array<int, Entity>
     */
    protected function addFamilyRelations(Family $family): array
    {
        /** @var Family $family */
        $this->addEntity($family->entity);

        return array_merge([$family->entity], $this->collectFamilyMembers($family));
    }

    /**
     * Add the organisations of a character
     */
    protected function addOrganisation(): self
    {
        /** @var Character $character */
        $character = $this->entity->child;
        $organisations = $character->organisationMemberships()
            ->has('organisation')
            ->with(['organisation', 'organisation.entity', 'organisation.entity.image', 'organisation.entity.entityType'])
            ->get();
        foreach ($organisations as $org) {
            if ($org->organisation !== null && $org->organisation->entity !== null) {
                $this->addOrganisationRelations($org->organisation);
            }
        }

        return $this;
    }

    /**
     * Add the relations between character organisation members
     */
    protected function addOrganisationRelations(?Organisation $organisation = null)
    {
        if (empty($organisation) || $organisation->entity === null) {
            return;
        }
        $this->addEntity($organisation->entity);

        $collected = [];
        /** @var OrganisationMember $member */
        foreach ($organisation->members()->with(['character.entity', 'character.entity.image', 'character.entity.entityType'])->has('character.entity')->get() as $member) {
            if (empty($member->character->entity)) {
                $this->addRelationsForEntities($collected);

                return;
            }
            if (isset($this->orgMembers[$member->id])) {
                continue;
            }
            $this->orgMembers[$member->id] = true;
            $this->addEntity($member->character->entity, Avatar::for($member->character->entity)->campaignDefault()->size(192)->thumbnail());

            // Add relation
            $this->relations[] = [
                'source' => $organisation->entity->id,
                'target' => $member->character->entity->id,
                'text' => $member->role,
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'org-member',
                'shape' => 'none',
            ];

            // Show relations of org members if the target is shown here
            $collected[] = $member->character->entity;
        }
        $this->addRelationsForEntities($collected);
    }

    /**
     * Prepare a family
     */
    protected function initFamily(): self
    {
        $this->addEntity($this->entity)
            ->withEntity()
            ->loadRelations();

        if ($this->withRelated()) {
            /** @var Family $family */
            $family = $this->entity->child;
            $this->addFamilyMembers($family);

            $this
                ->addParent()
                ->addEntityLocations()
                ->addQuests()
                ->addMapMarkers();
        }

        return $this;
    }

    /**
     * Generate a map for a character
     */
    protected function initCharacter(): self
    {
        $this->addEntity($this->entity)
            ->withEntity()
            ->loadRelations();

        if ($this->withRelated()) {
            $this->addFamily()
                ->addRaces()
                ->addOrganisation()
                ->addItems()
                ->addEntityLocations()
                ->addDiceRolls()
                ->addMapMarkers()
                ->addQuests();
        }

        return $this;
    }

    /**
     * Generate a map for a location
     */
    protected function initLocation(): self
    {
        $this->addEntity($this->entity)
            ->withEntity()
            ->loadRelations();

        if ($this->withRelated()) {
            $this->addItems()
                ->addFamilies()
                ->addJournals()
                ->addLocationQuests()
                ->addParent()
                ->addQuests()
                ->addMapMarkers()
                ->addMaps()
                ->addEntities();
        }

        return $this;
    }

    /**
     * Generate a map for an organisation
     */
    protected function initOrganisation(): self
    {
        $this->addEntity($this->entity)
            ->withEntity()
            ->loadRelations();

        if ($this->withRelated()) {
            $this->addOrganisationMembers($this->entity);
            $this
                ->addParent()
                ->addLocations()
                ->addQuests()
                ->addMapMarkers();
        }

        return $this;
    }

    /**
     * Generate a map for a map model
     */
    protected function initMap(): self
    {
        $this->addEntity($this->entity)
            ->withEntity();

        if ($this->withRelations()) {
            $this->addRelations($this->entity);
        }

        if ($this->withRelated()) {
            $this->addParent()
                ->addLocation()
                ->addQuests()
                ->addMapMarkers();
        }

        return $this;
    }

    /**
     * Add a family member. Note that characters can be in multiple families.
     */
    protected function addFamilyMembers(Family $family): self
    {
        $this->addRelationsForEntities($this->collectFamilyMembers($family));

        return $this;
    }

    /**
     * @return array<int, Entity>
     */
    protected function collectFamilyMembers(Family $family): array
    {
        $collected = [];
        /** @var Character $member */
        foreach ($family->members()->with(['entity', 'entity.image', 'entity.entityType'])->has('entity')->get() as $member) {
            $this->addEntity($member->entity, Avatar::for($member->entity)->campaignDefault()->size(192)->thumbnail());
            $collected[] = $member->entity;

            // Add relation
            $this->relations[] = [
                'source' => $family->entity->id,
                'target' => $member->entity->id,
                'text' => __('entities/relations.types.family_member'),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'family-member',
                'shape' => 'none',
            ];
        }

        return $collected;
    }

    /**
     * Add related families
     */
    protected function addFamilies(): self
    {
        /** @var Location $location */
        $location = $this->entity->child;

        $families = $this->locationConnections->entities($location, Family::class, ['image', 'entityType', 'child']);
        foreach ($families as $family) {
            $this->addEntity($family);

            $this->relations[] = [
                'source' => $family->id,
                'target' => $this->entity->id,
                'text' => Module::for(EntityTypeCode::Family)->singular(),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'sub-family',
                'shape' => 'triangle',
            ];
        }
        $this->addRelationsForEntities($families);

        return $this;
    }

    protected function addOrganisationMembers(Entity $entity): self
    {
        /** @var Organisation $organisation */
        $organisation = $entity->child;

        /** @var OrganisationMember[] $members */
        $members = $organisation->members()->with(['character', 'character.entity', 'character.entity.image', 'character.entity.entityType'])->has('character')->has('character.entity')->get();
        $collected = [];
        foreach ($members as $member) {
            $this->addEntity($member->character->entity, Avatar::for($member->character->entity)->campaignDefault()->size(192)->thumbnail());
            $collected[] = $member->character->entity;

            // Add relation
            $this->relations[] = [
                'source' => $entity->id,
                'target' => $member->character->entity->id,
                'text' => __('entities/relations.types.organisation_member'),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'family-member',
                'shape' => 'none',
            ];
        }
        $this->addRelationsForEntities($collected);

        return $this;
    }

    protected function addItems(): self
    {
        /** @var Character|Location $parent */
        $parent = $this->entity->child;
        /** @var Item $item */
        foreach ($parent->items()->with(['entity', 'entity.image', 'entity.entityType'])->has('entity')->get() as $item) {
            $this->addEntity($item->entity);
            $this->relations[] = [
                'source' => $this->entity->id,
                'target' => $item->entity->id,
                'text' => Module::for(EntityTypeCode::Item)->singular(),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'entity-item',
                'shape' => 'none',
            ];
        }

        return $this;
    }

    protected function addJournals(): self
    {
        /** @var Location $parent */
        $parent = $this->entity->child;
        foreach ($this->locationConnections->entities($parent, Journal::class, ['image', 'entityType']) as $journal) {
            $this->addEntity($journal);
            $this->relations[] = [
                'source' => $this->entity->id,
                'target' => $journal->id,
                'text' => Module::for(EntityTypeCode::Journal)->singular(),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'journal-location',
                'shape' => 'none',
            ];
        }

        return $this;
    }

    protected function addLocationQuests(): self
    {
        /** @var Location $parent */
        $parent = $this->entity->child;
        foreach ($this->locationConnections->entities($parent, Quest::class, ['image', 'entityType']) as $quest) {
            $this->addEntity($quest);
            $this->relations[] = [
                'source' => $this->entity->id,
                'target' => $quest->id,
                'text' => Module::for(EntityTypeCode::Quest)->singular(),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'quest-location',
                'shape' => 'none',
            ];
        }

        return $this;
    }

    protected function addAuthorJournals(): self
    {
        $elements = $this->entity->authoredJournals()->with(['entity', 'entity.image', 'entity.entityType'])->has('entity')->get();
        foreach ($elements as $journal) {
            $this->addEntity($journal->entity);
            $this->relations[] = [
                'source' => $this->entity->id,
                'target' => $journal->entity->id,
                'text' => __('journals.fields.author'),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'journal-author',
                'shape' => 'none',
            ];
        }

        return $this;
    }

    protected function addLocation(): self
    {
        if ($this->entity->locations->isNotEmpty()) {
            return $this->addEntityLocations();
        }
        if (! array_key_exists('location_id', $this->entity->child->getAttributes())) {
            return $this;
        }
        if (empty($this->entity->child->location_id) || empty($this->entity->child->location) || empty($this->entity->child->location->entity)) {
            return $this;
        }

        /** @var Map $child */
        $child = $this->entity->child;
        $this->addEntity($child->location->entity);
        $this->relations[] = [
            'source' => $this->entity->id,
            'target' => $child->location->entity->id,
            'text' => Module::for(EntityTypeCode::Location)->singular(),
            'colour' => '#ccc',
            'attitude' => null,
            'type' => 'entity-location',
            'shape' => 'none',
        ];

        return $this;
    }

    /**
     * Add the entity's parent if it has one
     */
    protected function addParent(): self
    {
        if (! $this->entity->parent) {
            return $this;
        }

        $parent = $this->entity->parent;

        $this->addEntity($parent);
        $this->relations[] = [
            'source' => $this->entity->id,
            'target' => $parent->id,
            'text' => __('crud.fields.parent'),
            'colour' => '#ccc',
            'attitude' => null,
            'type' => 'entity-parent',
            'shape' => 'triangle',
        ];

        $this->addChildren();

        return $this;
    }

    /**
     * Assuming the entity has a parent field, it probably has children too
     */
    protected function addChildren(): self
    {
        if (! method_exists($this->entity, 'children')) {
            return $this;
        }

        /** @var Entity $related */
        foreach ($this->entity->children()->with(['image', 'entityType', 'child'])->get() as $related) {
            $this->addEntity($related);
            $this->relations[] = [
                'target' => $this->entity->id,
                'source' => $related->id,
                'text' => __('crud.fields.child'),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'entity-child',
                'shape' => 'triangle',
            ];
        }

        return $this;
    }

    protected function addDiceRolls(): self
    {
        /** @var Character $parent */
        $parent = $this->entity->child;
        /** @var DiceRoll $related */
        foreach ($parent->diceRolls()->with(['entity', 'entity.image', 'entity.entityType'])->has('entity')->get() as $related) {
            $this->addEntity($related->entity);
            $this->relations[] = [
                'source' => $this->entity->id,
                'target' => $related->entity->id,
                'text' => __('entities.dice_roll'),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'character-diceroll',
                'shape' => 'none',
            ];
        }

        return $this;
    }

    protected function addConversations(): self
    {
        /** @var Conversation $related */
        foreach ($this->entity->conversations()->with(['entity', 'entity.image', 'entity.entityType'])->has('entity')->get() as $related) {
            $this->addEntity($related->entity);
            $this->relations[] = [
                'source' => $this->entity->id,
                'target' => $related->entity->id,
                'text' => __('entities.conversation'),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'character-diceroll',
                'shape' => 'none',
            ];
        }

        return $this;
    }

    protected function addMapMarkers(): self
    {
        /** @var MapMarker $related */
        foreach ($this->entity->mapMarkers()->with(['map', 'map.entity', 'map.entity.image', 'map.entity.entityType'])->has('map')->has('map.entity')->get() as $related) {
            $this->addEntity($related->map->entity);
            $this->relations[] = [
                'source' => $this->entity->id,
                'target' => $related->map->entity->id,
                'text' => __('maps/markers.tabs.marker'),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'entity-map-marker',
                'shape' => 'none',
            ];
        }

        return $this;
    }

    protected function addMaps(): self
    {
        /** @var Location $parent */
        $parent = $this->entity->child;
        /** @var Map $related */
        foreach ($parent->maps()->with(['entity', 'entity.image', 'entity.entityType'])->has('entity')->get() as $related) {
            $this->addEntity($related->entity);
            $this->relations[] = [
                'source' => $this->entity->id,
                'target' => $related->entity->id,
                'text' => Module::for(EntityTypeCode::Map)->singular(),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'location-map',
                'shape' => 'none',
            ];
        }

        return $this;
    }

    protected function addQuests(): self
    {
        /** @var QuestElement $related */
        foreach ($this->entity->quests()->with(['quest', 'quest.entity', 'quest.entity.image', 'quest.entity.entityType'])->has('quest')->has('quest.entity')->get() as $related) {
            $this->addEntity($related->quest->entity);
            $this->relations[] = [
                'source' => $this->entity->id,
                'target' => $related->quest->entity->id,
                'text' => __('entities/relations.connections.quest_element'),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'entity-map-point',
                'shape' => 'none',
            ];
        }

        return $this;
    }

    protected function addEntityLocations(): self
    {
        $locations = $this->entity->locations()
            ->with(['entity', 'entity.image', 'entity.entityType'])
            ->get();
        $collected = [];
        foreach ($locations as $location) {
            $entity = $location->entity;
            $this->addEntity($entity);
            $collected[] = $entity;

            $this->relations[] = [
                'source' => $entity->id,
                'target' => $this->entity->id,
                'text' => $this->entity->entityType->name(),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'location-entity',
                'shape' => 'triangle',
            ];
        }
        $this->addRelationsForEntities($collected);

        return $this;
    }

    /**
     * Location's entities
     */
    protected function addEntities(): self
    {
        $entities = $this->entity->child
            // @phpstan-ignore-next-line
            ->entities()
            ->with(['image', 'entityType', 'child'])
            ->get();
        foreach ($entities as $entity) {
            $this->addEntity($entity);

            $this->relations[] = [
                'source' => $entity->id,
                'target' => $this->entity->id,
                'text' => $this->entity->entityType->name(),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'location-entity',
                'shape' => 'triangle',
            ];
        }

        $this->addRelationsForEntities($entities);

        return $this;
    }

    protected function addLocations(): self
    {
        /** @var Location $child */
        $child = $this->entity->child;
        if (! method_exists($child, 'locations')) {
            return $this;
        }

        $collected = [];
        foreach ($child->locations()->with(['entity', 'entity.image', 'entity.entityType'])->has('entity')->get() as $subrace) {
            $this->addEntity($subrace->entity);
            $collected[] = $subrace->entity;

            $this->relations[] = [
                'source' => $subrace->entity->id,
                'target' => $this->entity->id,
                'text' => Module::for(EntityTypeCode::Race)->singular(),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'sub-race',
                'shape' => 'triangle',
            ];
        }
        $this->addRelationsForEntities($collected);

        return $this;
    }

    /**
     * Load relations between linked entities
     */
    protected function relatedRelations(): self
    {
        // Go through the entities loaded and re-check their relations
        $relatedEntityIds = [];
        foreach ($this->relations as $relation) {
            $relatedEntityIds[] = (int) $relation['target'];
        }

        return $this->addRelationsForEntityIds($relatedEntityIds);
    }

    /**
     * Add an entity's mentions to the map
     */
    protected function addMentions(): self
    {
        if (! $this->withMentions()) {
            return $this;
        }

        /** @var EntityMention[] $mentions */
        $mentions = $this->entity->targetMentions()->with(['entity', 'entity.image', 'entity.entityType', 'entity.child'])
            ->has('entity')
            ->whereNotNull('entity_id')
            ->get();
        foreach ($mentions as $mention) {
            // Skip mentions to self
            if ($mention->entity_id == $this->entity->id) {
                continue;
            }
            $this->addEntity($mention->entity);
            $this->relations[] = [
                'source' => $this->entity->id,
                'target' => $mention->entity->id,
                'text' => __('entities/relations.connections.mention'),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'entity-mention',
                'shape' => 'none',
            ];
        }

        return $this;
    }

    protected function withRelations(): bool
    {
        return ! $this->onlyRelations();
    }

    /**
     * Check if the rendering mode includes related models
     */
    protected function withRelated(): bool
    {
        return in_array($this->option, ['related', 'mentions']);
    }

    /**
     * Check if the rendering mode includes mentions
     */
    protected function withMentions(): bool
    {
        return $this->option === 'mentions';
    }

    /**
     * Check if the rendering mode only focuses on direct relations
     */
    protected function onlyRelations(): bool
    {
        return $this->option === 'only_relations';
    }

    /**
     * Load the entity's relations, along with optionally the relation's relations
     */
    protected function loadRelations(): self
    {
        $this
            ->addRelations($this->entity)
            ->withEntity(false);

        if ($this->withRelations()) {
            $this->relatedRelations();
        } elseif ($this->onlyRelations()) {
            // Just requested the entity's relations and target entities, nothing else
        }

        return $this;
    }

    protected function addCustom(): self
    {
        // Add the entitiy's locations
        $locations = $this->entity
            ->locations()
            ->with(['entity', 'entity.image', 'entity.entityType'])->has('entity')
            ->get();
        $collected = [];
        /** @var Location $sub */
        foreach ($locations as $sub) {
            $this->addEntity($sub->entity);
            $collected[] = $sub->entity;

            $this->relations[] = [
                'source' => $sub->entity->id,
                'target' => $this->entity->id,
                'text' => $sub->entity->entityType->name(),
                'colour' => '#ccc',
                'attitude' => null,
                'type' => 'child',
                'shape' => 'triangle',
            ];
        }
        $this->addRelationsForEntities($collected);

        return $this;
    }
}
