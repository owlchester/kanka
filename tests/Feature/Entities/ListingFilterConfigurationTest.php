<?php

use App\Enums\EntityTypeCode;
use App\Enums\Visibility;
use App\Models\Bookmark;
use App\Models\Campaign;
use App\Models\CampaignPermission;
use App\Models\Character;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\Location;
use App\Models\Quest;
use App\Models\QuestElement;
use App\Models\Race;
use App\Models\Relation;
use App\Models\Tag;
use App\Services\Entity\ListingFilterService;
use App\Services\FilterService;
use Illuminate\Http\Request;
use Illuminate\Session\FileSessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Manager;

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
    expect($fields->where('common', true)->keys()->all())->toBe(['type', 'locations', 'tags', 'organisations'])
        ->and($fields['has_image']['type'])->toBe('boolean')
        ->and($fields['has_image']['common'])->toBeFalse()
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

it('prevents connection filters from leaking admin-only relations or inaccessible targets in custom and standard categories', function () {
    $this->asUser()->withCampaign();
    $category = new EntityType(['code' => 'mystery', 'is_special' => true, 'is_enabled' => true]);
    $category->campaign_id = 1;
    $category->singular = 'Mystery';
    $category->plural = 'Mysteries';
    $category->icon = 'fa-solid fa-question';
    $category->save();

    $restrictedCategory = new EntityType(['code' => 'secret_lore', 'is_special' => true, 'is_enabled' => true]);
    $restrictedCategory->campaign_id = 1;
    $restrictedCategory->singular = 'Secret Lore';
    $restrictedCategory->plural = 'Secret Lores';
    $restrictedCategory->icon = 'fa-solid fa-lock';
    $restrictedCategory->save();

    CampaignPermission::create([
        'campaign_role_id' => 3,
        'access' => true,
        'action' => CampaignPermission::ACTION_READ,
        'entity_type_id' => $category->id,
    ]);

    $visibleOwner = Character::factory()->create(['campaign_id' => 1, 'name' => 'Visible Hero']);
    $hiddenRelationOwner = Character::factory()->create(['campaign_id' => 1, 'name' => 'Hidden Rel Hero']);
    $privateTargetOwner = Character::factory()->create(['campaign_id' => 1, 'name' => 'Private Target Hero']);
    $aclTargetOwner = Character::factory()->create(['campaign_id' => 1, 'name' => 'ACL Target Hero']);

    $customVisible = Entity::forceCreate(['campaign_id' => 1, 'type_id' => $category->id, 'name' => 'Visible Mystery']);
    $customHiddenRel = Entity::forceCreate(['campaign_id' => 1, 'type_id' => $category->id, 'name' => 'Hidden Rel Mystery']);
    $customPrivateTarget = Entity::forceCreate(['campaign_id' => 1, 'type_id' => $category->id, 'name' => 'Private Target Mystery']);
    $customAclTarget = Entity::forceCreate(['campaign_id' => 1, 'type_id' => $category->id, 'name' => 'ACL Target Mystery']);

    $publicTarget = Location::factory()->create(['campaign_id' => 1, 'name' => 'Public Keep'])->entity;
    $privateTarget = Location::factory()->create(['campaign_id' => 1, 'name' => 'Secret Vault'])->entity;
    $privateTarget->update(['is_private' => true]);
    $aclTarget = Entity::forceCreate(['campaign_id' => 1, 'type_id' => $restrictedCategory->id, 'name' => 'Forbidden Tome']);

    foreach ([$visibleOwner->entity, $customVisible] as $owner) {
        Relation::factory()->create([
            'campaign_id' => 1,
            'owner_id' => $owner->id,
            'target_id' => $publicTarget->id,
            'relation' => 'Ally',
            'visibility_id' => Visibility::All,
        ]);
    }
    foreach ([$hiddenRelationOwner->entity, $customHiddenRel] as $owner) {
        Relation::factory()->create([
            'campaign_id' => 1,
            'owner_id' => $owner->id,
            'target_id' => $publicTarget->id,
            'relation' => 'Secret Ally',
            'visibility_id' => Visibility::Admin,
        ]);
    }
    foreach ([$privateTargetOwner->entity, $customPrivateTarget] as $owner) {
        Relation::factory()->create([
            'campaign_id' => 1,
            'owner_id' => $owner->id,
            'target_id' => $privateTarget->id,
            'relation' => 'Secret Ally',
            'visibility_id' => Visibility::All,
        ]);
    }
    foreach ([$aclTargetOwner->entity, $customAclTarget] as $owner) {
        Relation::factory()->create([
            'campaign_id' => 1,
            'owner_id' => $owner->id,
            'target_id' => $aclTarget->id,
            'relation' => 'Secret Ally',
            'visibility_id' => Visibility::All,
        ]);
    }

    $this->asPlayer();

    $console = new ReflectionProperty(app(), 'isRunningInConsole');
    $console->setValue(app(), false);

    try {
        $characterType = EntityTypeCode::Character->entityType();
        foreach ([$category, $characterType] as $entityType) {
            $byTarget = $this->getJson(route('entities.index-api', [
                1, $entityType, '_clean' => 1, 'connection_target' => $publicTarget->id,
            ]))->assertSuccessful();
            $expectedVisibleId = $entityType->id === $category->id ? $customVisible->id : $visibleOwner->entity->id;
            expect(Arr::pluck($byTarget->json('entities.data'), 'id'))->toBe([$expectedVisibleId]);

            $byPrivateTarget = $this->getJson(route('entities.index-api', [
                1, $entityType, '_clean' => 1, 'connection_target' => $privateTarget->id,
            ]))->assertSuccessful();
            expect($byPrivateTarget->json('entities.data'))->toBeEmpty();

            $byAclTarget = $this->getJson(route('entities.index-api', [
                1, $entityType, '_clean' => 1, 'connection_target' => $aclTarget->id,
            ]))->assertSuccessful();
            expect($byAclTarget->json('entities.data'))->toBeEmpty();

            $byName = $this->getJson(route('entities.index-api', [
                1, $entityType, '_clean' => 1, 'connection_target' => '', 'connection_name' => 'Ally',
            ]))->assertSuccessful();
            expect(Arr::pluck($byName->json('entities.data'), 'id'))->toBe([$expectedVisibleId]);
        }

        // Standard child-model filter path also enforces visibility and readable targets.
        expect(Character::query()->filter(['connection_name' => 'Ally'])->pluck('characters.id')->all())
            ->toBe([$visibleOwner->id]);
        expect(Character::query()->filter(['connection_target' => $privateTarget->id])->pluck('characters.id')->all())
            ->toBeEmpty();
        expect(Character::query()->filter(['connection_target' => $aclTarget->id])->pluck('characters.id')->all())
            ->toBeEmpty();
    } finally {
        $console->setValue(app(), true);
    }
});

