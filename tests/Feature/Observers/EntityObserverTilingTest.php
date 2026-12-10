<?php

use App\Enums\EntityTypeCode;
use App\Jobs\TileImageJob;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\EntityType;
use App\Models\Image;
use App\Models\Map;
use App\Services\Entity\StandardEntityCreationService;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->asUser()->withCampaign();
    config(['maps.tiling_threshold_kb' => 100]);
    Queue::fake();
});

it('triggers tiling when a brand-new map\'s entity is created with an oversized gallery image already set', function () {
    $image = Image::factory()->create(['campaign_id' => 1, 'size' => 200]);

    $map = app(StandardEntityCreationService::class)
        ->campaign(Campaign::findOrFail(1))
        ->entityType(EntityType::findOrFail(EntityTypeCode::Map->id()))
        ->create(['name' => 'Oversized map', 'image_uuid' => $image->id]);
    $entity = $map->entity;

    expect($entity->wasRecentlyCreated)->toBeTrue();

    Queue::assertPushed(TileImageJob::class, fn ($job) => $job->image->id === $image->id);
    expect($image->fresh()->tiling_status)->toBe(Image::TILING_RUNNING);
});

it('triggers tiling when an existing map\'s entity is assigned a new oversized gallery image', function () {
    $map = Map::factory()->create(['campaign_id' => 1]);
    $image = Image::factory()->create(['campaign_id' => 1, 'size' => 200]);

    $map->entity->image_uuid = $image->id;
    $map->entity->save();

    Queue::assertPushed(TileImageJob::class, fn ($job) => $job->image->id === $image->id);
    expect($image->fresh()->tiling_status)->toBe(Image::TILING_RUNNING);
});

it('does not trigger tiling for a non-map entity\'s image change', function () {
    $character = Character::factory()->create(['campaign_id' => 1]);
    $image = Image::factory()->create(['campaign_id' => 1, 'size' => 200]);

    $character->entity->image_uuid = $image->id;
    $character->entity->save();

    Queue::assertNotPushed(TileImageJob::class);
});

it('does not trigger tiling when a map\'s other fields are updated without an image change', function () {
    $map = Map::factory()->create(['campaign_id' => 1]);

    $map->entity->name = 'Renamed';
    $map->entity->save();

    Queue::assertNotPushed(TileImageJob::class);
});
