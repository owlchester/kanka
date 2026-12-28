<?php

use App\Enums\EntityTypeCode;
use App\Enums\Visibility;
use App\Models\Campaign;
use App\Models\CampaignPermission;
use App\Models\Character;
use App\Models\Inventory;
use App\Models\Item;

beforeEach(function () {
    $this->asUser()->withCampaign(['settings' => ['default_visibility' => 'self']]);
    $this->campaign = Campaign::findOrFail(1);
    $this->owner = Character::factory()->create(['campaign_id' => $this->campaign->id])->entity;
    $this->previewUrl = route('entities.inventory.api.paste.preview', [$this->campaign, $this->owner]);
    $this->pasteUrl = route('entities.inventory.api.paste', [$this->campaign, $this->owner]);
});

it('previews accessible exact object matches without adding inventory', function () {
    $first = Item::factory()->create(['campaign_id' => $this->campaign->id, 'name' => 'Rope']);
    $second = Item::factory()->create(['campaign_id' => $this->campaign->id, 'name' => 'ROPE']);
    $accented = Item::factory()->create(['campaign_id' => $this->campaign->id, 'name' => 'Épée']);
    Item::factory()->create(['campaign_id' => $this->campaign->id, 'name' => 'Rope', 'is_private' => true]);
    Item::factory()->create(['campaign_id' => $this->campaign->id, 'name' => 'Rope ladder']);
    Item::factory()->create(['campaign_id' => Campaign::factory()->create()->id, 'name' => 'Rope']);
    Character::factory()->create(['campaign_id' => $this->campaign->id, 'name' => 'Rope']);

    CampaignPermission::create([
        'campaign_role_id' => 3,
        'entity_type_id' => EntityTypeCode::Character->id(),
        'action' => CampaignPermission::ACTION_EDIT,
        'access' => true,
    ]);
    $this->asPlayer();

    $this->postJson($this->previewUrl, ['names' => ['rope', 'Torch', 'Épée']])
        ->assertSuccessful()
        ->assertJsonCount(2, 'data.matches.0.objects')
        ->assertJsonPath('data.matches.0.name', 'rope')
        ->assertJsonPath('data.matches.0.objects.0.id', $first->id)
        ->assertJsonPath('data.matches.0.objects.1.id', $second->id)
        ->assertJsonPath('data.matches.1.objects', [])
        ->assertJsonPath('data.matches.2.objects.0.id', $accented->id);

    expect($this->owner->inventories()->count())->toBe(0);
});

it('appends custom and linked rows with their quantities and the campaign visibility', function () {
    $object = Item::factory()->create(['campaign_id' => $this->campaign->id, 'name' => 'Rope']);
    $previous = Inventory::create([
        'entity_id' => $this->owner->id,
        'name' => 'Previous',
        'position' => 'Pack',
        'sort_order' => 4,
    ]);

    $this->postJson($this->pasteUrl, [
        'items' => [
            ['name' => 'rope', 'amount' => 3, 'item_id' => $object->id],
            ['name' => 'Rope', 'amount' => 2, 'item_id' => null],
            ['name' => '<b>Chalk</b>', 'amount' => 0],
        ],
        'position' => ' Pack ',
    ])->assertCreated()
        ->assertJsonCount(3, 'data.items')
        ->assertJsonPath('data.items.0.item_id', $object->id)
        ->assertJsonPath('data.items.0.display_name', 'Rope')
        ->assertJsonPath('data.items.0.amount', 3)
        ->assertJsonPath('data.items.0.position', 'Pack')
        ->assertJsonPath('data.items.0.sort_order', 5)
        ->assertJsonPath('data.items.1.item_id', null)
        ->assertJsonPath('data.items.1.amount', 2)
        ->assertJsonPath('data.items.2.amount', 0)
        ->assertJsonPath('data.items.2.name', 'Chalk')
        ->assertJsonPath('data.items.2.visibility_id', Visibility::Self->value);

    $this->assertModelExists($previous);
    $this->assertDatabaseHas('inventories', [
        'entity_id' => $this->owner->id,
        'name' => 'Chalk',
        'created_by' => auth()->id(),
        'visibility_id' => Visibility::Self->value,
    ]);
});

it('rejects inaccessible objects without inserting the rest of the list', function () {
    $hidden = Item::factory()->create(['campaign_id' => $this->campaign->id, 'is_private' => true]);
    $foreign = Item::factory()->create(['campaign_id' => Campaign::factory()->create()->id]);
    CampaignPermission::create([
        'campaign_role_id' => 3,
        'entity_type_id' => EntityTypeCode::Character->id(),
        'action' => CampaignPermission::ACTION_EDIT,
        'access' => true,
    ]);
    $this->asPlayer();

    foreach ([$hidden, $foreign] as $unavailable) {
        $this->postJson($this->pasteUrl, [
            'items' => [
                ['name' => 'Chalk', 'amount' => 1],
                ['name' => 'Rope', 'amount' => 1, 'item_id' => $unavailable->id],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('items.1.item_id');
    }

    expect($this->owner->inventories()->count())->toBe(0);
});

it('blocks preview and paste without inventory permission', function () {
    $this->asPlayer();

    $this->postJson($this->previewUrl, ['names' => ['Rope']])->assertForbidden();
    $this->postJson($this->pasteUrl, ['items' => [['name' => 'Rope', 'amount' => 1]]])->assertForbidden();
});

it('rejects oversized lists, missing names and invalid quantities', function () {
    $this->postJson($this->previewUrl, ['names' => array_fill(0, 101, 'Rope')])
        ->assertUnprocessable()->assertJsonValidationErrors('names');
    $this->postJson($this->pasteUrl, ['items' => [
        ['name' => 'Rope', 'amount' => -1],
        ['amount' => 2],
    ]])->assertUnprocessable()->assertJsonValidationErrors(['items.0.amount', 'items.1.name']);

    expect($this->owner->inventories()->count())->toBe(0);
});

it('links long object names while enforcing the custom name limit', function () {
    $name = 'An unnecessarily long name that only fits on a campaign Object';
    $object = Item::factory()->create(['campaign_id' => $this->campaign->id, 'name' => $name]);

    $this->postJson($this->previewUrl, ['names' => [$name]])
        ->assertSuccessful()->assertJsonPath('data.matches.0.objects.0.id', $object->id);
    $this->postJson($this->pasteUrl, ['items' => [['name' => $name, 'amount' => 1]]])
        ->assertUnprocessable()->assertJsonValidationErrors('items.0.name');
    $this->postJson($this->pasteUrl, ['items' => [['name' => $name, 'amount' => 1, 'item_id' => $object->id]]])
        ->assertCreated()->assertJsonPath('data.items.0.display_name', $name);
});
