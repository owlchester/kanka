<?php

use App\Enums\EntityTypeCode;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\EntityType;
use App\Models\Location;
use App\Models\Quest;
use App\Models\QuestElement;
use App\Models\Tag;
use App\Services\Entity\ListingFilterService;
use App\Services\FilterService;

it('uses custom module fields and supports filtering by relations', function () {
    $this->asUser()->withCampaign();
    $category = new EntityType(['code' => 'mystery', 'is_special' => true, 'is_enabled' => true]);
    $category->campaign_id = 1;
    $category->singular = 'Mystery';
    $category->plural = 'Mysteries';
    $category->icon = 'fa-solid fa-question';
    $category->save();
    $config = app(ListingFilterService::class)->campaign(Campaign::firstOrFail())->entityType($category)->configuration([]);
    $fields = collect($config['fields'])->keyBy('field');
    expect($fields->where('common', true)->keys()->all())->toBe(['locations', 'tags', 'type', 'status_id'])
        ->and($fields['connection_target']['secondary'])->toBe('connection_name');
});

it('filters quests by linked entry, role and missing or excluded instigator', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Quest->entityType();
    $target = Character::factory()->create(['campaign_id' => 1])->entity;
    $quest = Quest::factory()->create(['campaign_id' => 1, 'instigator_id' => $target->id]);
    $other = Quest::factory()->create(['campaign_id' => 1, 'instigator_id' => null]);
    QuestElement::factory()->create(['quest_id' => $quest->id, 'entity_id' => $target->id, 'role' => 'Guide']);
    $matches = fn (array $params) => $this->getJson(route('entities.index-api', [1, $type, '_clean' => 1, ...$params]))
        ->assertSuccessful()->assertJsonCount(1, 'entities.data')->json('entities.data.0.id');
    expect($matches(['quest_element_id' => $target->id, 'element_role' => 'Guide']))->toBe($quest->entity->id)
        ->and($matches(['quest_element_id_option' => 'none']))->toBe($other->entity->id)
        ->and($matches(['element_role' => '!Guide']))->toBe($other->entity->id)
        ->and($matches(['instigator_id_option' => 'none']))->toBe($other->entity->id)
        ->and($matches(['instigator_id_option' => 'exclude', 'instigator_id' => $target->id]))->toBe($other->entity->id);
});

it('offers only supported fields and module-specific common filters', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();
    foreach (EntityTypeCode::cases() as $code) {
        if ($code === EntityTypeCode::Bookmark) {
            continue;
        }
        $type = $code->entityType();
        $config = app(ListingFilterService::class)->campaign($campaign)->entityType($type)->configuration([]);
        $fields = collect($config['fields']);
        $supported = array_merge($type->getClass()->getFilterableColumns(), ['locations']);
        expect($fields->where('common', true)->count(), $code->value)->toBeBetween(1, 4)
            ->and($fields->pluck('field')->diff($supported)->all())->toBeEmpty()
            ->and($fields->pluck('secondary')->filter()->diff($supported)->all())->toBeEmpty()
            ->and($fields->reject(fn ($field) => is_bool($field['common']) && ! isset($field['model'])
                && is_string($field['label']) && ! str_contains($field['label'], '.fields.'))->pluck('field')->all())->toBeEmpty();
    }
});

it('loads the quick filters once with selected labels scoped to this campaign', function () {
    $this->asUser()->withCampaign()->withCampaigns();
    $type = EntityTypeCode::Character->entityType();
    $location = Location::factory()->create(['campaign_id' => 1, 'name' => 'Greyhaven']);
    $tag = Tag::factory()->create(['campaign_id' => 1, 'name' => 'Guild']);
    $foreign = Location::factory()->create(['campaign_id' => 2, 'name' => 'Other world']);

    $config = $this->get(route('entities.index', [
        1, $type, '_clean' => 1, 'locations' => [$location->id, $foreign->id], 'tags' => [$tag->id],
    ]))->assertSuccessful()->assertSee('data-filters=', false)->viewData('filterConfig');

    $fields = collect($config['fields'])->keyBy('field');
    expect($fields->where('common', true)->keys()->all())->toBe(['locations', 'tags', 'organisations', 'has_image'])
        ->and($fields['has_image']['type'])->toBe('boolean')
        ->and($fields['tags']['multiple'])->toBeTrue()
        ->and($fields['locations']['operators'])->toHaveKey('children')
        ->and($fields['attribute_name']['secondary'])->toBe('attribute_value')
        ->and($config['labels']['locations']->all())->toBe([$location->id => 'Greyhaven'])
        ->and($config['labels']['tags']->all())->toBe([$tag->id => 'Guild']);
});

it('keeps private filters and inaccessible lookup names out of a player listing', function () {
    $this->asUser()->withCampaign();
    $location = Location::factory()->create(['campaign_id' => 1]);
    $location->entity->update(['is_private' => true]);
    Character::factory()->create(['campaign_id' => 1])->entity->update(['type' => 'Secret', 'is_private' => true]);
    $this->asPlayer();
    $type = EntityTypeCode::Character->entityType();
    $config = $this->get(route('entities.index', [1, $type, 'locations' => [$location->id]]))
        ->assertSuccessful()->viewData('filterConfig');
    expect(array_column($config['fields'], 'field'))->not->toContain('is_private')
        ->and(array_column($config['fields'], 'suggestions'))->toBeEmpty()
        ->and($config['labels']['locations'])->toBeEmpty();
});

it('round trips reserved characters and repeated IDs through bookmark filters', function () {
    $this->asUser()->withCampaign();
    $values = ['name' => 'Ada & Bo + C', 'tags' => ['8', '9'], 'has_image' => '0'];
    $service = app(FilterService::class)->campaign(Campaign::firstOrFail())
        ->entityType(EntityTypeCode::Character->entityType())->options($values);
    $service->build();
    parse_str($service->clipboardFilters(), $restored);
    expect($restored)->toBe($values);
});

it('replaces active conditions and preserves a negative boolean and sort when clearing', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Character->entityType();
    Character::factory()->create(['campaign_id' => 1]);
    $url = fn (array $params) => route('entities.index-api', [1, $type, '_clean' => 1, ...$params]);
    $this->getJson($url(['order' => 'title', 'tags' => [8, 9], 'tags_option' => 'any']))
        ->assertSuccessful()->assertJsonPath('filters.values.tags', ['8', '9']);
    $this->getJson($url(['has_image' => 0, 'locations_option' => 'none']))
        ->assertSuccessful()->assertJsonPath('filters.values', ['has_image' => '0', 'locations_option' => 'none'])
        ->assertJsonCount(1, 'entities.data');
    $this->getJson($url([]))->assertSuccessful()
        ->assertJsonPath('filters.values', [])->assertJsonPath('filters.active', false)->assertJsonPath('order.title', 'asc');
});
