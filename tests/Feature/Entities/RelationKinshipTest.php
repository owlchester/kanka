<?php

use App\Enums\Kinship;
use App\Enums\KinshipSubtype;
use App\Mcp\Servers\KankaServer;
use App\Mcp\Tools\CreateRelationTool;
use App\Mcp\Tools\GetEntityRelationsTool;
use App\Models\Character;
use App\Models\Relation;

it('maps kinship inverses and subtype validity', function () {
    expect(Kinship::Parent->inverse())->toBe(Kinship::Child)
        ->and(Kinship::Child->inverse())->toBe(Kinship::Parent)
        ->and(Kinship::Partner->inverse())->toBe(Kinship::Partner)
        ->and(Kinship::Sibling->inverse())->toBe(Kinship::Sibling)
        ->and(Kinship::Parent->isSymmetric())->toBeFalse()
        ->and(Kinship::Partner->isSymmetric())->toBeTrue()
        ->and(KinshipSubtype::Adopted->isValidFor(Kinship::Parent))->toBeTrue()
        ->and(KinshipSubtype::Adopted->isValidFor(Kinship::Sibling))->toBeTrue()
        ->and(KinshipSubtype::Married->isValidFor(Kinship::Partner))->toBeTrue()
        ->and(KinshipSubtype::Married->isValidFor(Kinship::Parent))->toBeFalse()
        ->and(KinshipSubtype::Half->isValidFor(Kinship::Sibling))->toBeTrue()
        ->and(KinshipSubtype::Half->isValidFor(Kinship::Partner))->toBeFalse();
});

it('creates a kinship relation with custom label and auto-mirrors the inverse', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $characters = Character::orderBy('id')->get();
    $childEntity = $characters[0]->entity;
    $parentEntity = $characters[1]->entity;

    $response = $this->postJson("/api/1.0/campaigns/1/entities/{$childEntity->id}/relations", [
        'owner_id' => $childEntity->id,
        'target_id' => $parentEntity->id,
        'relation' => 'Father, Mentor',
        'kinship' => 'parent',
        'kinship_subtype' => 'adopted',
        'attitude' => 50,
        'visibility_id' => 1,
    ]);

    $response->assertStatus(200)
        ->assertJsonFragment([
            'owner_id' => $childEntity->id,
            'target_id' => $parentEntity->id,
            'relation' => 'Father, Mentor',
            'kinship' => 'parent',
            'kinship_subtype' => 'adopted',
        ]);

    $relation = Relation::where('owner_id', $childEntity->id)
        ->where('target_id', $parentEntity->id)
        ->firstOrFail();

    expect($relation->kinship)->toBe(Kinship::Parent)
        ->and($relation->kinship_subtype)->toBe(KinshipSubtype::Adopted)
        ->and($relation->mirror_id)->not->toBeNull();

    $mirror = $relation->mirror()->firstOrFail();
    expect($mirror->owner_id)->toBe($parentEntity->id)
        ->and($mirror->target_id)->toBe($childEntity->id)
        ->and($mirror->relation)->toBe('Child')
        ->and($mirror->kinship)->toBe(Kinship::Child)
        ->and($mirror->kinship_subtype)->toBe(KinshipSubtype::Adopted)
        ->and($mirror->mirror_id)->toBe($relation->id);
});

it('defaults the relation label when omitted on a kinship relation', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $characters = Character::orderBy('id')->get();
    $childEntity = $characters[0]->entity;
    $parentEntity = $characters[1]->entity;

    $this->postJson("/api/1.0/campaigns/1/entities/{$childEntity->id}/relations", [
        'owner_id' => $childEntity->id,
        'target_id' => $parentEntity->id,
        'kinship' => 'parent',
    ])->assertStatus(200)
        ->assertJsonFragment([
            'relation' => 'Parent',
            'kinship' => 'parent',
            'kinship_subtype' => null,
        ]);

    $relation = Relation::where('owner_id', $childEntity->id)->firstOrFail();
    expect($relation->mirror->relation)->toBe('Child')
        ->and($relation->mirror->kinship)->toBe(Kinship::Child);
});

