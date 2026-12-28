<?php

use App\Enums\EntityTypeCode;
use App\Models\EntityListingPreference;
use App\Models\EntityType;

it('remembers table layout mode when returning to an entity listing', function () {
    $this->asUser()->withCampaign();

    $entityType = EntityType::findOrFail(EntityTypeCode::Character->id());

    $this->get(route('entities.index', [1, $entityType]))
        ->assertSuccessful()
        ->assertViewHas('mode', 'grid');

    $this->patchJson(route('entities.listing-preferences.update', [1, $entityType]), [
        'layout' => 'table',
    ])->assertSuccessful();

    $this->get(route('entities.index', [1, $entityType]))
        ->assertSuccessful()
        ->assertViewHas('mode', 'table')
        ->assertSee('data-mode="table"', false);

    // Explicit query parameter still overrides the saved preference
    $this->get(route('entities.index', [1, $entityType, 'm' => 'grid']))
        ->assertSuccessful()
        ->assertViewHas('mode', 'grid');

    // Switching back to grid updates the saved preference
    $this->patchJson(route('entities.listing-preferences.update', [1, $entityType]), [
        'layout' => 'grid',
    ])->assertSuccessful();

    $this->get(route('entities.index', [1, $entityType]))
        ->assertSuccessful()
        ->assertViewHas('mode', 'grid');
});

it('remembers nested mode preference on the entity listing index', function () {
    $this->asUser()->withCampaign();

    $entityType = EntityType::findOrFail(EntityTypeCode::Organisation->id());

    EntityListingPreference::create([
        'user_id' => auth()->id(),
        'campaign_id' => 1,
        'type_id' => $entityType->id,
        'nested' => false,
    ]);

    $this->get(route('entities.index', [1, $entityType]))
        ->assertSuccessful()
        ->assertViewHas('nestable', false);
});
