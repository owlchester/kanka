<?php

use App\Enums\EntityTypeCode;
use App\Models\Campaign;
use App\Models\CampaignPermission;
use App\Models\Character;
use App\Models\Inventory;
use App\Models\Item;

beforeEach(function () {
    $this->asUser()->withCampaign();
    $this->campaign = Campaign::findOrFail(1);
    $this->owner = Character::factory()->create(['campaign_id' => $this->campaign->id]);
    $this->url = route('entities.inventory.api.generate', [$this->campaign, $this->owner->entity]);
});

it('rerolls around locked objects and saves only the retained objects with their rolled quantities', function () {
    Item::factory()->count(3)->create(['campaign_id' => $this->campaign->id]);

    $firstRoll = $this->postJson($this->url, [
        'item_amount' => 3,
        'amount_min' => 4,
        'amount_max' => 4,
        'preview' => true,
    ])->assertSuccessful()->assertJsonCount(3, 'data.preview')->json('data.preview');

    $locked = $firstRoll[0];
    $secondRoll = $this->postJson($this->url, [
        'item_amount' => 1,
        'amount_min' => 7,
        'amount_max' => 7,
        'exclude_item_ids' => [$locked['item_id']],
        'preview' => true,
    ])->assertSuccessful()->assertJsonCount(1, 'data.preview')->json('data.preview.0');

    expect($secondRoll['item_id'])->not->toBe($locked['item_id'])
        ->and($this->owner->entity->inventories()->count())->toBe(0);

    $this->postJson($this->url, [
        'position' => 'Stash',
        'preview_items' => [
            ['item_id' => $locked['item_id'], 'amount' => $locked['amount']],
            ['item_id' => $secondRoll['item_id'], 'amount' => $secondRoll['amount']],
        ],
    ])->assertSuccessful()
        ->assertJsonPath('data.replaced', false)
        ->assertJsonCount(2, 'data.items')
        ->assertJsonPath('data.items.0.item_id', $locked['item_id'])
        ->assertJsonPath('data.items.0.amount', 4)
        ->assertJsonPath('data.items.0.position', 'Stash')
        ->assertJsonPath('data.items.1.item_id', $secondRoll['item_id'])
        ->assertJsonPath('data.items.1.amount', 7);

    expect($this->owner->entity->inventories()->count())->toBe(2);
});

it('replaces the current inventory with the retained preview', function () {
    $previous = Inventory::create(['entity_id' => $this->owner->entity->id, 'name' => 'Old sack']);
    $item = Item::factory()->create(['campaign_id' => $this->campaign->id]);

    $this->postJson($this->url, [
        'replace' => true,
        'preview_items' => [['item_id' => $item->id, 'amount' => 2]],
    ])->assertSuccessful()
        ->assertJsonPath('data.replaced', true)
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.item_id', $item->id)
        ->assertJsonPath('data.items.0.amount', 2);

    $this->assertModelMissing($previous);
});

it('preserves the inventory when a replacement has no results', function (array $options) {
    $previous = Inventory::create(['entity_id' => $this->owner->entity->id, 'name' => 'Old sack']);

    $this->postJson($this->url, $options + ['replace' => true])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('preview_items');

    $this->assertModelExists($previous);
})->with([
    'all preview results removed' => [['preview_items' => []]],
    'legacy roll has no candidates' => [['item_amount' => 5]],
]);

it('rejects hidden and out-of-campaign objects without partially replacing the inventory', function () {
    $previous = Inventory::create(['entity_id' => $this->owner->entity->id, 'name' => 'Old sack']);
    $visible = Item::factory()->create(['campaign_id' => $this->campaign->id]);
    $hidden = Item::factory()->create(['campaign_id' => $this->campaign->id, 'is_private' => true]);
    $foreign = Item::factory()->create(['campaign_id' => Campaign::factory()->create()->id]);

    foreach ([
        [EntityTypeCode::Character->id(), CampaignPermission::ACTION_READ],
        [EntityTypeCode::Character->id(), CampaignPermission::ACTION_EDIT],
        [EntityTypeCode::Item->id(), CampaignPermission::ACTION_READ],
    ] as [$type, $action]) {
        CampaignPermission::create([
            'campaign_id' => $this->campaign->id,
            'campaign_role_id' => 3,
            'entity_type_id' => $type,
            'action' => $action,
            'access' => true,
        ]);
    }

    $this->asPlayer();

    $this->postJson($this->url, ['preview' => true, 'item_amount' => 5])
        ->assertSuccessful()
        ->assertJsonCount(1, 'data.preview')
        ->assertJsonPath('data.preview.0.item_id', $visible->id);

    foreach ([$hidden, $foreign] as $unavailable) {
        $this->postJson($this->url, [
            'replace' => true,
            'preview_items' => [
                ['item_id' => $visible->id, 'amount' => 1],
                ['item_id' => $unavailable->id, 'amount' => 1],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('preview_items');
    }

    $this->assertModelExists($previous);
    expect($this->owner->entity->inventories()->count())->toBe(1);
});
