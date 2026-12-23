<?php

use App\Models\Campaign;
use App\Models\Character;
use App\Models\CharacterFamily;
use App\Models\CharacterRace;
use App\Models\EntityLocation;
use App\Models\Family;
use App\Models\Location;
use App\Models\Race;

it('persists reordered character races and preserves pivot privacy', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    $character = Character::factory()->create(['campaign_id' => $campaign->id]);
    $raceA = Race::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Elf']);
    $raceB = Race::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Dwarf']);
    $raceC = Race::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Human']);

    CharacterRace::create(['character_id' => $character->id, 'race_id' => $raceA->id, 'is_private' => true]);
    CharacterRace::create(['character_id' => $character->id, 'race_id' => $raceB->id, 'is_private' => false]);

    $this->patch(route('characters.update', [$campaign, $character]), [
        'name' => $character->entity->name,
        'save_races' => 1,
        'races' => [$raceC->id, $raceB->id, $raceA->id],
    ])->assertRedirect();

    $fresh = $character->fresh();
    expect($fresh->races->pluck('id')->all())->toBe([$raceC->id, $raceB->id, $raceA->id]);

    $pivots = $fresh->characterRaces()->get()->keyBy('race_id');
    expect($pivots[$raceA->id]->is_private)->toBeTrue();
    expect($pivots[$raceB->id]->is_private)->toBeFalse();
    expect($pivots[$raceC->id]->is_private)->toBeFalse();
});

it('persists reordered character families and preserves pivot privacy', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    $character = Character::factory()->create(['campaign_id' => $campaign->id]);
    $familyA = Family::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Stark']);
    $familyB = Family::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Targaryen']);

    CharacterFamily::create(['character_id' => $character->id, 'family_id' => $familyA->id, 'is_private' => true]);
    CharacterFamily::create(['character_id' => $character->id, 'family_id' => $familyB->id, 'is_private' => false]);

    $this->patch(route('characters.update', [$campaign, $character]), [
        'name' => $character->entity->name,
        'save_families' => 1,
        'families' => [$familyB->id, $familyA->id],
    ])->assertRedirect();

    $fresh = $character->fresh();
    expect($fresh->families->pluck('id')->all())->toBe([$familyB->id, $familyA->id]);

    $pivots = $fresh->characterFamilies()->get()->keyBy('family_id');
    expect($pivots[$familyA->id]->is_private)->toBeTrue();
    expect($pivots[$familyB->id]->is_private)->toBeFalse();
});

it('persists reordered entity locations and preserves created_by on existing rows', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    $character = Character::factory()->create(['campaign_id' => $campaign->id]);
    $locA = Location::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Waterdeep']);
    $locB = Location::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Baldurs Gate']);
    $locC = Location::factory()->create(['campaign_id' => $campaign->id, 'name' => 'Neverwinter']);

    EntityLocation::create([
        'entity_id' => $character->entity->id,
        'location_id' => $locA->id,
        'created_by' => auth()->id(),
    ]);
    EntityLocation::create([
        'entity_id' => $character->entity->id,
        'location_id' => $locB->id,
        'created_by' => auth()->id(),
    ]);

    $this->patch(route('characters.update', [$campaign, $character]), [
        'name' => $character->entity->name,
        'save_locations' => 1,
        'locations' => [$locC->id, $locB->id, $locA->id],
    ])->assertRedirect();

    $freshEntity = $character->entity->fresh();
    expect($freshEntity->locations->pluck('id')->all())->toBe([$locC->id, $locB->id, $locA->id]);

    $pivots = $freshEntity->entityLocations()->orderBy('id')->get();
    expect($pivots->pluck('location_id')->all())->toBe([$locC->id, $locB->id, $locA->id]);
    expect($pivots->every(fn (EntityLocation $row) => $row->created_by === auth()->id()))->toBeTrue();
});
