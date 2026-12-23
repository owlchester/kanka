<?php

use App\Enums\EntityTypeCode;
use App\Enums\Visibility;
use App\Models\Campaign;
use App\Models\CampaignPermission;
use App\Models\Character;
use App\Models\Image;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Tag;

it('returns workspace payload with items and respects disabled module', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id]);
    $item = Item::factory()->create([
        'campaign_id' => $campaign->id,
        'price' => '50 gp',
        'weight' => '3 lb',
    ]);

    Inventory::create([
        'entity_id' => $owner->entity->id,
        'item_id' => $item->id,
        'amount' => 2,
        'position' => 'Backpack',
        'is_equipped' => true,
        'charges' => '3/5',
    ]);

    $response = $this->getJson(route('entities.inventory.api.index', [$campaign, $owner->entity]))
        ->assertSuccessful()
        ->assertJsonPath('data.meta.can_manage', true)
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.effective_price', '50 gp')
        ->assertJsonPath('data.items.0.effective_weight', '3 lb')
        ->assertJsonPath('data.items.0.charges', '3/5')
        ->assertJsonPath('data.items.0.parsed_entry', null);

    expect($response->json('data.items.0.is_equipped'))->toBeTrue();

    // Disable inventories module
    $campaign->setting->inventories = false;
    $campaign->setting->save();

    $this->getJson(route('entities.inventory.api.index', [$campaign, $owner->entity]))
        ->assertForbidden();
});

it('shows single item detail with parsed_entry and enforces entity ownership', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id]);
    $other = Character::factory()->create(['campaign_id' => $campaign->id]);

    $item = Item::factory()->create(['campaign_id' => $campaign->id]);
    $item->entity->entry = '<p>Ancient blade</p>';
    $item->entity->save();

    $inventory = Inventory::create([
        'entity_id' => $owner->entity->id,
        'item_id' => $item->id,
        'copy_item_entry' => true,
    ]);

    $this->getJson(route('entities.inventory.api.show', [$campaign, $owner->entity, $inventory]))
        ->assertSuccessful()
        ->assertJsonPath('data.parsed_entry', '<p>Ancient blade</p>');

    $this->getJson(route('entities.inventory.api.show', [$campaign, $other->entity, $inventory]))
        ->assertNotFound();
});

it('creates custom and linked inventory items via api', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id]);
    $item = Item::factory()->create(['campaign_id' => $campaign->id]);

    // Validation requires name when no item_id
    $this->postJson(route('entities.inventory.api.store', [$campaign, $owner->entity]), [
        'amount' => 1,
    ])->assertUnprocessable();

    // Create ad-hoc item
    $this->postJson(route('entities.inventory.api.store', [$campaign, $owner->entity]), [
        'name' => 'Hemp Rope',
        'amount' => 2,
        'position' => 'Pack',
        'price' => '1 gp',
        'weight' => '10 lb',
        'charges' => '50',
    ])
        ->assertCreated()
        ->assertJsonPath('data.0.display_name', 'Hemp Rope')
        ->assertJsonPath('data.0.amount', 2)
        ->assertJsonPath('data.0.position', 'Pack');

    // Create linked item
    $this->postJson(route('entities.inventory.api.store', [$campaign, $owner->entity]), [
        'item_id' => [$item->id],
        'amount' => 3,
        'is_equipped' => true,
    ])
        ->assertCreated()
        ->assertJsonPath('data.0.item_id', $item->id)
        ->assertJsonPath('data.0.is_equipped', true);
});

it('updates inventory item inline including long descriptions', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id]);
    $other = Character::factory()->create(['campaign_id' => $campaign->id]);

    $inventory = Inventory::create([
        'entity_id' => $owner->entity->id,
        'name' => 'Wand of Sparks',
        'amount' => 1,
        'charges' => '5/5',
    ]);

    $longDesc = str_repeat('a', 300);

    $this->patchJson(route('entities.inventory.api.update', [$campaign, $owner->entity, $inventory]), [
        'amount' => 4,
        'is_equipped' => true,
        'charges' => '4/5',
        'description' => $longDesc,
        'price' => '250 gp',
        'weight' => '0.5 lb',
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.amount', 4)
        ->assertJsonPath('data.is_equipped', true)
        ->assertJsonPath('data.charges', '4/5')
        ->assertJsonPath('data.description', $longDesc)
        ->assertJsonPath('data.effective_price', '250 gp');

    // Cross-entity update is 404
    $this->patchJson(route('entities.inventory.api.update', [$campaign, $other->entity, $inventory]), [
        'amount' => 99,
    ])->assertNotFound();
});

