<?php

use App\Enums\Visibility;
use App\Models\Map;
use App\Models\MapGroup;
use App\Models\MapMarker;

it('updates an existing map group from the explorer', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $parent = MapGroup::factory()->create(['map_id' => $map->id, 'name' => 'Regions']);
    $group = MapGroup::factory()->create(['map_id' => $map->id, 'name' => 'Cities', 'is_shown' => false]);

    $response = $this->patchJson(route('entities.map-groups.update', [1, $map->entity, $group]), [
        'name' => 'Major Cities',
        'colour' => '#ff0000',
        'parent_id' => $parent->id,
        'is_shown' => true,
        'visibility_id' => Visibility::Admin->value,
    ])->assertStatus(200);

    expect($response->json('name'))->toBe('Major Cities');
    expect($response->json('colour'))->toBe('#ff0000');
    expect($response->json('parent_id'))->toBe($parent->id);
    expect($response->json('is_shown'))->toBeTrue();
    expect($response->json('visibility_id'))->toBe(Visibility::Admin->value);
});

it('rejects setting a group as its own parent or descendant', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $parent = MapGroup::factory()->create(['map_id' => $map->id]);
    $child = MapGroup::factory()->create(['map_id' => $map->id, 'parent_id' => $parent->id]);

    $this->patchJson(route('entities.map-groups.update', [1, $map->entity, $parent]), [
        'name' => $parent->name,
        'parent_id' => $parent->id,
        'visibility_id' => Visibility::All->value,
    ])->assertStatus(422);

    $this->patchJson(route('entities.map-groups.update', [1, $map->entity, $parent]), [
        'name' => $parent->name,
        'parent_id' => $child->id,
        'visibility_id' => Visibility::All->value,
    ])->assertStatus(422);
});

it('deletes a map group, ungroups its pins, and promotes child groups', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $group = MapGroup::factory()->create(['map_id' => $map->id]);
    $child = MapGroup::factory()->create(['map_id' => $map->id, 'parent_id' => $group->id]);
    $marker = MapMarker::factory()->create(['map_id' => $map->id, 'group_id' => $group->id]);

    $this->deleteJson(route('entities.map-groups.destroy', [1, $map->entity, $group]))
        ->assertStatus(204);

    expect(MapGroup::find($group->id))->toBeNull();
    expect($child->fresh()->parent_id)->toBeNull();
    expect($marker->fresh()->group_id)->toBeNull();
});

it('403s group update and delete for players without update permission', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $group = MapGroup::factory()->create(['map_id' => $map->id]);

    $this->asPlayer();

    $this->patchJson(route('entities.map-groups.update', [1, $map->entity, $group]), [
        'name' => 'Hacked',
        'visibility_id' => Visibility::All->value,
    ])->assertStatus(403);

    $this->deleteJson(route('entities.map-groups.destroy', [1, $map->entity, $group]))
        ->assertStatus(403);
});