it('saves explicit bookmark snapshots without reading another tabs shared session filters', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Character->entityType();

    // Tab 1 renders the bookmark dialog with its explicit snapshot
    $modal = $this->get(route('filters.modal_form', [
        1, $type, 'm' => 'table', 'filters' => 'type=Ranger&tags[]=8',
    ]))->assertSuccessful();
    $modal->assertSee('name="m" value="table"', false)
        ->assertSee('name="filters" value="type=Ranger&amp;tags[]=8"', false);

    // Tab 2 mutates the shared session filters before Tab 1 submits
    $this->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Wizard']))
        ->assertSuccessful();

    // Tab 1 submits the bookmark form with its explicit snapshot + unknown noise key
    $response = $this->get(route('save-filters', [
        1, $type, 'name' => 'Rangers', 'm' => 'table', 'filters' => 'type=Ranger&tags[]=8&evil=1&bookmark=99',
    ]));
    $response->assertRedirect();

    $bookmark = Bookmark::latest('id')->firstOrFail();
    expect($bookmark->name)->toBe('Rangers')
        ->and($bookmark->filters)->toBe('m=table&type=Ranger&tags[]=8');
});

it('does not support legacy option-only family or race parameters on listing endpoints', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Character->entityType();
    $race = Race::factory()->create(['campaign_id' => 1]);
    $linked = Character::factory()->create(['campaign_id' => 1]);
    $linked->races()->attach($race->id);
    $unlinked = Character::factory()->create(['campaign_id' => 1]);

    // Legacy option-only parameter is ignored on both query and display state
    $legacy = $this->getJson(route('entities.index-api', [
        1, $type, '_clean' => 1, 'race_id_option' => 'none',
    ]))->assertSuccessful();
    expect($legacy->json('filters.values'))->toBe([])
        ->and($legacy->json('filters.count'))->toBe(0)
        ->and($legacy->json('filters.active'))->toBeFalse()
        ->and(Arr::pluck($legacy->json('entities.data'), 'id'))
        ->toEqualCanonicalizing([$linked->entity->id, $unlinked->entity->id]);

    // Canonical option works cleanly
    $canonical = $this->getJson(route('entities.index-api', [
        1, $type, '_clean' => 1, 'races_option' => 'none',
    ]))->assertSuccessful();
    expect($canonical->json('filters.values'))->toBe(['races_option' => 'none'])
        ->and($canonical->json('filters.count'))->toBe(1)
        ->and($canonical->json('filters.active'))->toBeTrue()
        ->and(Arr::pluck($canonical->json('entities.data'), 'id'))->toBe([$unlinked->entity->id]);
});

