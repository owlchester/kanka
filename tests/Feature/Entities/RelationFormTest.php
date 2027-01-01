<?php

use App\Enums\Kinship;
use App\Enums\KinshipSubtype;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\Relation;

beforeEach(function () {
    $this->asUser()->withCampaign();
    $this->world = Campaign::firstOrFail();
    $this->origin = Character::factory()->create(['campaign_id' => 1, 'name' => 'Luke'])->entity;
    $this->other = Character::factory()->create(['campaign_id' => 1, 'name' => 'Vader'])->entity;
});

it('renders the same family controls in full pages and dialogs', function (bool $campaign, bool $ajax) {
    $url = $campaign
        ? route('relations.create', [$this->world, 'from' => $ajax ? 'web' : null])
        : route('entities.relations.create', [$this->world, $this->origin]);

    $response = $this->get($url, $ajax ? ['X-Requested-With' => 'XMLHttpRequest'] : []);
    $response->assertOk()
        ->assertSee('data-relation-form', false)
        ->assertSee('name="targets[]"', false)
        ->assertSee('name="kinship_subtype"', false)
        ->assertSee('name="two_way" value="0"', false)
        ->assertSee('name="target_relation"', false)
        ->assertSee('data-colour-picker', false)
        ->assertSee('data-storage-key="recent_colors:relations"', false)
        ->assertSee('data-append-to="' . ($ajax ? '#primary-dialog' : 'body') . '"', false)
        ->assertSee('name="colour"', false)
        ->assertSee('data-preview', false);
})->with([true, false])->with([true, false]);

