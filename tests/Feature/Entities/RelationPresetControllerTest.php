<?php

use App\Enums\Visibility;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\Preset;
use App\Models\PresetType;
use App\Models\Relation;

it('creates a relation preset and returns it with update and destroy URLs', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();

    $response = $this->postJson(route('relations.presets.store', $campaign), [
        'name' => 'Rival',
        'relation' => 'Rival',
        'two_way' => true,
        'target_relation' => 'Arch-rival',
        'attitude' => -50,
        'colour' => '#f87171',
        'visibility_id' => Visibility::All->value,
        'is_pinned' => true,
    ])->assertCreated();

    $preset = Preset::where('name', 'Rival')->inType(PresetType::RELATION)->firstOrFail();

    expect($response->json('id'))->toBe($preset->id)
        ->and($response->json('name'))->toBe('Rival')
        ->and($response->json('update_url'))->toBe(route('relations.presets.update', [$campaign, $preset]))
        ->and($response->json('destroy_url'))->toBe(route('relations.presets.destroy', [$campaign, $preset]))
        ->and($response->json('config'))->toBe([
            'relation' => 'Rival',
            'two_way' => true,
            'target_relation' => 'Arch-rival',
            'attitude' => -50,
            'colour' => '#f87171',
            'visibility_id' => Visibility::All->value,
            'is_pinned' => true,
        ]);
});

it('creates a kinship relation preset and clears target_relation when two_way is false', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();

    $response = $this->postJson(route('relations.presets.store', $campaign), [
        'name' => 'Adopted parent',
        'kinship' => 'parent',
        'kinship_subtype' => 'adopted',
        'two_way' => false,
        'target_relation' => 'Should be ignored',
        'attitude' => 25,
    ])->assertCreated();

    expect($response->json('config'))->toBe([
        'kinship' => 'parent',
        'kinship_subtype' => 'adopted',
        'two_way' => false,
        'attitude' => 25,
        'is_pinned' => false,
    ]);
});

it('updates and deletes a relation preset', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();

    $preset = Preset::create([
        'name' => 'Rival',
        'type_id' => PresetType::RELATION,
        'campaign_id' => $campaign->id,
        'visibility_id' => Visibility::All,
        'config' => ['relation' => 'Rival', 'attitude' => -50],
    ]);

    $this->patchJson(route('relations.presets.update', [$campaign, $preset]), [
        'name' => 'Nemesis',
        'relation' => 'Nemesis',
        'attitude' => -100,
        'colour' => '#ef4444',
    ])->assertOk()
        ->assertJsonPath('name', 'Nemesis')
        ->assertJsonPath('config.relation', 'Nemesis')
        ->assertJsonPath('config.attitude', -100)
        ->assertJsonPath('config.colour', '#ef4444');

    expect($preset->fresh()->name)->toBe('Nemesis');

    $this->deleteJson(route('relations.presets.destroy', [$campaign, $preset]))
        ->assertNoContent();

    expect(Preset::find($preset->id))->toBeNull();
});

it('forbids non-admin players from creating, updating, or deleting relation presets', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();

    $preset = Preset::create([
        'name' => 'Ally',
        'type_id' => PresetType::RELATION,
        'campaign_id' => $campaign->id,
        'visibility_id' => Visibility::All,
        'config' => ['relation' => 'Ally'],
    ]);

    $this->asPlayer();

    $this->postJson(route('relations.presets.store', $campaign), [
        'name' => 'Mentor',
    ])->assertForbidden();

    $this->patchJson(route('relations.presets.update', [$campaign, $preset]), [
        'name' => 'Best Ally',
    ])->assertForbidden();

    $this->deleteJson(route('relations.presets.destroy', [$campaign, $preset]))
        ->assertForbidden();

    expect($preset->fresh()->name)->toBe('Ally');
});

it('404s when targeting a map marker preset through relation preset routes', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();

    $markerPreset = Preset::create([
        'name' => 'Town',
        'type_id' => PresetType::MARKER,
        'campaign_id' => $campaign->id,
        'visibility_id' => Visibility::All,
        'config' => ['shape_id' => 1],
    ]);

    $this->patchJson(route('relations.presets.update', [$campaign, $markerPreset]), [
        'name' => 'Hijacked',
    ])->assertNotFound();

    $this->deleteJson(route('relations.presets.destroy', [$campaign, $markerPreset]))
        ->assertNotFound();

    expect($markerPreset->fresh()->name)->toBe('Town');
});

it('validates required name and kinship subtype compatibility', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();

    $this->postJson(route('relations.presets.store', $campaign), [
        'relation' => 'Rival',
    ])->assertUnprocessable()->assertJsonValidationErrors('name');

    $this->postJson(route('relations.presets.store', $campaign), [
        'name' => 'Bad Kinship',
        'kinship' => 'parent',
        'kinship_subtype' => 'married',
    ])->assertUnprocessable()->assertJsonValidationErrors('kinship_subtype');
});

it('exposes only relation presets on both create and edit relation forms', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::firstOrFail();
    $origin = Character::factory()->create(['campaign_id' => $campaign->id])->entity;
    $target = Character::factory()->create(['campaign_id' => $campaign->id])->entity;
    $relation = Relation::factory()->create([
        'campaign_id' => $campaign->id,
        'owner_id' => $origin->id,
        'target_id' => $target->id,
    ]);

    Preset::create([
        'name' => 'Mentor Template',
        'type_id' => PresetType::RELATION,
        'campaign_id' => $campaign->id,
        'visibility_id' => Visibility::All,
        'config' => ['relation' => 'Mentor', 'colour' => '#93c5fd'],
    ]);

    Preset::create([
        'name' => 'Map Town Marker',
        'type_id' => PresetType::MARKER,
        'campaign_id' => $campaign->id,
        'visibility_id' => Visibility::All,
        'config' => ['shape_id' => 1],
    ]);

    $this->get(route('entities.relations.create', [$campaign, $origin]))
        ->assertOk()
        ->assertSee('data-relation-presets', false)
        ->assertSee('Mentor Template')
        ->assertDontSee('Map Town Marker');

    $this->get(route('entities.relations.edit', [$campaign, $origin, $relation]))
        ->assertOk()
        ->assertSee('data-relation-presets', false)
        ->assertSee('Mentor Template')
        ->assertDontSee('Map Town Marker');
});