it('restores explicit order clear and per page preferences and omits unused metadata', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Character->entityType();
    Character::factory()->create(['campaign_id' => 1]);

    $sorted = $this->getJson(route('entities.index-api', [
        1, $type, '_clean' => 1, 'order' => 'title', 'pp' => 45,
    ]))->assertSuccessful();
    expect($sorted->json('order'))->toBe(['title' => 'asc'])
        ->and($sorted->json('preferences.per_page'))->toBe(45)
        ->and($sorted->json('filters'))->not->toHaveKey('unfilteredCount')
        ->and($sorted->json('filters.urls'))->not->toHaveKey('form');

    $cleared = $this->getJson(route('entities.index-api', [
        1, $type, '_clean' => 1, 'order' => 'clear',
    ]))->assertSuccessful();
    expect($cleared->json('order'))->toBe([])
        ->and($cleared->json('preferences.per_page'))->toBe(25);

    // Separate connection filter form remains intact
    $this->get(route('filters.form-connection', [1]))->assertSuccessful();
});

it('validates explicit bookmark snapshot shapes and length limits consistently at render and save', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Character->entityType();

    // Oversized snapshot fails validation at both render and save before parsing
    $oversized = 'name=' . str_repeat('a', 4005);
    $this->getJson(route('filters.modal_form', [1, $type, 'filters' => $oversized]))
        ->assertUnprocessable();
    $this->getJson(route('save-filters', [1, $type, 'filters' => $oversized]))
        ->assertUnprocessable();

    // Malformed shapes and disallowed operators fail at both render and save
    foreach ([
        'name[]=Ada&name[]=Bo',
        'tags[]=abc',
        'tags_option=bogus',
        'connection_target=1&connection_target_option=exclude',
        'has_image=2',
    ] as $malformed) {
        $this->getJson(route('filters.modal_form', [1, $type, 'filters' => $malformed]))
            ->assertUnprocessable();
        $this->getJson(route('save-filters', [1, $type, 'filters' => $malformed]))
            ->assertUnprocessable();
    }

    // Preserves valid multi-IDs, presence checks, zero values, and standalone relation names
    $valid = 'tags[]=8&tags[]=9&locations_option=none&has_image=0&attribute_name=HP&attribute_value=0&connection_name=Ally';
    $this->get(route('filters.modal_form', [1, $type, 'm' => 'grid', 'filters' => $valid]))
        ->assertSuccessful()
        ->assertSee('name="m" value="grid"', false);

    $this->get(route('save-filters', [1, $type, 'name' => 'Snapshot', 'm' => 'grid', 'filters' => $valid]))
        ->assertRedirect();

    $bookmark = Bookmark::latest('id')->firstOrFail();
    expect($bookmark->filters)->toBe('m=grid&tags[]=8&tags[]=9&locations_option=none&has_image=0&attribute_name=HP&attribute_value=0&connection_name=Ally');
});

it('prevents out-of-order concurrent live requests from overwriting newer session state', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Character->entityType();
    $character = Character::factory()->create(['campaign_id' => 1, 'name' => 'Merlin']);
    $character->entity->update(['type' => 'Wizard']);

    // Newer live request (seq=2) completes before older aborted request (seq=1)
    $this->withHeaders(['X-Listing-Client' => 'tab-1', 'X-Listing-Seq' => '2'])
        ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Wizard', 'order' => 'title']))
        ->assertSuccessful();

    $this->withHeaders(['X-Listing-Client' => 'tab-1', 'X-Listing-Seq' => '1'])
        ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Ranger', 'order' => 'name']))
        ->assertSuccessful();

    // Subsequent bare request must retain seq=2 state, not stale seq=1
    $this->getJson(route('entities.index-api', [1, $type]))
        ->assertSuccessful()
        ->assertJsonPath('filters.values.type', 'Wizard')
        ->assertJsonPath('order', ['title' => 'asc']);

    // A new client/tab can still update session normally
    $this->withHeaders(['X-Listing-Client' => 'tab-2', 'X-Listing-Seq' => '1'])
        ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Bard']))
        ->assertSuccessful();

    $this->getJson(route('entities.index-api', [1, $type]))
        ->assertSuccessful()
        ->assertJsonPath('filters.values.type', 'Bard');
});

it('strips previously stored legacy option-only family and race filters from session and queries', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Character->entityType();
    $race = Race::factory()->create(['campaign_id' => 1]);
    $linked = Character::factory()->create(['campaign_id' => 1]);
    $linked->races()->attach($race->id);
    $unlinked = Character::factory()->create(['campaign_id' => 1]);

    session()->put('filterService-filter-' . $type->id . '-1', [
        'race_id' => null,
        'race_id_option' => 'none',
        'family_id' => '',
        'family_id_option' => 'exclude',
    ]);

    // Bare (non-clean) listing strips stale legacy option-only session entries
    $bare = $this->getJson(route('entities.index-api', [1, $type]))->assertSuccessful();
    expect($bare->json('filters.values'))->toBe([])
        ->and($bare->json('filters.active'))->toBeFalse()
        ->and(Arr::pluck($bare->json('entities.data'), 'id'))
        ->toEqualCanonicalizing([$linked->entity->id, $unlinked->entity->id]);

    // Direct clean query with blank legacy ID + option also produces no filter
    $clean = $this->getJson(route('entities.index-api', [
        1, $type, '_clean' => 1, 'family_id' => '', 'family_id_option' => 'exclude',
    ]))->assertSuccessful();
    expect($clean->json('filters.values'))->toBe([])
        ->and($clean->json('filters.active'))->toBeFalse();
});

