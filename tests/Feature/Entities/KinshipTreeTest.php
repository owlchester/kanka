<?php

use App\Enums\Kinship;
use App\Enums\KinshipSubtype;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\Family;
use App\Models\Location;
use App\Models\Relation;

it('builds a character family tree with married parents union and deduplicated mirrors', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();

    $anakin = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Anakin'])->entity;
    $padme = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Padme'])->entity;
    $luke = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Luke'])->entity;
    $leia = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Leia'])->entity;

    // Partner relation (with mirror)
    $marriage = Relation::factory()->kinship(Kinship::Partner, KinshipSubtype::Married)->create([
        'campaign_id' => $campaign->id, 'owner_id' => $anakin->id, 'target_id' => $padme->id,
    ]);
    $marriage->createMirror();

    // Parent relations for Luke and Leia (with mirrors)
    foreach ([$luke, $leia] as $child) {
        foreach ([$anakin, $padme] as $parent) {
            $rel = Relation::factory()->kinship(Kinship::Parent, KinshipSubtype::Biological)->create([
                'campaign_id' => $campaign->id, 'owner_id' => $child->id, 'target_id' => $parent->id,
            ]);
            $rel->createMirror();
        }
    }

    // Explicit sibling relation between Luke and Leia (should be omitted since they share parents)
    Relation::factory()->kinship(Kinship::Sibling, KinshipSubtype::Full)->create([
        'campaign_id' => $campaign->id, 'owner_id' => $luke->id, 'target_id' => $leia->id,
    ]);

    $response = $this->getJson(route('entities.relations_map', [$campaign, $luke, 'option' => 'kinship']))
        ->assertOk()
        ->assertJsonPath('mode', 'kinship')
        ->assertJsonPath('focus_id', "p-{$luke->id}");

    expect($response->json('people'))->toHaveCount(4)
        ->and($response->json('unions'))->toHaveCount(1)
        ->and($response->json('unions.0.type'))->toBe('married')
        ->and($response->json('links'))->toHaveCount(2)
        ->and($response->json('siblings'))->toHaveCount(0);

    $unionId = $response->json('unions.0.id');
    foreach ($response->json('links') as $link) {
        expect($link['union_id'])->toBe($unionId)
            ->and($link['parent_id'])->toBeNull();
    }
});

it('connects a single-parent child directly without a union and keeps parentless sibling links', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();

    $parent = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Single Parent'])->entity;
    $child = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Child'])->entity;
    $sibling = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Half Sibling'])->entity;

    Relation::factory()->kinship(Kinship::Parent, KinshipSubtype::Adopted)->create([
        'campaign_id' => $campaign->id, 'owner_id' => $child->id, 'target_id' => $parent->id,
    ]);
    Relation::factory()->kinship(Kinship::Sibling, KinshipSubtype::Half)->create([
        'campaign_id' => $campaign->id, 'owner_id' => $child->id, 'target_id' => $sibling->id,
    ]);

    $response = $this->getJson(route('entities.relations_map', [$campaign, $child, 'option' => 'kinship']))
        ->assertOk();

    expect($response->json('unions'))->toHaveCount(0)
        ->and($response->json('links'))->toHaveCount(1)
        ->and($response->json('links.0.union_id'))->toBeNull()
        ->and($response->json('links.0.parent_id'))->toBe("p-{$parent->id}")
        ->and($response->json('links.0.child_id'))->toBe("p-{$child->id}")
        ->and($response->json('links.0.kind'))->toBe('adopted')
        ->and($response->json('siblings'))->toHaveCount(1)
        ->and($response->json('siblings.0.kind'))->toBe('half');
});

it('builds a family entity tree including members and married-in partners', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();

    $family = Family::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Skywalker']);
    $member = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Luke']);
    $partner = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Mara']);

    $family->members()->attach($member->id);

    Relation::factory()->kinship(Kinship::Partner, KinshipSubtype::Married)->create([
        'campaign_id' => $campaign->id,
        'owner_id' => $member->entity->id,
        'target_id' => $partner->entity->id,
    ]);

    $response = $this->getJson(route('entities.relations_map', [$campaign, $family->entity, 'option' => 'kinship']))
        ->assertOk()
        ->assertJsonPath('mode', 'kinship')
        ->assertJsonPath('focus_id', null);

    $names = collect($response->json('people'))->pluck('name')->all();
    expect($names)->toContain('Luke', 'Mara')
        ->and($response->json('unions'))->toHaveCount(1);
});