it('excludes the current entity from recent and searched relation targets', function () {
    $search = route('search.entities-with-relations', [$this->world, 'exclude' => $this->origin->id]);
    $this->get(route('entities.relations.create', [$this->world, $this->origin]), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()->assertSeeHtml('data-url="' . $search . '"');

    $this->getJson($search)->assertOk()
        ->assertJsonMissing(['id' => $this->origin->id])
        ->assertJsonFragment(['id' => $this->other->id]);
    $this->getJson($search . '&q=Luke')->assertOk()->assertJsonMissing(['id' => $this->origin->id]);
});

it('shows the saved inverse label and keeps it independent when defaulting an edited label', function (bool $campaign) {
    $relation = Relation::factory()->kinship(Kinship::Parent, KinshipSubtype::Foster)->create([
        'campaign_id' => 1, 'owner_id' => $this->origin->id, 'target_id' => $this->other->id,
    ]);
    $mirror = $relation->createMirror('Heir');
    $route = $campaign ? 'relations' : 'entities.relations';
    $params = $campaign ? [$this->world, $relation] : [$this->world, $this->origin, $relation];
    $response = $this->get(route($route . '.edit', $params));
    $response->assertOk()
        ->assertSee('Heir')
        ->assertSee('value="foster" selected', false)
        ->assertSee('name="unmirror"', false)
        ->assertDontSee('name="two_way"', false);

    $this->patch(route($route . '.update', $params), [
        'owner_id' => $this->origin->id, 'target_id' => $this->other->id,
        'kinship' => 'sibling', 'kinship_subtype' => 'half', 'relation' => '',
    ])->assertSessionHasNoErrors()->assertRedirect();

    expect($relation->fresh()->relation)->toBe('Sibling')
        ->and($mirror->fresh()->relation)->toBe('Heir')
        ->and($mirror->fresh()->kinship_subtype)->toBe(KinshipSubtype::Half);
})->with([true, false]);

it('checks a dialog edit without applying changes until submitted', function () {
    $relation = Relation::factory()->kinship(Kinship::Parent)->create([
        'campaign_id' => 1, 'owner_id' => $this->origin->id, 'target_id' => $this->other->id,
    ]);
    $mirror = $relation->createMirror();
    $url = route('entities.relations.update', [$this->world, $this->origin, $relation]);
    $data = [
        'owner_id' => $this->origin->id, 'target_id' => $this->other->id,
        'kinship' => 'child', 'relation' => 'Heir', 'unmirror' => '1',
    ];
    $this->withHeader('X-Requested-With', 'XMLHttpRequest')
        ->patchJson($url, $data + ['kinship_subtype' => 'married'])
        ->assertUnprocessable()->assertJsonValidationErrors('kinship_subtype');
    $this->patchJson($url, $data)->assertExactJson(['success' => true]);
    expect($relation->fresh()->mirror_id)->toBe($mirror->id);

    $this->patchJson($url, $data + ['from' => 'web'])->assertOk()->assertJsonPath('updated', true);
    expect($relation->fresh()->mirror_id)->toBeNull()
        ->and($mirror->fresh()->mirror_id)->toBeNull()
        ->and($mirror->fresh()->relation)->toBe('Child');
});

it('accepts a one-sided family relation from the web dialog', function () {
    $this->postJson(route('relations.store', $this->world), [
        'from' => 'web', 'owner_id' => $this->origin->id, 'targets' => [$this->other->id],
        'kinship' => 'parent', 'relation' => '', 'two_way' => '0',
    ])->assertOk()->assertJsonPath('text', 'Parent')->assertJsonPath('shape', 'triangle');

    expect(Relation::sole()->mirror_id)->toBeNull();
});

it('shows kinship alongside custom labels in both tables', function () {
    Relation::factory()->kinship(Kinship::Parent, KinshipSubtype::Foster)->create([
        'campaign_id' => 1, 'owner_id' => $this->origin->id, 'target_id' => $this->other->id,
        'relation' => 'Father, Mentor', 'colour' => '#123456',
    ]);

    $this->get(route('relations.index', $this->world))
        ->assertOk()->assertSee('Father, Mentor')->assertSee('Parent · Foster');
    $this->get(route('entities.relations.index', [$this->world, $this->origin, 'mode' => 'table']))
        ->assertOk()->assertSee('Father, Mentor')->assertSee('Parent · Foster');
});

it('restores the selected entries and valid subtype choices on a validation redirect', function () {
    $url = route('relations.create', $this->world);
    $this->from($url)->post(route('relations.store', $this->world), [
        'owner_id' => $this->origin->id, 'targets' => [$this->other->id],
        'kinship' => 'parent', 'kinship_subtype' => 'married', 'two_way' => '0',
    ])->assertSessionHasErrors('kinship_subtype');

    $this->get($url)->assertOk()
        ->assertSee('Choose a valid subtype for Parent or leave it unspecified.')
        ->assertSee('selected="selected">Vader', false)
        ->assertSee('selected="selected">Luke', false)
        ->assertSee('value="parent" checked', false)
        ->assertSee('value="foster"', false)
        ->assertDontSee('value="married"', false)
        ->assertDontSee('name="two_way" value="1" checked', false);
});

it('creates both directions with a custom inverse for each selected entry', function () {
    $second = Character::factory()->create(['campaign_id' => 1])->entity;
    $this->post(route('entities.relations.store', [$this->world, $this->origin]), [
        'owner_id' => $this->origin->id, 'targets' => [$this->other->id, $second->id],
        'kinship' => 'parent', 'kinship_subtype' => 'adopted', 'relation' => 'Father, Mentor',
        'two_way' => '1', 'target_relation' => 'Son',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $relations = Relation::with('mirror')->where('owner_id', $this->origin->id)->get();
    expect($relations)->toHaveCount(2);
    foreach ($relations as $relation) {
        expect($relation->relation)->toBe('Father, Mentor')
            ->and($relation->mirror->relation)->toBe('Son')
            ->and($relation->mirror->kinship)->toBe(Kinship::Child)
            ->and($relation->mirror->kinship_subtype)->toBe(KinshipSubtype::Adopted);
    }
});