it('rejects stale overlapping file-session commits and interleaved stale client sequences while ignoring query fallbacks', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Character->entityType();
    $campaign = Campaign::findOrFail(1);
    $wizard = Character::factory()->create(['campaign_id' => 1, 'name' => 'Merlin']);
    $wizard->entity->update(['type' => 'Wizard']);
    $ranger = Character::factory()->create(['campaign_id' => 1, 'name' => 'Aragorn']);
    $ranger->entity->update(['type' => 'Ranger']);

    // 1. Genuine overlapping concurrent FileSessionHandler stores (both opened before either commits)
    $sessionDir = sys_get_temp_dir() . '/kanka-session-lock-' . uniqid();
    File::makeDirectory($sessionDir, 0777, true);
    $manager = app('session');
    $driversProp = new ReflectionProperty(Manager::class, 'drivers');
    $originalDrivers = $driversProp->getValue($manager);
    $originalDriver = config('session.driver');
    $sessionId = str_repeat('a', 40);

    try {
        $handlerA = new FileSessionHandler(app('files'), $sessionDir, 120);
        $handlerB = new FileSessionHandler(app('files'), $sessionDir, 120);
        $storeA = new Store('kanka_session', $handlerA, $sessionId);
        $storeB = new Store('kanka_session', $handlerB, $sessionId);
        $storeA->start();
        $storeB->start();

        config(['session.driver' => 'file_concurrent_test']);

        $driversProp->setValue($manager, ['file_concurrent_test' => $storeA]);
        $reqA = Request::create('/w/1/t/' . $type->id . '/api', 'GET', ['_clean' => 1, 'type' => 'Wizard', 'order' => 'title']);
        $serviceA = app(FilterService::class)->campaign($campaign)->entityType($type)->model(new Character)->request($reqA);
        $serviceA->build(['name', 'title']);

        $driversProp->setValue($manager, ['file_concurrent_test' => $storeB]);
        $reqB = Request::create('/w/1/t/' . $type->id . '/api', 'GET', ['_clean' => 1, 'type' => 'Ranger', 'order' => 'name']);
        $serviceB = app(FilterService::class)->campaign($campaign)->entityType($type)->model(new Character)->request($reqB);
        $serviceB->build(['name', 'title']);

        // Overlapping commit: seq=2 commits to disk before seq=1 runs persistSession + save
        $driversProp->setValue($manager, ['file_concurrent_test' => $storeA]);
        $serviceA->persistSession('tab-overlap', 2);
        $storeA->save();

        $driversProp->setValue($manager, ['file_concurrent_test' => $storeB]);
        $serviceB->persistSession('tab-overlap', 1);
        $storeB->save();

        $verifyStore = new Store('kanka_session', new FileSessionHandler(app('files'), $sessionDir, 120), $sessionId);
        $verifyStore->start();
        expect($verifyStore->get('filterService-filter-' . $type->id . '-1'))->toBe(['type' => 'Wizard'])
            ->and($verifyStore->get('filterService-order-' . $type->id . '-1'))->toBe(['title' => 'asc']);
    } finally {
        $driversProp->setValue($manager, $originalDrivers);
        config(['session.driver' => $originalDriver]);
        File::deleteDirectory($sessionDir);
    }

    // 2. Interleaved clients: A2 -> B1 -> A1 must reject A1, while A3 updates normally
    $this->flushHeaders()->withHeaders(['X-Listing-Client' => 'tab-a', 'X-Listing-Seq' => '2'])
        ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Wizard', 'order' => 'title']))
        ->assertSuccessful();

    $this->flushHeaders()->withHeaders(['X-Listing-Client' => 'tab-b', 'X-Listing-Seq' => '1'])
        ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Bard', 'order' => 'name']))
        ->assertSuccessful();

    $this->flushHeaders()->withHeaders(['X-Listing-Client' => 'tab-a', 'X-Listing-Seq' => '1'])
        ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Ranger', 'order' => 'updated_at']))
        ->assertSuccessful();

    $this->flushHeaders()->getJson(route('entities.index-api', [1, $type]))
        ->assertSuccessful()
        ->assertJsonPath('filters.values.type', 'Bard')
        ->assertJsonPath('order', ['name' => 'asc']);

    // 3. Malformed, partial headers, and query-param fallbacks must not persist or spoof seq
    foreach ([
        ['X-Listing-Client' => 'tab-a'],
        ['X-Listing-Seq' => '99'],
        ['X-Listing-Client' => 'bad$client', 'X-Listing-Seq' => '99'],
        ['X-Listing-Client' => 'tab-a', 'X-Listing-Seq' => '0'],
        ['X-Listing-Client' => 'tab-a', 'X-Listing-Seq' => 'abc'],
        ['X-Listing-Client' => 'tab-a', 'X-Listing-Seq' => '9999999999999'],
    ] as $badHeaders) {
        $this->flushHeaders()->withHeaders($badHeaders)
            ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Ranger', 'order' => 'updated_at']))
            ->assertSuccessful();
    }

    // Query _seq/_client fallbacks must be ignored when headers carry stale tab-a seq=1
    $this->flushHeaders()->withHeaders(['X-Listing-Client' => 'tab-a', 'X-Listing-Seq' => '1'])
        ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, '_client' => 'tab-spoof', '_seq' => '99', 'type' => 'Ranger', 'order' => 'updated_at']))
        ->assertSuccessful();

    $this->flushHeaders()->getJson(route('entities.index-api', [1, $type]))
        ->assertSuccessful()
        ->assertJsonPath('filters.values.type', 'Bard')
        ->assertJsonPath('order', ['name' => 'asc']);

    // 4. Shared sort key interaction between bookmark and main listing
    $this->flushHeaders()->withHeaders(['X-Listing-Client' => 'tab-a', 'X-Listing-Seq' => '3'])
        ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Wizard', 'order' => 'title']))
        ->assertSuccessful();

    // Stale bookmark seq=1 cannot overwrite the shared sort key
    $this->flushHeaders()->withHeaders(['X-Listing-Client' => 'tab-a', 'X-Listing-Seq' => '1'])
        ->getJson(route('entities.index-api', [1, $type, '_from' => 'bookmark', '_clean' => 1, 'type' => 'Ranger', 'order' => 'name']))
        ->assertSuccessful();

    $this->flushHeaders()->getJson(route('entities.index-api', [1, $type]))
        ->assertSuccessful()
        ->assertJsonPath('filters.values.type', 'Wizard')
        ->assertJsonPath('order', ['title' => 'asc']);

    // Newer bookmark seq=4 updates shared sort while preserving separate main filter session
    $this->flushHeaders()->withHeaders(['X-Listing-Client' => 'tab-a', 'X-Listing-Seq' => '4'])
        ->getJson(route('entities.index-api', [1, $type, '_from' => 'bookmark', '_clean' => 1, 'type' => 'Ranger', 'order' => 'updated_at']))
        ->assertSuccessful();

    $this->flushHeaders()->getJson(route('entities.index-api', [1, $type]))
        ->assertSuccessful()
        ->assertJsonPath('filters.values.type', 'Wizard')
        ->assertJsonPath('order', ['updated_at' => 'asc']);
});