it('reorders items and manages sections', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id]);

    $first = Inventory::create(['entity_id' => $owner->entity->id, 'name' => 'First', 'position' => 'Bag']);
    $second = Inventory::create(['entity_id' => $owner->entity->id, 'name' => 'Second', 'position' => 'Bag']);

    $this->postJson(route('entities.inventory.api.reorder', [$campaign, $owner->entity]), [
        'items' => [
            ['id' => $second->id, 'position' => 'Belt', 'sort_order' => 1],
            ['id' => $first->id, 'position' => 'Belt', 'sort_order' => 2],
        ],
    ])->assertSuccessful();

    expect($second->fresh()->position)->toBe('Belt')
        ->and($second->fresh()->sort_order)->toBe(1)
        ->and($first->fresh()->sort_order)->toBe(2);

    $this->patchJson(route('entities.inventory.api.sections.rename', [$campaign, $owner->entity]), [
        'from' => 'Belt',
        'to' => 'Pouch',
    ])->assertSuccessful()->assertJsonPath('data.updated', 2);

    expect($first->fresh()->position)->toBe('Pouch');

    $this->deleteJson(route('entities.inventory.api.sections.delete', [$campaign, $owner->entity]), [
        'position' => 'Pouch',
    ])->assertSuccessful()->assertJsonPath('data.deleted', 2);

    expect(Inventory::where('entity_id', $owner->entity->id)->count())->toBe(0);
});

it('performs bulk move, equip, visibility, and delete actions', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id]);

    $a = Inventory::create(['entity_id' => $owner->entity->id, 'name' => 'Item A']);
    $b = Inventory::create(['entity_id' => $owner->entity->id, 'name' => 'Item B']);

    $this->postJson(route('entities.inventory.api.bulk', [$campaign, $owner->entity]), [
        'action' => 'move',
        'ids' => [$a->id, $b->id],
        'position' => 'Chest',
    ])->assertSuccessful()->assertJsonCount(2, 'data.items');

    expect($a->fresh()->position)->toBe('Chest');

    $this->postJson(route('entities.inventory.api.bulk', [$campaign, $owner->entity]), [
        'action' => 'equip',
        'ids' => [$a->id],
    ])->assertSuccessful();
    expect($a->fresh()->is_equipped)->toBeTrue();

    $this->postJson(route('entities.inventory.api.bulk', [$campaign, $owner->entity]), [
        'action' => 'visibility',
        'ids' => [$a->id],
        'visibility_id' => Visibility::Admin->value,
    ])->assertSuccessful();
    expect($a->fresh()->visibility_id)->toBe(Visibility::Admin);

    $this->postJson(route('entities.inventory.api.bulk', [$campaign, $owner->entity]), [
        'action' => 'delete',
        'ids' => [$a->id, $b->id],
    ])->assertSuccessful()->assertJsonPath('data.deleted_ids', [$a->id, $b->id]);
});