it('shows the Table/Graph/Kinship switcher for characters and families and omits Kinship for locations', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();
    $campaign->forceFill(['boost_count' => 1])->save();

    $character = Character::factory()->create(['campaign_id' => $campaign->id])->entity;
    $family = Family::factory()->create(['campaign_id' => $campaign->id])->entity;
    $location = Location::factory()->create(['campaign_id' => $campaign->id])->entity;

    $this->get(route('entities.relations.index', [$campaign, $character, 'mode' => 'kinship']))
        ->assertOk()
        ->assertSee('data-relations-switcher', false)
        ->assertSee('data-mode="table"', false)
        ->assertSee('data-mode="map"', false)
        ->assertSee('data-mode="kinship"', false)
        ->assertSee('mode="kinship"', false);

    $this->get(route('entities.relations.index', [$campaign, $family, 'mode' => 'map']))
        ->assertOk()
        ->assertSee('data-mode="kinship"', false);

    $this->get(route('entities.relations.index', [$campaign, $location, 'mode' => 'map']))
        ->assertOk()
        ->assertSee('data-mode="table"', false)
        ->assertSee('data-mode="map"', false)
        ->assertDontSee('data-mode="kinship"', false);

    $this->get(route('entities.relations.index', [$campaign, $character, 'mode' => 'table', 'partial' => 1]))
        ->assertOk()
        ->assertSee('entity-relations-table', false)
        ->assertDontSee('<!DOCTYPE html>', false);
});

it('shows the premium upsell for both web and kinship modes on non-boosted campaigns', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();
    $character = Character::factory()->create(['campaign_id' => $campaign->id])->entity;

    $this->get(route('entities.relations.index', [$campaign, $character, 'mode' => 'map']))
        ->assertOk()
        ->assertSee('data-upsell-copy="map"', false)
        ->assertDontSee('<relations-map', false);

    $this->get(route('entities.relations.index', [$campaign, $character, 'mode' => 'kinship']))
        ->assertOk()
        ->assertSee('data-upsell-copy="kinship"', false)
        ->assertDontSee('<relations-map', false);
});

it('exposes edit and create URLs for authorized users and omits them for view-only users', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();

    $anakin = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Anakin'])->entity;
    $padme = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Padme'])->entity;
    $luke = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Luke'])->entity;
    $sibling = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Owen'])->entity;

    $marriage = Relation::factory()->kinship(Kinship::Partner, KinshipSubtype::Married)->create([
        'campaign_id' => $campaign->id, 'owner_id' => $anakin->id, 'target_id' => $padme->id,
    ]);
    $parentLink = Relation::factory()->kinship(Kinship::Parent, KinshipSubtype::Biological)->create([
        'campaign_id' => $campaign->id, 'owner_id' => $luke->id, 'target_id' => $anakin->id,
    ]);
    Relation::factory()->kinship(Kinship::Parent, KinshipSubtype::Biological)->create([
        'campaign_id' => $campaign->id, 'owner_id' => $luke->id, 'target_id' => $padme->id,
    ]);
    $siblingLink = Relation::factory()->kinship(Kinship::Sibling, KinshipSubtype::Step)->create([
        'campaign_id' => $campaign->id, 'owner_id' => $luke->id, 'target_id' => $sibling->id,
    ]);

    $authResponse = $this->getJson(route('entities.relations_map', [$campaign, $luke, 'option' => 'kinship']))
        ->assertOk();

    $lukeNode = collect($authResponse->json('people'))->firstWhere('entity_id', $luke->id);
    expect($lukeNode['can_edit'])->toBeTrue()
        ->and($lukeNode['create_relation_url'])->toContain('from=kinship');

    $union = $authResponse->json('unions.0');
    expect($union['edit_url'])->toBe(route('entities.relations.edit', [$campaign, $anakin->id, $marriage->id, 'from' => 'kinship']))
        ->and($union['create_child_url'])->toContain('kinship=child')
        ->and($union['create_child_url'])->toContain('from=kinship')
        ->and($union['create_child_url'])->toContain('co_owner_id=');

    expect($authResponse->json('links.0.edit_url'))->toBe(route('entities.relations.edit', [$campaign, $luke->id, $parentLink->id, 'from' => 'kinship']))
        ->and($authResponse->json('siblings.0.edit_url'))->toBe(route('entities.relations.edit', [$campaign, $luke->id, $siblingLink->id, 'from' => 'kinship']));

    // View-only player gets no edit or create URLs
    $this->asPlayer();
    $playerResponse = $this->getJson(route('entities.relations_map', [$campaign, $luke, 'option' => 'kinship']))
        ->assertOk();

    foreach ($playerResponse->json('people') as $person) {
        expect($person['can_edit'])->toBeFalse()
            ->and($person['create_relation_url'])->toBeNull();
    }
    expect($playerResponse->json('unions.0.edit_url'))->toBeNull()
        ->and($playerResponse->json('unions.0.create_child_url'))->toBeNull()
        ->and($playerResponse->json('links.0.edit_url'))->toBeNull()
        ->and($playerResponse->json('siblings.0.edit_url'))->toBeNull();
});