it('preserves valid disabled-module criteria and rejects invalid calendar dates in bookmark snapshots', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $campaign->setting->update(['families' => false]);
    $type = EntityTypeCode::Character->entityType();

    // Active disabled-module canonical filter stays valid across render and save
    $this->get(route('filters.modal_form', [1, $type, 'filters' => 'families_option=none']))
        ->assertSuccessful();

    $this->get(route('save-filters', [1, $type, 'name' => 'No Family', 'm' => 'grid', 'filters' => 'families_option=none']))
        ->assertRedirect();

    expect(Bookmark::latest('id')->firstOrFail()->filters)->toBe('m=grid&families_option=none');

    // Invalid calendar dates fail at both render and save (Journal exposes date_start / date_end)
    $journalType = EntityTypeCode::Journal->entityType();
    foreach ([
        'date_start=2026-02-31',
        'date_end=2026-13-01',
        'date_start=2025-02-29&date_end=2026-03-01',
    ] as $invalidDate) {
        $this->getJson(route('filters.modal_form', [1, $journalType, 'filters' => $invalidDate]))
            ->assertUnprocessable();
        $this->getJson(route('save-filters', [1, $journalType, 'filters' => $invalidDate]))
            ->assertUnprocessable();
    }

    // Valid calendar date range (including one-sided and leap-day) passes render and save
    $validRange = 'date_start=2024-02-29&date_end=2026-03-01';
    $this->get(route('filters.modal_form', [1, $journalType, 'filters' => $validRange]))
        ->assertSuccessful();
    $this->get(route('save-filters', [1, $journalType, 'name' => 'Valid Dates', 'm' => 'grid', 'filters' => $validRange]))
        ->assertRedirect();
    expect(Bookmark::latest('id')->firstOrFail()->filters)->toBe('m=grid&' . $validRange);
});

it('treats only _clean=1 or true as clean and loads session for false, 0, empty, or absent', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Character->entityType();

    $this->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Wizard']))
        ->assertSuccessful();

    foreach ([
        'absent' => [],
        'empty' => ['_clean' => ''],
        'zero' => ['_clean' => '0'],
        'false' => ['_clean' => 'false'],
    ] as $params) {
        $this->getJson(route('entities.index-api', [1, $type, ...$params]))
            ->assertSuccessful()
            ->assertJsonPath('filters.values.type', 'Wizard');
    }

    foreach (['1', 'true'] as $truthyClean) {
        $res = $this->getJson(route('entities.index-api', [1, $type, '_clean' => $truthyClean]))
            ->assertSuccessful();
        expect($res->json('filters.values'))->toBe([]);
    }
});

