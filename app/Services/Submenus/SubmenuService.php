<?php

namespace App\Services\Submenus;

use App\Enums\EntityTypeCode;
use App\Facades\Module;
use App\Models\Ability;
use App\Models\Calendar;
use App\Models\Character;
use App\Models\Entity;
use App\Models\Item;
use App\Models\Location;
use App\Models\Map;
use App\Models\Organisation;
use App\Models\Post;
use App\Models\Quest;
use App\Models\Timeline;
use App\Traits\CampaignAware;
use App\Traits\EntityAware;
use App\Traits\UserAware;
use Illuminate\Support\Arr;

class SubmenuService
{
    use CampaignAware;
    use EntityAware;
    use UserAware;

    protected array $items = [];

    protected array $ordered;

    public function items(): array
    {
        return $this->default()
            ->custom()
            ->ordered();
    }

    protected function default(): self
    {
        $this->items['first']['story'] = [
            'name' => __('crud.tabs.overview'),
            'route' => 'entities.show',
            'entity' => true,
        ];

        $childCount = $this->entity->children()->count();
        if ($childCount > 0) {
            $this->items['second']['children'] = [
                'name' => __('entities/children.title'),
                'route' => 'entities.children',
                'count' => $childCount,
                'entity' => true,
            ];
        }

        // Each entity can have relations
        $this->items['first']['relations'] = [
            'name' => __('entries/tabs.relations'),
            'route' => 'entities.relations.index',
            'count' => $this->entity->relationships()->has('target')->count(),
            'entity' => true,
            'icon' => 'fa-regular fa-users',
        ];

        // Each entity can have abilities
        if ($this->campaign->enabled('abilities') && ! $this->entity->isAbility()) {
            $this->items['third']['abilities'] = [
                'name' => Module::for(EntityTypeCode::Ability)->plural((string) __('crud.tabs.abilities')),
                'route' => 'entities.entity_abilities.index',
                'count' => 0,
                'entity' => true,
                'icon' => 'ra ra-fire-symbol',
            ];
        }

        if ($this->campaign->enabled('calendars')) {
            $this->items['third']['reminders'] = [
                'name' => __('crud.tabs.reminders'),
                'route' => 'entities.reminders.index',
                'count' => 0,
                'entity' => true,
                'icon' => 'ra ra-sun-moon',
            ];
        }

        if ($this->campaign->enabled('entity_attributes')) {
            $this->items['third']['attributes'] = [
                'name' => __('entries/tabs.properties'),
                'route' => 'entities.attributes',
                'entity' => true,
                'icon' => '',
                'perm' => 'view-attributes',
            ];
        }

        // Each entity can have an inventory
        if ($this->campaign->enabled('inventories')) {
            $this->items['third']['inventory'] = [
                'name' => __('crud.tabs.inventory'),
                'route' => 'entities.inventory',
                'count' => 0,
                'entity' => true,
                'icon' => 'ra ra-round-bottom-flask',
            ];
        }

        // Each entity can have assets
        if ($this->campaign->enabled('media') && $this->entity->hasFiles()) {
            $this->items['third']['assets'] = [
                'name' => __('entries/tabs.media'),
                'route' => 'entities.entity_assets.index',
                'count' => $this->entity->assets()->withoutAliases()->withoutHiddenImages()->count(),
                'entity' => true,
                'icon' => 'fa-regular fa-file',
            ];
        }

        // Check if and how many times entity has been mentioned
        $mentionsCount = $this->entity->mentionsCount();
        if (isset($this->user) && $mentionsCount > 0) {
            $this->items['fourth']['mentions'] = [
                'name' => __('crud.tabs.mentions'),
                'route' => 'entities.mentions',
                'entity' => true,
                'count' => $mentionsCount,
            ];
        }

        return $this;
    }

    protected function custom(): self
    {
        $type = $this->entity->entityType;
        if ($type->isCustom()) {
            return $this;
        }

        $extra = match ($type->code) {
            'ability' => $this->abilityExtra(),
            'calendar' => $this->calendarExtra(),
            'character' => $this->characterExtra(),
            'event' => ['participants' => ['name' => __('events.participants.title'), 'route' => 'events.participants.index']],
            'family' => $this->familyExtra(),
            'item' => $this->itemExtra(),
            'location' => $this->locationExtra(),
            'map' => $this->mapExtra(),
            'organisation' => $this->organisationExtra(),
            'quest' => $this->questExtra(),
            'timeline' => $this->timelineExtra(),
            default => [],
        };

        if ($extra !== []) {
            $this->items['second'] = array_merge($this->items['second'] ?? [], $extra);
        }

        return $this;
    }

    protected function abilityExtra(): array
    {
        /** @var Ability $ability */
        $ability = $this->entity->child;

        return [
            'entities' => [
                'name' => __('entities.entries'),
                'route' => 'abilities.entities',
                'count' => $ability->entityAbilities()->count(),
            ],
        ];
    }

