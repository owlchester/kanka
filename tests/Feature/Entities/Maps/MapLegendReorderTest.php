<?php

use App\Enums\Visibility;
use App\Events\Maps\ContentsChanged;
use App\Events\Maps\PinsReordered;
use App\Models\Map;
use App\Models\MapGroup;
use App\Models\MapMarker;
use Illuminate\Support\Facades\Event;

it('reorders groups and moves/reorders pins atomically', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $g1 = MapGroup::factory()->create(['map_id' => $map->id, 'position' => 1]);
    $g2 = MapGroup::factory()->create(['map_id' => $map->id, 'position' => 2]);
    $p1 = MapMarker::factory()->create(['map_id' => $map->id, 'group_id' => $g1->id]);
    $p2 = MapMarker::factory()->create(['map_id' => $map->id, 'group_id' => null]);

    Event::fake([ContentsChanged::class, PinsReordered::class]);

    $response = $this->patchJson(route('entities.map-legend.reorder', [1, $map->entity]), [
        'groups' => [
            ['id' => $g2->id, 'parent_id' => null, 'position' => 1],
            ['id' => $g1->id, 'parent_id' => $g2->id, 'position' => 2],
        ],
        'pins' => [
            ['id' => $p2->id, 'group_id' => $g1->id, 'position' => 1],
            ['id' => $p1->id, 'group_id' => null, 'position' => 1],
        ],
    ])->assertStatus(200);

    expect($g2->fresh()->position)->toBe(1);
    expect($g2->fresh()->parent_id)->toBeNull();
    expect($g1->fresh()->position)->toBe(2);
    expect($g1->fresh()->parent_id)->toBe($g2->id);

    expect($p2->fresh()->group_id)->toBe($g1->id);
    expect($p2->fresh()->position)->toBe(1);
    expect($p1->fresh()->group_id)->toBeNull();
    expect($p1->fresh()->position)->toBe(1);

    expect(collect($response->json('groups'))->pluck('id')->all())->toBe([$g2->id, $g1->id]);
    Event::assertDispatchedTimes(ContentsChanged::class, 2);
    Event::assertDispatchedTimes(PinsReordered::class, 2);
});

it('rejects cyclic group hierarchy when reordering', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $g1 = MapGroup::factory()->create(['map_id' => $map->id]);
    $g2 = MapGroup::factory()->create(['map_id' => $map->id]);

    $this->patchJson(route('entities.map-legend.reorder', [1, $map->entity]), [
        'groups' => [
            ['id' => $g1->id, 'parent_id' => $g2->id, 'position' => 1],
            ['id' => $g2->id, 'parent_id' => $g1->id, 'position' => 2],
        ],
    ])->assertStatus(422);
});

it('rejects markers or groups from another map', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $otherMap = Map::factory()->create(['campaign_id' => 1]);
    $foreignGroup = MapGroup::factory()->create(['map_id' => $otherMap->id]);
    $marker = MapMarker::factory()->create(['map_id' => $map->id]);

    $this->patchJson(route('entities.map-legend.reorder', [1, $map->entity]), [
        'pins' => [
            ['id' => $marker->id, 'group_id' => $foreignGroup->id, 'position' => 1],
        ],
    ])->assertStatus(422);
});

it('excludes restricted markers from the public PinsReordered broadcast', function () {
    $this->asUser()->withCampaign();
    $map = Map::factory()->create(['campaign_id' => 1]);
    $publicPin = MapMarker::factory()->create(['map_id' => $map->id, 'visibility_id' => Visibility::All, 'position' => 1]);
    $adminPin = MapMarker::factory()->create(['map_id' => $map->id, 'visibility_id' => Visibility::Admin, 'position' => 2]);

    $publicPayload = new PinsReordered($map, false)->broadcastWith();
    $adminPayload = new PinsReordered($map, true)->broadcastWith();

    expect(collect($publicPayload['pins'])->pluck('id')->all())->toBe([$publicPin->id]);
    expect($publicPayload['hidden_ids'])->toContain($adminPin->id);
    expect(collect($adminPayload['pins'])->pluck('id')->all())->toContain($publicPin->id, $adminPin->id);
});