it('protects committed live state against trailing stale Store::save() and preserves numeric client ID watermarks', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Character->entityType();
    $campaign = Campaign::findOrFail(1);

    // 1. Overlapping FileSessionHandler stores: persist(1) -> persist(2) -> save(2) -> save(1)
    $sessionDir = sys_get_temp_dir() . '/kanka-session-save-race-' . uniqid();
    File::makeDirectory($sessionDir, 0777, true);
    $manager = app('session');
    $driversProp = new ReflectionProperty(Manager::class, 'drivers');
    $originalDrivers = $driversProp->getValue($manager);
    $originalDriver = config('session.driver');
    $sessionId = str_repeat('b', 40);

    try {
        $store1 = new Store('kanka_session', new FileSessionHandler(app('files'), $sessionDir, 120), $sessionId);
        $store2 = new Store('kanka_session', new FileSessionHandler(app('files'), $sessionDir, 120), $sessionId);
        $store1->start();
        $store2->start();

        config(['session.driver' => 'file_save_race_test']);

        $driversProp->setValue($manager, ['file_save_race_test' => $store1]);
        $req1 = Request::create('/w/1/t/' . $type->id . '/api', 'GET', ['_clean' => 1, 'type' => 'Ranger', 'order' => 'name']);
        $service1 = app(FilterService::class)->campaign($campaign)->entityType($type)->model(new Character)->request($req1);
        $service1->build(['name', 'title']);
        $service1->persistSession('tab-race', 1);

        $driversProp->setValue($manager, ['file_save_race_test' => $store2]);
        $req2 = Request::create('/w/1/t/' . $type->id . '/api', 'GET', ['_clean' => 1, 'type' => 'Wizard', 'order' => 'title']);
        $service2 = app(FilterService::class)->campaign($campaign)->entityType($type)->model(new Character)->request($req2);
        $service2->build(['name', 'title']);
        $service2->persistSession('tab-race', 2);

        // Trailing middleware save order: newer commits first, then older overwrites disk
        $store2->save();
        $store1->save();

        $verifyStore = new Store('kanka_session', new FileSessionHandler(app('files'), $sessionDir, 120), $sessionId);
        $verifyStore->start();
        $driversProp->setValue($manager, ['file_save_race_test' => $verifyStore]);
        $bareReq = Request::create('/w/1/t/' . $type->id . '/api', 'GET', []);
        $verifyService = app(FilterService::class)->campaign($campaign)->entityType($type)->model(new Character)->request($bareReq);
        $verifyService->build(['name', 'title']);

        expect($verifyService->filters())->toBe(['type' => 'Wizard'])
            ->and($verifyService->order())->toBe(['title' => 'asc']);
    } finally {
        $driversProp->setValue($manager, $originalDrivers);
        config(['session.driver' => $originalDriver]);
        File::deleteDirectory($sessionDir);
    }

    // 2. Digits-only client ID ('42'): A2 -> B1 -> A1 must reject stale A1, while A3 updates
    $this->flushHeaders()->withHeaders(['X-Listing-Client' => '42', 'X-Listing-Seq' => '2'])
        ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Wizard', 'order' => 'title']))
        ->assertSuccessful();

    $this->flushHeaders()->withHeaders(['X-Listing-Client' => 'tab-b', 'X-Listing-Seq' => '1'])
        ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Bard', 'order' => 'name']))
        ->assertSuccessful();

    $this->flushHeaders()->withHeaders(['X-Listing-Client' => '42', 'X-Listing-Seq' => '1'])
        ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Ranger', 'order' => 'updated_at']))
        ->assertSuccessful();

    $this->flushHeaders()->getJson(route('entities.index-api', [1, $type]))
        ->assertSuccessful()
        ->assertJsonPath('filters.values.type', 'Bard')
        ->assertJsonPath('order', ['name' => 'asc']);

    $this->flushHeaders()->withHeaders(['X-Listing-Client' => '42', 'X-Listing-Seq' => '3'])
        ->getJson(route('entities.index-api', [1, $type, '_clean' => 1, 'type' => 'Cleric', 'order' => 'title']))
        ->assertSuccessful();

    $this->flushHeaders()->getJson(route('entities.index-api', [1, $type]))
        ->assertSuccessful()
        ->assertJsonPath('filters.values.type', 'Cleric')
        ->assertJsonPath('order', ['title' => 'asc']);
});

