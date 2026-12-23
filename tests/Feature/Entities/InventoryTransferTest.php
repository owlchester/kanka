<?php

use App\Models\Campaign;
use App\Models\Character;
use App\Models\Image;
use App\Models\Inventory;
use App\Models\Item;

beforeEach(function () {
    $this->asUser()->withCampaign();
    $this->campaign = Campaign::findOrFail(1);
    $this->source = Character::factory()->create(['campaign_id' => $this->campaign->id])->entity;
    $this->target = Character::factory()->create(['campaign_id' => $this->campaign->id])->entity;
    $this->previewUrl = route('entities.inventory.api.transfer.preview', [$this->campaign, $this->source]);
    $this->transferUrl = route('entities.inventory.api.transfer', [$this->campaign, $this->source]);
});

it('previews final quantities of a bulk merge and suggests existing recipient sections', function () {
    $this->source->forceFill(['image_path' => 'avatars/source.png'])->saveQuietly();
    $this->target->forceFill(['image_path' => 'avatars/target.png'])->saveQuietly();
    $first = Inventory::create(['entity_id' => $this->source->id, 'name' => 'Arrow', 'amount' => 8]);
    $second = Inventory::create(['entity_id' => $this->source->id, 'name' => 'Arrow', 'amount' => 2]);
    $target = Inventory::create(['entity_id' => $this->target->id, 'name' => 'Arrow', 'amount' => 10, 'position' => 'Quiver']);
    Inventory::create(['entity_id' => $this->target->id, 'name' => 'Flint', 'position' => 'Pack']);

    $payload = [
        'target_entity_id' => $this->target->id,
        'target_position' => 'Quiver',
        'items' => [
            ['id' => $first->id, 'amount' => 4],
            ['id' => $second->id, 'amount' => 2],
        ],
    ];

    $preview = $this->postJson($this->previewUrl, $payload)
        ->assertSuccessful()
        ->assertJsonPath('data.source.id', $this->source->id)
        ->assertJsonPath('data.target.id', $this->target->id)
        ->assertJsonPath('data.positions', ['Pack', 'Quiver'])
        ->assertJsonPath('data.items.0.source_amount', 8)
        ->assertJsonPath('data.items.0.source_remaining', 4)
        ->assertJsonPath('data.items.0.target_before', 10)
        ->assertJsonPath('data.items.0.target_after', 16)
        ->assertJsonPath('data.items.0.merged', true)
        ->assertJsonPath('data.items.1.source_removed', true)
        ->assertJsonPath('data.items.1.target_after', 16);

    expect($preview->json('data.source.image'))->not->toBeEmpty()
        ->and($preview->json('data.target.image'))->not->toBeEmpty()
        ->and($first->fresh()->amount)->toBe(8)
        ->and($target->fresh()->amount)->toBe(10);

    $this->postJson($this->transferUrl, $payload + ['preview_version' => $preview->json('data.version')])
        ->assertSuccessful()
        ->assertJsonPath('data.updated.0.amount', 4)
        ->assertJsonPath('data.removed_ids', [$second->id])
        ->assertJsonPath('data.target.url', route('entities.inventory', [$this->campaign, $this->target]));

    expect($target->fresh()->amount)->toBe(16);
});

it('moves a zero-quantity entry without adding a unit', function () {
    $empty = Inventory::create([
        'entity_id' => $this->source->id,
        'name' => 'Bottle',
        'amount' => 0,
        'description' => 'Empty',
        'is_equipped' => true,
    ]);

    $payload = [
        'target_entity_id' => $this->target->id,
        'items' => [['id' => $empty->id, 'amount' => 0]],
    ];

    $preview = $this->postJson($this->previewUrl, $payload)
        ->assertSuccessful()
        ->assertJsonPath('data.items.0.source_removed', true)
        ->assertJsonPath('data.items.0.target_after', 0);

    $this->postJson($this->transferUrl, $payload + ['preview_version' => $preview->json('data.version')])
        ->assertSuccessful()
        ->assertJsonPath('data.removed_ids', [$empty->id]);

    expect($empty->fresh()->entity_id)->toBe($this->target->id)
        ->and($empty->fresh()->amount)->toBe(0)
        ->and($empty->fresh()->description)->toBe('Empty')
        ->and($empty->fresh()->is_equipped)->toBeFalse();
});

it('keeps linked inventory stacks with differing notes, images or copied text separate', function (string $attribute, mixed $difference) {
    $linkedItem = Item::factory()->create(['campaign_id' => $this->campaign->id]);
    $image = Image::factory()->create(['campaign_id' => $this->campaign->id]);
    $attributes = [
        'item_id' => $linkedItem->id,
        'description' => 'Keep dry',
        'image_uuid' => $image->id,
        'copy_item_entry' => true,
        'amount' => 3,
    ];

    $entry = Inventory::create(['entity_id' => $this->source->id] + $attributes);
    $existing = Inventory::create(['entity_id' => $this->target->id, $attribute => $difference] + $attributes);
    $payload = [
        'target_entity_id' => $this->target->id,
        'items' => [['id' => $entry->id, 'amount' => 2]],
    ];

    $preview = $this->postJson($this->previewUrl, $payload)
        ->assertSuccessful()
        ->assertJsonPath('data.items.0.merged', false)
        ->assertJsonPath('data.items.0.target_before', 0);

    $this->postJson($this->transferUrl, $payload + ['preview_version' => $preview->json('data.version')])
        ->assertSuccessful()
        ->assertJsonPath('data.updated.0.amount', 1);

    $new = $this->target->inventories()->whereKeyNot($existing->id)->firstOrFail();
    expect($existing->fresh()->amount)->toBe(3)
        ->and($new->amount)->toBe(2)
        ->and($new->description)->toBe('Keep dry')
        ->and($new->image_uuid)->toBe($image->id)
        ->and($new->copy_item_entry)->toBeTrue();
})->with([
    'notes' => ['description', 'Waterproof'],
    'image' => ['image_uuid', null],
    'copied text' => ['copy_item_entry', false],
]);

it('rejects stale previews and invalid source quantities without transferring other entries', function () {
    $first = Inventory::create(['entity_id' => $this->source->id, 'name' => 'Arrow', 'amount' => 5]);
    $second = Inventory::create(['entity_id' => $this->source->id, 'name' => 'Flint', 'amount' => 2]);
    $target = Inventory::create(['entity_id' => $this->target->id, 'name' => 'Arrow', 'amount' => 3]);
    $payload = [
        'target_entity_id' => $this->target->id,
        'items' => [
            ['id' => $first->id, 'amount' => 3],
            ['id' => $second->id, 'amount' => 2],
        ],
    ];

    $preview = $this->postJson($this->previewUrl, $payload)->assertSuccessful();
    $target->update(['amount' => 4]);
    $this->postJson($this->transferUrl, $payload + ['preview_version' => $preview->json('data.version')])
        ->assertConflict();

    $second->update(['amount' => 1]);
    $this->postJson($this->transferUrl, $payload)->assertConflict();

    expect($first->fresh()->amount)->toBe(5)
        ->and($target->fresh()->amount)->toBe(4)
        ->and($this->target->inventories()->count())->toBe(1);
});