it('copies label to mirror for symmetric kinships', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $characters = Character::orderBy('id')->get();
    $first = $characters[0]->entity;
    $second = $characters[1]->entity;

    $this->postJson("/api/1.0/campaigns/1/entities/{$first->id}/relations", [
        'owner_id' => $first->id,
        'target_id' => $second->id,
        'relation' => 'Wife',
        'kinship' => 'partner',
        'kinship_subtype' => 'married',
    ])->assertStatus(200);

    $relation = Relation::where('owner_id', $first->id)->firstOrFail();
    expect($relation->mirror->relation)->toBe('Wife')
        ->and($relation->mirror->kinship)->toBe(Kinship::Partner)
        ->and($relation->mirror->kinship_subtype)->toBe(KinshipSubtype::Married);
});

it('skips mirroring when two_way is explicitly false', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $characters = Character::orderBy('id')->get();
    $first = $characters[0]->entity;
    $second = $characters[1]->entity;

    $this->postJson("/api/1.0/campaigns/1/entities/{$first->id}/relations", [
        'owner_id' => $first->id,
        'target_id' => $second->id,
        'kinship' => 'sibling',
        'two_way' => false,
    ])->assertStatus(200);

    $relation = Relation::where('owner_id', $first->id)->firstOrFail();
    expect($relation->mirror_id)->toBeNull()
        ->and(Relation::count())->toBe(1);
});

it('validates kinship and kinship_subtype combinations', function (array $payload) {
    $this->asUser()->withCampaign()->withCharacters();

    $characters = Character::orderBy('id')->get();
    $first = $characters[0]->entity;
    $second = $characters[1]->entity;

    $this->postJson("/api/1.0/campaigns/1/entities/{$first->id}/relations", array_merge([
        'owner_id' => $first->id,
        'target_id' => $second->id,
        'relation' => 'Custom',
    ], $payload))->assertStatus(422);
})->with([
    'invalid kinship' => [['kinship' => 'cousin']],
    'invalid subtype' => [['kinship' => 'parent', 'kinship_subtype' => 'unknown']],
    'subtype without kinship' => [['kinship_subtype' => 'biological']],
    'incompatible subtype for parent' => [['kinship' => 'parent', 'kinship_subtype' => 'married']],
    'incompatible subtype for partner' => [['kinship' => 'partner', 'kinship_subtype' => 'biological']],
    'incompatible subtype for sibling' => [['kinship' => 'sibling', 'kinship_subtype' => 'divorced']],
]);

it('syncs kinship updates to mirror while preserving mirror attitude and label', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $characters = Character::orderBy('id')->get();
    $childEntity = $characters[0]->entity;
    $parentEntity = $characters[1]->entity;

    $this->postJson("/api/1.0/campaigns/1/entities/{$childEntity->id}/relations", [
        'owner_id' => $childEntity->id,
        'target_id' => $parentEntity->id,
        'relation' => 'Father, Mentor',
        'kinship' => 'parent',
        'kinship_subtype' => 'biological',
    ])->assertStatus(200);

    $relation = Relation::where('owner_id', $childEntity->id)->firstOrFail();
    $mirror = $relation->mirror()->firstOrFail();
    $mirror->update(['attitude' => -75, 'relation' => 'Heir']);

    $this->putJson("/api/1.0/campaigns/1/entities/{$childEntity->id}/relations/{$relation->id}", [
        'kinship' => 'child',
        'kinship_subtype' => 'adopted',
    ])->assertStatus(200)
        ->assertJsonFragment([
            'kinship' => 'child',
            'kinship_subtype' => 'adopted',
        ]);

    $mirror->refresh();
    expect($mirror->kinship)->toBe(Kinship::Parent)
        ->and($mirror->kinship_subtype)->toBe(KinshipSubtype::Adopted)
        ->and($mirror->attitude)->toBe(-75)
        ->and($mirror->relation)->toBe('Heir');
});