it('matches child grid entry, Back, and refresh results consistently when archived children exist', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Location->entityType();

    $parent = Location::factory()->create(['campaign_id' => 1, 'name' => 'Capital']);
    $activeChild = Location::factory()->create(['campaign_id' => 1, 'name' => 'Active Quarter']);
    $activeChild->entity->update(['parent_id' => $parent->entity->id]);
    $archivedChild = Location::factory()->create(['campaign_id' => 1, 'name' => 'Ruined Quarter']);
    $archivedChild->entity->forceFill(['parent_id' => $parent->entity->id, 'archived_at' => now()])->save();

    // Grid child entry (children=1)
    $entry = $this->getJson(route('entities.index-api', [1, $type, 'parent_id' => $parent->entity->id, 'children' => 1]))
        ->assertSuccessful();
    expect(Arr::pluck($entry->json('entities.data'), 'id'))->toBe([$activeChild->entity->id]);

    // Back / full API fetch / refresh from the pushed browser URL (no children=1)
    $refresh = $this->getJson(route('entities.index-api', [1, $type, 'parent_id' => $parent->entity->id]))
        ->assertSuccessful()
        ->assertJsonPath('filters.active', false)
        ->assertJsonPath('bookmarkable', false);
    expect($refresh->json('filters.values'))->toBe([])
        ->and(Arr::pluck($refresh->json('entities.data'), 'id'))->toBe([$activeChild->entity->id]);

    // Full page render on refresh also excludes bare parent_id from filter config values
    $page = $this->get(route('entities.index', [1, $type, 'parent_id' => $parent->entity->id]))
        ->assertSuccessful()
        ->assertViewHas('parent');
    expect($page->viewData('filterService')->activeFilters())->toBe([]);

    // Explicit parent_id_option filter still behaves as an active filter
    $explicitFilter = $this->getJson(route('entities.index-api', [
        1, $type, '_clean' => 1, 'parent_id' => $parent->entity->id, 'parent_id_option' => 'include',
    ]))
        ->assertSuccessful()
        ->assertJsonPath('filters.active', true)
        ->assertJsonPath('bookmarkable', true);
    expect($explicitFilter->json('filters.values.parent_id'))->toBe((string) $parent->entity->id);

    // Explicit archive filter inside parent navigation works on both children=1 and full API
    $archivedEntry = $this->getJson(route('entities.index-api', [
        1, $type, '_clean' => 1, 'parent_id' => $parent->entity->id, 'archived' => 1, 'children' => 1,
    ]))->assertSuccessful();
    $archivedRefresh = $this->getJson(route('entities.index-api', [
        1, $type, '_clean' => 1, 'parent_id' => $parent->entity->id, 'archived' => 1,
    ]))->assertSuccessful();
    expect(Arr::pluck($archivedEntry->json('entities.data'), 'id'))->toBe([$archivedChild->entity->id])
        ->and(Arr::pluck($archivedRefresh->json('entities.data'), 'id'))->toBe([$archivedChild->entity->id]);

    // Session-persisted parent_id_option filter does not hijack bare child navigation/refresh
    $this->getJson(route('entities.index-api', [
        1, $type, '_clean' => 1, 'parent_id' => $parent->entity->id, 'parent_id_option' => 'exclude',
    ]))->assertSuccessful();

    $childEntry = $this->getJson(route('entities.index-api', [
        1, $type, 'parent_id' => $parent->entity->id, 'children' => 1,
    ]))->assertSuccessful()
        ->assertJsonPath('bookmarkable', false)
        ->assertJsonPath('filters.active', false)
        ->assertJsonPath('filters.count', 0);
    $childRefresh = $this->getJson(route('entities.index-api', [
        1, $type, 'parent_id' => $parent->entity->id,
    ]))->assertSuccessful()
        ->assertJsonPath('bookmarkable', false)
        ->assertJsonPath('filters.active', false)
        ->assertJsonPath('filters.count', 0);
    expect(Arr::pluck($childEntry->json('entities.data'), 'id'))->toBe([$activeChild->entity->id])
        ->and(Arr::pluck($childRefresh->json('entities.data'), 'id'))->toBe([$activeChild->entity->id])
        ->and($childEntry->json('filters.values'))->toBe([])
        ->and($childRefresh->json('filters.values'))->toBe([])
        ->and($childRefresh->json('parent.id'))->toBe($parent->entity->id);

    // Remaining non-parent filter preserves identical bookmarkable and filter metadata on children=1 and refresh
    $entryWithName = $this->getJson(route('entities.index-api', [
        1, $type, '_clean' => 1, 'name' => 'Active Quarter', 'parent_id' => $parent->entity->id, 'children' => 1,
    ]))->assertSuccessful()
        ->assertJsonPath('bookmarkable', true)
        ->assertJsonPath('filters.active', true)
        ->assertJsonPath('filters.count', 1)
        ->assertJsonPath('filters.values.name', 'Active Quarter');
    $refreshWithName = $this->getJson(route('entities.index-api', [
        1, $type, '_clean' => 1, 'name' => 'Active Quarter', 'parent_id' => $parent->entity->id,
    ]))->assertSuccessful()
        ->assertJsonPath('bookmarkable', true)
        ->assertJsonPath('filters.active', true)
        ->assertJsonPath('filters.count', 1)
        ->assertJsonPath('filters.values.name', 'Active Quarter');
    expect(Arr::pluck($entryWithName->json('entities.data'), 'id'))->toBe([$activeChild->entity->id])
        ->and(Arr::pluck($refreshWithName->json('entities.data'), 'id'))->toBe([$activeChild->entity->id]);
});