it('transfers items with partial stack splitting and merges into matching target stacks', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $source = Character::factory()->create(['campaign_id' => $campaign->id]);
    $target = Character::factory()->create(['campaign_id' => $campaign->id]);
    $item = Item::factory()->create(['campaign_id' => $campaign->id]);

    $sourceInv = Inventory::create([
        'entity_id' => $source->entity->id,
        'item_id' => $item->id,
        'amount' => 10,
        'position' => 'Quiver',
        'is_equipped' => true,
    ]);

    // Partial transfer creates stack on target
    $this->postJson(route('entities.inventory.api.transfer', [$campaign, $source->entity]), [
        'target_entity_id' => $target->entity->id,
        'target_position' => 'Belt',
        'items' => [
            ['id' => $sourceInv->id, 'amount' => 4],
        ],
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.transferred_count', 1)
        ->assertJsonPath('data.updated.0.amount', 6);

    $targetInv = Inventory::where('entity_id', $target->entity->id)->first();
    expect($targetInv)->not->toBeNull()
        ->and($targetInv->amount)->toBe(4)
        ->and($targetInv->position)->toBe('Belt')
        ->and($targetInv->is_equipped)->toBeFalse();

    // Transfer remaining 6 merges into existing target stack and removes source
    $this->postJson(route('entities.inventory.api.transfer', [$campaign, $source->entity]), [
        'target_entity_id' => $target->entity->id,
        'target_position' => 'Belt',
        'items' => [
            ['id' => $sourceInv->id, 'amount' => 6],
        ],
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.removed_ids.0', $sourceInv->id);

    expect(Inventory::find($sourceInv->id))->toBeNull()
        ->and($targetInv->fresh()->amount)->toBe(10);

    // Cross-campaign transfer is rejected
    $otherCampaign = Campaign::factory()->create();
    $otherEntity = Character::factory()->create(['campaign_id' => $otherCampaign->id]);
    $custom = Inventory::create(['entity_id' => $source->entity->id, 'name' => 'Token', 'amount' => 1]);

    $this->postJson(route('entities.inventory.api.transfer', [$campaign, $source->entity]), [
        'target_entity_id' => $otherEntity->entity->id,
        'items' => [['id' => $custom->id, 'amount' => 1]],
    ])->assertNotFound();
});

it('promotes an ad-hoc inventory entry to a campaign item entity', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id]);

    $custom = Inventory::create([
        'entity_id' => $owner->entity->id,
        'name' => 'Obsidian Key',
        'description' => 'Warm to the touch',
        'price' => '100 gp',
        'weight' => '0.2 lb',
    ]);

    $response = $this->postJson(route('entities.inventory.api.promote', [$campaign, $owner->entity, $custom]), [
        'include_description' => true,
    ])->assertSuccessful();

    $custom->refresh();
    expect($custom->item_id)->not->toBeNull()
        ->and($custom->item->entity->name)->toBe('Obsidian Key')
        ->and($custom->item->price)->toBe('100 gp')
        ->and($custom->item->weight)->toBe('0.2 lb')
        ->and($custom->copy_item_entry)->toBeTrue()
        ->and($response->json('data.item.id'))->toBe($custom->item_id);

    // Cannot promote again once linked
    $this->postJson(route('entities.inventory.api.promote', [$campaign, $owner->entity, $custom]))
        ->assertUnprocessable();
});

it('previews and commits randomized inventory generation and copies from another entity', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id]);
    $source = Character::factory()->create(['campaign_id' => $campaign->id]);

    $tag = Tag::factory()->create(['campaign_id' => $campaign->id]);
    $taggedItem = Item::factory()->create(['campaign_id' => $campaign->id]);
    $taggedItem->entity->entityTags()->create(['tag_id' => $tag->id]);

    Item::factory()->create(['campaign_id' => $campaign->id]); // untagged item

    // Preview does not persist
    $this->postJson(route('entities.inventory.api.generate', [$campaign, $owner->entity]), [
        'item_amount' => 5,
        'tags' => [$tag->id],
        'amount_min' => 2,
        'amount_max' => 4,
        'position' => 'Loot',
        'preview' => true,
    ])
        ->assertSuccessful()
        ->assertJsonCount(1, 'data.preview')
        ->assertJsonPath('data.preview.0.item_id', $taggedItem->id);

    expect(Inventory::where('entity_id', $owner->entity->id)->count())->toBe(0);

    // Commit persists
    $this->postJson(route('entities.inventory.api.generate', [$campaign, $owner->entity]), [
        'item_amount' => 5,
        'tags' => [$tag->id],
        'amount_min' => 2,
        'amount_max' => 4,
        'position' => 'Loot',
        'preview' => false,
    ])
        ->assertSuccessful()
        ->assertJsonCount(1, 'data.items');

    expect(Inventory::where('entity_id', $owner->entity->id)->count())->toBe(1);

    // Copy from owner to source
    $this->postJson(route('entities.inventory.api.copy', [$campaign, $source->entity]), [
        'entity_id' => $owner->entity->id,
        'replace' => true,
    ])
        ->assertSuccessful()
        ->assertJsonCount(1, 'data.items');

    expect(Inventory::where('entity_id', $source->entity->id)->count())->toBe(1);
});

it('provides working search_items and search_tags URLs in workspace payload', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id]);
    $item = Item::factory()->create(['campaign_id' => $campaign->id]);
    $item->entity->update(['name' => 'Greatsword']);
    $tag = Tag::factory()->create(['campaign_id' => $campaign->id]);
    $tag->entity->update(['name' => 'Weapon']);

    $payload = $this->getJson(route('entities.inventory.api.index', [$campaign, $owner->entity]))
        ->assertSuccessful()
        ->json('data');

    $this->getJson($payload['urls']['search_items'] . '?q=Great')
        ->assertSuccessful()
        ->assertJsonPath('0.id', $item->id);

    $this->getJson($payload['urls']['search_tags'] . '?q=Weap')
        ->assertSuccessful()
        ->assertJsonPath('0.id', $tag->id);
});