it('clears kinship_subtype and mirror kinship when kinship is set to null', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $characters = Character::orderBy('id')->get();
    $first = $characters[0]->entity;
    $second = $characters[1]->entity;

    $this->postJson("/api/1.0/campaigns/1/entities/{$first->id}/relations", [
        'owner_id' => $first->id,
        'target_id' => $second->id,
        'relation' => 'Sister',
        'kinship' => 'sibling',
        'kinship_subtype' => 'full',
    ])->assertStatus(200);

    $relation = Relation::where('owner_id', $first->id)->firstOrFail();
    $mirror = $relation->mirror()->firstOrFail();

    $this->putJson("/api/1.0/campaigns/1/entities/{$first->id}/relations/{$relation->id}", [
        'kinship' => null,
    ])->assertStatus(200)
        ->assertJsonFragment([
            'kinship' => null,
            'kinship_subtype' => null,
        ]);

    $relation->refresh();
    $mirror->refresh();
    expect($relation->kinship)->toBeNull()
        ->and($relation->kinship_subtype)->toBeNull()
        ->and($mirror->kinship)->toBeNull()
        ->and($mirror->kinship_subtype)->toBeNull();
});

it('detaches mirror on unmirror without syncing future kinship edits', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $characters = Character::orderBy('id')->get();
    $first = $characters[0]->entity;
    $second = $characters[1]->entity;

    $this->postJson("/api/1.0/campaigns/1/entities/{$first->id}/relations", [
        'owner_id' => $first->id,
        'target_id' => $second->id,
        'kinship' => 'partner',
        'kinship_subtype' => 'married',
    ])->assertStatus(200);

    $relation = Relation::where('owner_id', $first->id)->firstOrFail();
    $mirror = $relation->mirror()->firstOrFail();

    $this->putJson("/api/1.0/campaigns/1/entities/{$first->id}/relations/{$relation->id}", [
        'unmirror' => true,
        'kinship_subtype' => 'divorced',
    ])->assertStatus(200);

    $relation->refresh();
    $mirror->refresh();
    expect($relation->mirror_id)->toBeNull()
        ->and($mirror->mirror_id)->toBeNull()
        ->and($relation->kinship_subtype)->toBe(KinshipSubtype::Divorced)
        ->and($mirror->kinship_subtype)->toBe(KinshipSubtype::Married);
});

it('filters kinship relations via model scope', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $characters = Character::orderBy('id')->get();
    $first = $characters[0]->entity;
    $second = $characters[1]->entity;

    Relation::factory()->create([
        'campaign_id' => 1,
        'owner_id' => $first->id,
        'target_id' => $second->id,
        'relation' => 'Rival',
    ]);
    Relation::factory()->kinship(Kinship::Parent, KinshipSubtype::Biological)->create([
        'campaign_id' => 1,
        'owner_id' => $first->id,
        'target_id' => $second->id,
    ]);
    Relation::factory()->kinship(Kinship::Partner, KinshipSubtype::Married)->create([
        'campaign_id' => 1,
        'owner_id' => $first->id,
        'target_id' => $second->id,
    ]);

    expect(Relation::kinship()->count())->toBe(2)
        ->and(Relation::kinship(Kinship::Parent)->count())->toBe(1)
        ->and(Relation::kinship(Kinship::Partner)->count())->toBe(1)
        ->and(Relation::kinship(Kinship::Sibling)->count())->toBe(0);
});

it('supports kinship in MCP CreateRelationTool and GetEntityRelationsTool', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $characters = Character::orderBy('id')->get();
    $first = $characters[0]->entity;
    $second = $characters[1]->entity;

    KankaServer::actingAs(auth()->user(), 'api')
        ->tool(CreateRelationTool::class, [
            'campaign_id' => 1,
            'owner_entity_id' => $first->id,
            'target_entity_id' => $second->id,
            'kinship' => 'parent',
            'kinship_subtype' => 'foster',
        ])
        ->assertHasNoErrors()
        ->assertStructuredContent(fn ($json) => $json
            ->where('relation', 'Parent')
            ->where('kinship', 'parent')
            ->where('kinship_subtype', 'foster')
            ->etc());

    KankaServer::actingAs(auth()->user(), 'api')
        ->tool(GetEntityRelationsTool::class, [
            'campaign_id' => 1,
            'entity_id' => $second->id,
        ])
        ->assertHasNoErrors()
        ->assertStructuredContent(fn ($json) => $json
            ->where('results.0.label', 'Child')
            ->where('results.0.kinship', 'child')
            ->where('results.0.kinship_subtype', 'foster')
            ->etc());
});