it('rejects stale FilterService session writes and sequence replays even after more than 16 intervening commits', function () {
    $this->asUser()->withCampaign();
    $type = EntityTypeCode::Character->entityType();
    $campaign = Campaign::findOrFail(1);

    $sessionDir = sys_get_temp_dir() . '/kanka-session-many-edits-' . uniqid();
    File::makeDirectory($sessionDir, 0777, true);
    $manager = app('session');
    $driversProp = new ReflectionProperty(Manager::class, 'drivers');
    $originalDrivers = $driversProp->getValue($manager);
    $originalDriver = config('session.driver');
    $sessionId = str_repeat('c', 40);

    try {
        config(['session.driver' => 'file_many_edits_test']);

        // Store 1 opens and commits seq=1, then stays open while seq=2..20 commit
        $store1 = new Store('kanka_session', new FileSessionHandler(app('files'), $sessionDir, 120), $sessionId);
        $store1->start();
        $driversProp->setValue($manager, ['file_many_edits_test' => $store1]);
        $req1 = Request::create('/w/1/t/' . $type->id . '/api', 'GET', ['_clean' => 1, 'type' => 'Seq1', 'order' => 'name']);
        $service1 = app(FilterService::class)->campaign($campaign)->entityType($type)->model(new Character)->request($req1)->deferSessionWrite();
        $service1->build(['name', 'title']);
        $service1->persistSession('tab-many', 1);

        foreach (range(2, 20) as $seq) {
            $storeN = new Store('kanka_session', new FileSessionHandler(app('files'), $sessionDir, 120), $sessionId);
            $storeN->start();
            $driversProp->setValue($manager, ['file_many_edits_test' => $storeN]);
            $reqN = Request::create('/w/1/t/' . $type->id . '/api', 'GET', [
                '_clean' => 1,
                'type' => 'Seq' . $seq,
                'order' => $seq === 20 ? 'title' : 'name',
            ]);
            $serviceN = app(FilterService::class)->campaign($campaign)->entityType($type)->model(new Character)->request($reqN)->deferSessionWrite();
            $serviceN->build(['name', 'title']);
            $serviceN->persistSession('tab-many', $seq);
            $storeN->save();
        }

        // Old Store 1 (seq=1) saves last after all 19 intervening commits
        $store1->save();

        // Fresh load must still read seq=20, not evicted seq=1
        $verifyStore = new Store('kanka_session', new FileSessionHandler(app('files'), $sessionDir, 120), $sessionId);
        $verifyStore->start();
        $driversProp->setValue($manager, ['file_many_edits_test' => $verifyStore]);
        $bareReq = Request::create('/w/1/t/' . $type->id . '/api', 'GET', []);
        $verifyService = app(FilterService::class)->campaign($campaign)->entityType($type)->model(new Character)->request($bareReq)->deferSessionWrite();
        $verifyService->build(['name', 'title']);

        expect($verifyService->filters())->toBe(['type' => 'Seq20'])
            ->and($verifyService->order())->toBe(['title' => 'asc']);

        // Replaying stale seq=2 afterwards must also be rejected against watermark=20
        $replayStore = new Store('kanka_session', new FileSessionHandler(app('files'), $sessionDir, 120), $sessionId);
        $replayStore->start();
        $driversProp->setValue($manager, ['file_many_edits_test' => $replayStore]);
        $replayReq = Request::create('/w/1/t/' . $type->id . '/api', 'GET', ['_clean' => 1, 'type' => 'Seq2Replay', 'order' => 'name']);
        $replayService = app(FilterService::class)->campaign($campaign)->entityType($type)->model(new Character)->request($replayReq)->deferSessionWrite();
        $replayService->build(['name', 'title']);
        $replayService->persistSession('tab-many', 2);
        $replayStore->save();

        $afterReplayStore = new Store('kanka_session', new FileSessionHandler(app('files'), $sessionDir, 120), $sessionId);
        $afterReplayStore->start();
        $driversProp->setValue($manager, ['file_many_edits_test' => $afterReplayStore]);
        $afterService = app(FilterService::class)->campaign($campaign)->entityType($type)->model(new Character)->request(Request::create('/w/1/t/' . $type->id . '/api', 'GET', []))->deferSessionWrite();
        $afterService->build(['name', 'title']);

        expect($afterService->filters())->toBe(['type' => 'Seq20'])
            ->and($afterService->order())->toBe(['title' => 'asc']);
    } finally {
        $driversProp->setValue($manager, $originalDrivers);
        config(['session.driver' => $originalDriver]);
        File::deleteDirectory($sessionDir);
    }
});