it('forbids inventory mutations when module is disabled and blocks unauthorized visibility escalation', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id]);
    $inv = Inventory::create([
        'entity_id' => $owner->entity->id,
        'name' => 'Torch',
        'amount' => 1,
    ]);

    CampaignPermission::create([
        'campaign_role_id' => 3,
        'entity_type_id' => EntityTypeCode::Character->id(),
        'action' => CampaignPermission::ACTION_EDIT,
        'access' => true,
    ]);
    $this->asPlayer();

    // Non-admin player cannot set Admin visibility
    $this->patchJson(route('entities.inventory.api.update', [$campaign, $owner->entity, $inv]), [
        'visibility_id' => Visibility::Admin->value,
    ])->assertForbidden();

    // Disable module: mutations return 403
    $campaign->setting->inventories = false;
    $campaign->setting->save();

    $this->postJson(route('entities.inventory.api.store', [$campaign, $owner->entity]), [
        'name' => 'Rope',
        'amount' => 1,
    ])->assertForbidden();

    $this->patchJson(route('entities.inventory.api.update', [$campaign, $owner->entity, $inv]), [
        'amount' => 2,
    ])->assertForbidden();

    $this->deleteJson(route('entities.inventory.api.destroy', [$campaign, $owner->entity, $inv]))
        ->assertForbidden();
});

it('previews and preserves privacy when promoting an inventory entry without publishing notes', function (bool $privateParent, bool $privateCampaignDefault, Visibility $visibility) {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $campaign->update(['entity_visibility' => $privateCampaignDefault]);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id])->entity;
    $owner->update(['is_private' => $privateParent]);
    $custom = Inventory::create([
        'entity_id' => $owner->id,
        'name' => 'Obsidian key',
        'description' => 'Opens the secret door',
        'visibility_id' => $visibility,
    ]);

    $this->getJson(route('entities.inventory.api.index', [$campaign, $owner]))
        ->assertSuccessful()->assertJsonPath('data.items.0.promote_private', true);

    $this->postJson(route('entities.inventory.api.promote', [$campaign, $owner, $custom]))
        ->assertSuccessful();

    $custom->refresh();
    expect((bool) $custom->item->entity->is_private)->toBeTrue()
        ->and($custom->item->entity->entry)->toBeEmpty()
        ->and($custom->description)->toBe('Opens the secret door')
        ->and($custom->copy_item_entry)->toBeFalse();
})->with([
    'private parent' => [true, false, Visibility::All],
    'private campaign default' => [false, true, Visibility::All],
    'limited audience' => [false, false, Visibility::Admin],
]);

it('prefers custom inventory artwork over the linked object image', function () {
    $this->asUser()->withCampaign();
    $owner = Character::factory()->create(['campaign_id' => 1])->entity;
    $object = Item::factory()->create(['campaign_id' => 1]);
    $object->entity->forceFill(['image_path' => 'avatars/sword.png'])->saveQuietly();
    $image = Image::factory()->create(['campaign_id' => 1]);
    $row = Inventory::create(['entity_id' => $owner->id, 'item_id' => $object->id, 'image_uuid' => $image->id]);

    expect($row->effectiveImageUrl())->toBe($image->getUrl(192));
    $row->update(['image_uuid' => null]);
    expect($row->fresh()->effectiveImageUrl())->not->toBeEmpty()->not->toBe($image->getUrl(192));
});

it('does not replace an inventory with an empty source or itself', function () {
    $this->asUser()->withCampaign();
    $owner = Character::factory()->create(['campaign_id' => 1])->entity;
    $other = Character::factory()->create(['campaign_id' => 1])->entity;
    $row = Inventory::create(['entity_id' => $owner->id, 'name' => 'Lantern']);
    foreach ([$owner, $other] as $source) {
        $this->postJson(route('entities.inventory.api.copy', [1, $owner]), [
            'entity_id' => $source->id,
            'replace' => true,
        ])->assertUnprocessable();
        $this->assertModelExists($row);
    }
});

