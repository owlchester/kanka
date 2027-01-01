<?php

use App\Enums\Visibility;
use App\Events\Maps\ContentsChanged;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\Image;
use App\Models\Map;
use App\Models\MapLayer;
use Illuminate\Support\Facades\Event;

it('creates an overlay map layer with offsets and zoom range', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $image = Image::factory()->create(['campaign_id' => 1]);

    $response = $this->postJson(route('entities.map-layers.store', [1, $map->entity]), [
        'name' => 'Tavern Interior',
        'type_id' => 1,
        'image_uuid' => $image->id,
        'visibility_id' => Visibility::All->value,
        'offset_x' => 125.5,
        'offset_y' => 64.25,
        'min_zoom' => 2,
        'max_zoom' => 5,
    ])->assertStatus(201);

    expect($response->json('name'))->toBe('Tavern Interior');
    expect($response->json('type_id'))->toBe(1);
    expect($response->json('offset_x'))->toBe(125.5);
    expect($response->json('offset_y'))->toBe(64.25);
    expect($response->json('min_zoom'))->toBe(2);
    expect($response->json('max_zoom'))->toBe(5);
    expect($response->json('update_url'))->not->toBeNull();
    expect($response->json('destroy_url'))->not->toBeNull();
});

it('clears overlay-only fields when creating a standard layer', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $image = Image::factory()->create(['campaign_id' => 1]);

    $response = $this->postJson(route('entities.map-layers.store', [1, $map->entity]), [
        'name' => 'Night Map',
        'type_id' => 0,
        'image_uuid' => $image->id,
        'visibility_id' => Visibility::All->value,
        'offset_x' => 100,
        'offset_y' => 50,
        'min_zoom' => 2,
        'max_zoom' => 4,
    ])->assertStatus(201);

    expect($response->json('offset_x'))->toEqual(0);
    expect($response->json('offset_y'))->toEqual(0);
    expect($response->json('min_zoom'))->toBeNull();
    expect($response->json('max_zoom'))->toBeNull();

    $layer = MapLayer::find($response->json('id'));
    expect($layer->offset_x)->toBeNull();
    expect($layer->min_zoom)->toBeNull();
});

it('enforces the free campaign layer limit with 403', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $image = Image::factory()->create(['campaign_id' => 1]);
    MapLayer::factory()->create(['map_id' => $map->id, 'image_uuid' => $image->id]);

    $this->postJson(route('entities.map-layers.store', [1, $map->entity]), [
        'name' => 'Second Layer',
        'type_id' => 2,
        'image_uuid' => $image->id,
        'visibility_id' => Visibility::All->value,
    ])->assertStatus(403);
});

it('rejects max_zoom lower than min_zoom', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $image = Image::factory()->create(['campaign_id' => 1]);

    $this->postJson(route('entities.map-layers.store', [1, $map->entity]), [
        'name' => 'Bad Zoom',
        'type_id' => 2,
        'image_uuid' => $image->id,
        'visibility_id' => Visibility::All->value,
        'min_zoom' => 4,
        'max_zoom' => 2,
    ])->assertStatus(422);
});

it('rejects an image belonging to another campaign', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $otherCampaign = Campaign::factory()->create();
    $foreignImage = Image::factory()->create(['campaign_id' => $otherCampaign->id]);

    $this->postJson(route('entities.map-layers.store', [1, $map->entity]), [
        'name' => 'Foreign Image',
        'type_id' => 2,
        'image_uuid' => $foreignImage->id,
        'visibility_id' => Visibility::All->value,
    ])->assertStatus(422);
});

it('updates a layer partially (position only) and fully', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $image = Image::factory()->create(['campaign_id' => 1]);
    $layer = MapLayer::factory()->create([
        'map_id' => $map->id,
        'name' => 'Dungeon',
        'type_id' => 2,
        'image_uuid' => $image->id,
    ]);

    $this->patchJson(route('entities.map-layers.update', [1, $map->entity, $layer]), [
        'offset_x' => 42.5,
        'offset_y' => 18.75,
    ])->assertStatus(200)
        ->assertJsonPath('name', 'Dungeon')
        ->assertJsonPath('offset_x', 42.5)
        ->assertJsonPath('offset_y', 18.75);

    $this->patchJson(route('entities.map-layers.update', [1, $map->entity, $layer]), [
        'name' => 'Dungeon Level 2',
        'type_id' => 1,
        'min_zoom' => 1.5,
        'max_zoom' => 4,
        'visibility_id' => Visibility::Admin->value,
    ])->assertStatus(200)
        ->assertJsonPath('name', 'Dungeon Level 2')
        ->assertJsonPath('type_id', 1)
        ->assertJsonPath('min_zoom', 1.5)
        ->assertJsonPath('max_zoom', 4)
        ->assertJsonPath('visibility_id', Visibility::Admin->value);
});

it('deletes a map layer', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $image = Image::factory()->create(['campaign_id' => 1]);
    $layer = MapLayer::factory()->create(['map_id' => $map->id, 'image_uuid' => $image->id]);

    $this->deleteJson(route('entities.map-layers.destroy', [1, $map->entity, $layer]))
        ->assertStatus(204);

    expect(MapLayer::find($layer->id))->toBeNull();
});

it('reorders map layers and broadcasts ContentsChanged once per channel', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $image = Image::factory()->create(['campaign_id' => 1]);
    $first = MapLayer::factory()->create(['map_id' => $map->id, 'image_uuid' => $image->id, 'position' => 1]);
    $second = MapLayer::factory()->create(['map_id' => $map->id, 'image_uuid' => $image->id, 'position' => 2]);

    Event::fake([ContentsChanged::class]);

    $response = $this->patchJson(route('entities.map-layers.reorder', [1, $map->entity]), [
        'layers' => [$second->id, $first->id],
    ])->assertStatus(200);

    expect(collect($response->json())->pluck('id')->all())->toBe([$second->id, $first->id]);
    expect($second->fresh()->position)->toBe(1);
    expect($first->fresh()->position)->toBe(2);
    Event::assertDispatchedTimes(ContentsChanged::class, 2);
});

it('403s layer mutations for a player without update permission and 404s for non-map entity', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $image = Image::factory()->create(['campaign_id' => 1]);
    $entity = Character::factory()->create(['campaign_id' => 1])->entity;

    $this->postJson(route('entities.map-layers.store', [1, $entity]), [
        'name' => 'Nope',
        'type_id' => 2,
        'image_uuid' => $image->id,
        'visibility_id' => Visibility::All->value,
    ])->assertStatus(404);

    $this->asPlayer();

    $this->postJson(route('entities.map-layers.store', [1, $map->entity]), [
        'name' => 'Unauthorized',
        'type_id' => 2,
        'image_uuid' => $image->id,
        'visibility_id' => Visibility::All->value,
    ])->assertStatus(403);
});