it('pre-fills kinship and two-way checkbox from query parameters on create modal', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();
    $luke = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Luke'])->entity;
    $padme = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Padme'])->entity;

    $this->get(route('entities.relations.create', [$campaign, $luke, 'kinship' => 'parent', 'from' => 'kinship', 'co_owner_id' => $padme->id]), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertSee('value="parent" checked', false)
        ->assertSee('name="two_way" value="1" checked', false)
        ->assertSee('name="from" value="kinship"', false)
        ->assertSee('name="co_owner_id" value="' . $padme->id . '"', false)
        ->assertDontSee('data-maintenance="1"', false);

    // Explicit two_way=0 overrides default
    $this->get(route('entities.relations.create', [$campaign, $luke, 'kinship' => 'partner', 'two_way' => '0']))
        ->assertOk()
        ->assertSee('value="partner" checked', false)
        ->assertDontSee('name="two_way" value="1" checked', false);

    // Invalid kinship is safely ignored
    $this->get(route('entities.relations.create', [$campaign, $luke, 'kinship' => 'invalid']))
        ->assertOk()
        ->assertSee('value="" checked', false)
        ->assertDontSee('name="two_way" value="1" checked', false);
});

it('creates, updates, and deletes kinship relations via AJAX with co-owner support', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();

    $anakin = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Anakin'])->entity;
    $padme = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Padme'])->entity;
    $luke = Character::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Luke'])->entity;

    // Store child relation for both union partners via co_owner_id
    $this->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->postJson(route('entities.relations.store', [$campaign, $anakin]), [
            'from' => 'kinship',
            'owner_id' => $anakin->id,
            'co_owner_id' => $padme->id,
            'targets' => [$luke->id],
            'kinship' => 'child',
            'kinship_subtype' => 'biological',
            'relation' => '',
            'two_way' => '1',
        ])
        ->assertOk()
        ->assertJsonPath('created', true)
        ->assertJsonPath('count', 4);

    $anakinToLuke = Relation::where('owner_id', $anakin->id)->where('target_id', $luke->id)->firstOrFail();
    $padmeToLuke = Relation::where('owner_id', $padme->id)->where('target_id', $luke->id)->firstOrFail();
    expect($anakinToLuke->kinship)->toBe(Kinship::Child)
        ->and($padmeToLuke->kinship)->toBe(Kinship::Child);

    // Edit form renders direct mode for from=kinship
    $this->get(route('entities.relations.edit', [$campaign, $anakin, $anakinToLuke, 'from' => 'kinship']), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertSee('name="from" value="kinship"', false)
        ->assertDontSee('data-maintenance="1"', false);

    // Update via AJAX with from=kinship returns JSON
    $this->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->patchJson(route('entities.relations.update', [$campaign, $anakin, $anakinToLuke]), [
            'from' => 'kinship',
            'owner_id' => $anakin->id,
            'target_id' => $luke->id,
            'kinship' => 'child',
            'kinship_subtype' => 'adopted',
            'relation' => 'Heir',
        ])
        ->assertOk()
        ->assertJsonPath('updated', true)
        ->assertJsonPath('text', 'Heir');

    expect($anakinToLuke->fresh()->kinship_subtype)->toBe(KinshipSubtype::Adopted);

    // Delete via AJAX with from=kinship returns JSON
    $this->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->deleteJson(route('entities.relations.destroy', [$campaign, $anakin, $anakinToLuke]), [
            'from' => 'kinship',
            'remove_mirrored' => '1',
        ])
        ->assertOk()
        ->assertJsonPath('deleted', true)
        ->assertJsonPath('id', $anakinToLuke->id);

    expect(Relation::find($anakinToLuke->id))->toBeNull();
});