it('uses the campaign visibility and correct audience label for new inventory entries', function () {
    $this->asUser()->withCampaign(['settings' => ['default_visibility' => 'self']]);
    $campaign = Campaign::findOrFail(1);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id])->entity;
    $object = Item::factory()->create(['campaign_id' => $campaign->id]);

    $this->postJson(route('entities.inventory.api.store', [$campaign, $owner]), ['name' => 'Ink'])
        ->assertCreated()
        ->assertJsonPath('data.0.visibility.label', __('crud.visibilities.self'));

    $this->postJson(route('entities.inventory.api.generate', [$campaign, $owner]), [
        'preview_items' => [['item_id' => $object->id, 'amount' => 1]],
    ])->assertSuccessful()->assertJsonPath('data.items.0.visibility.label', __('crud.visibilities.self'));

    expect($owner->inventories()->where('created_by', auth()->id())->where('visibility_id', Visibility::Self)->count())->toBe(2);
});

it('strips html from position across reorder, section rename, bulk move, and generate', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $owner = Character::factory()->create(['campaign_id' => $campaign->id])->entity;
    $item = Item::factory()->create(['campaign_id' => $campaign->id]);

    $row = Inventory::create(['entity_id' => $owner->id, 'name' => 'Compass', 'position' => 'Pack']);

    $this->postJson(route('entities.inventory.api.reorder', [$campaign, $owner]), [
        'items' => [['id' => $row->id, 'position' => '<b>Belt</b>', 'sort_order' => 1]],
    ])->assertSuccessful();
    expect($row->fresh()->position)->toBe('Belt');

    $this->patchJson(route('entities.inventory.api.sections.rename', [$campaign, $owner]), [
        'from' => 'Belt',
        'to' => '<script>alert(1)</script>Pouch',
    ])->assertSuccessful()->assertJsonPath('data.to', 'alert(1)Pouch');
    expect($row->fresh()->position)->toBe('alert(1)Pouch');

    $this->postJson(route('entities.inventory.api.bulk', [$campaign, $owner]), [
        'action' => 'move',
        'ids' => [$row->id],
        'position' => '<em>Satchel</em>',
    ])->assertSuccessful();
    expect($row->fresh()->position)->toBe('Satchel');

    $this->postJson(route('entities.inventory.api.generate', [$campaign, $owner]), [
        'position' => '<i>Loot</i>',
        'preview_items' => [['item_id' => $item->id, 'amount' => 1]],
    ])->assertSuccessful()->assertJsonPath('data.items.0.position', 'Loot');
});

it('rejects cross-campaign images and tags, clears image override on promote, and sets created_by on copy', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $otherCampaign = Campaign::factory()->create();
    $owner = Character::factory()->create(['campaign_id' => $campaign->id])->entity;
    $target = Character::factory()->create(['campaign_id' => $campaign->id])->entity;

    $foreignImage = Image::factory()->create(['campaign_id' => $otherCampaign->id]);
    $foreignTag = Tag::factory()->create(['campaign_id' => $otherCampaign->id]);

    $this->postJson(route('entities.inventory.api.store', [$campaign, $owner]), [
        'name' => 'Relic',
        'image_uuid' => $foreignImage->id,
    ])->assertUnprocessable()->assertJsonValidationErrors('image_uuid');

    $this->postJson(route('entities.inventory.api.generate', [$campaign, $owner]), [
        'item_amount' => 1,
        'tags' => [$foreignTag->id],
        'preview' => true,
    ])->assertUnprocessable()->assertJsonValidationErrors('tags.0');

    // Promoting clears image_uuid on the inventory row after copying it to the promoted item
    $localImage = Image::factory()->create(['campaign_id' => $campaign->id]);
    $custom = Inventory::create([
        'entity_id' => $owner->id,
        'name' => 'Gilded Mirror',
        'image_uuid' => $localImage->id,
    ]);
    $this->postJson(route('entities.inventory.api.promote', [$campaign, $owner, $custom]))
        ->assertSuccessful();
    $custom->refresh();
    expect($custom->image_uuid)->toBeNull()
        ->and($custom->item->entity->image_uuid)->toBe($localImage->id);

    // Copying sets created_by to the copying user rather than keeping another creator
    $custom->forceFill(['created_by' => null])->saveQuietly();
    $this->postJson(route('entities.inventory.api.copy', [$campaign, $target]), [
        'entity_id' => $owner->id,
    ])->assertSuccessful();

    $copied = Inventory::where('entity_id', $target->id)->first();
    expect($copied)->not->toBeNull()
        ->and($copied->created_by)->toBe(auth()->id());
});