    protected function calendarExtra(): array
    {
        /** @var Calendar $calendar */
        $calendar = $this->entity->child;
        $count = $calendar->calendarEvents()->whereHasMorph('remindable', [Entity::class, Post::class])->count();
        if ($count === 0) {
            return [];
        }

        return [
            'events' => [
                'name' => __('crud.tabs.reminders'),
                'route' => 'calendars.events',
                'count' => $count,
            ],
        ];
    }

    protected function characterExtra(): array
    {
        $items = [
            'profile' => [
                'name' => __('entities/profile.show.tab_name'),
                'route' => 'entities.profile',
                'entity' => true,
            ],
        ];

        if ($this->campaign->enabled('organisations')) {
            /** @var Character $character */
            $character = $this->entity->child;
            $count = $character->organisationMemberships()->has('organisation')->has('organisation.entity')->count();
            $canEdit = isset($this->user) && $this->user->can('update', $this->entity);
            if ($count > 0 || $canEdit) {
                $items['organisations'] = [
                    'name' => Module::for(EntityTypeCode::Organisation)->plural(),
                    'route' => 'characters.organisations',
                    'count' => $count,
                ];
            }
        }

        return $items;
    }

    protected function familyExtra(): array
    {
        if (! config('services.stripe.enabled') || ! config('limits.campaigns.premium')) {
            return [];
        }

        return [
            'tree' => [
                'name' => __('families.show.tabs.tree'),
                'route' => 'families.family-tree',
            ],
        ];
    }

    protected function itemExtra(): array
    {
        /** @var Item $item */
        $item = $this->entity->child;
        $inventoryCount = $item->inventories()->with('item')->has('entity')->count();
        if ($inventoryCount === 0) {
            return [];
        }

        return [
            'inventories' => [
                'name' => __('items.show.tabs.inventories'),
                'route' => 'items.inventories',
                'count' => $inventoryCount,
            ],
        ];
    }

    protected function locationExtra(): array
    {
        if (! $this->campaign->enabled('characters')) {
            return [];
        }

        /** @var Location $location */
        $location = $this->entity->child;
        $count = $location->setRelation('entity', $this->entity)->allCharacters()->count();
        if ($count === 0) {
            return [];
        }

        return [
            'characters' => [
                'name' => Module::for(EntityTypeCode::Character)->plural(),
                'route' => 'locations.characters',
                'count' => $count,
            ],
        ];
    }

    protected function mapExtra(): array
    {
        if (! isset($this->user) || ! $this->user->can('update', $this->entity)) {
            return [];
        }

        /** @var Map $map */
        $map = $this->entity->child;

        return [
            'layers' => [
                'name' => __('maps.panels.layers'),
                'route' => 'maps.map_layers.index',
                'count' => $map->layers()->count(),
            ],
            'groups' => [
                'name' => __('maps.panels.groups'),
                'route' => 'maps.map_groups.index',
                'count' => $map->groups()->count(),
            ],
            'markers' => [
                'name' => __('maps.panels.markers'),
                'route' => 'maps.map_markers.index',
                'count' => $map->markers()->count(),
            ],
        ];
    }

    protected function organisationExtra(): array
    {
        if (! $this->campaign->enabled('characters')) {
            return [];
        }

        /** @var Organisation $model */
        $model = $this->entity->child;
        $count = $model->allMembersCount();
        if ($count === 0) {
            return [];
        }

        return [
            'members' => [
                'name' => __('organisations.fields.members'),
                'route' => 'organisations.members',
                'count' => $count,
            ],
        ];
    }

    protected function questExtra(): array
    {
        /** @var Quest $model */
        $model = $this->entity->child;

        return [
            'elements' => [
                'name' => __('quests.show.tabs.elements'),
                'route' => 'quests.quest_elements.index',
                'count' => $model->elements()->with('entity')->has('entity')->count(),
            ],
        ];
    }

    protected function timelineExtra(): array
    {
        if (! isset($this->user) || ! $this->user->can('update', $this->entity)) {
            return [];
        }

        /** @var Timeline $model */
        $model = $this->entity->child;

        return [
            'eras' => [
                'name' => __('timelines.fields.eras'),
                'route' => 'timelines.timeline_eras.index',
                'count' => $model->eras()->count(),
            ],
            'reorder' => [
                'name' => __('crud.actions.reorder'),
                'route' => 'timelines.reorder',
            ],
        ];
    }

    protected function ordered(): array
    {
        $this->ordered = [];
        if (Arr::has($this->items, 'first')) {
            $this->ordered[] = $this->items['first'];
        }
        if (Arr::has($this->items, 'second')) {
            $this->ordered[] = $this->items['second'];
        }
        if (Arr::has($this->items, 'third')) {
            $sortedItems = array_combine(array_keys($this->items['third']), array_column($this->items['third'], 'name'));

            $collator = new \Collator(app()->getLocale());
            $collator->asort($sortedItems);

            $sortedMenuItems = [];
            foreach ($sortedItems as $key => $item) {
                $sortedMenuItems[$key] = $this->items['third'][$key];
            }

            $this->ordered[] = $sortedMenuItems;
        }
        if (Arr::has($this->items, 'fourth')) {
            $this->ordered[] = $this->items['fourth'];
        }

        return $this->ordered;
    }
}
