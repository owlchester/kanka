<?php

use App\Facades\CampaignCache;
use App\Facades\CampaignLocalization;
use App\Http\Resources\Web\EntityResource as WebEntityResource;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\Image;
use App\Models\Organisation;
use App\Models\OrganisationMember;
use App\Services\Entity\Connections\MapService;
use App\Services\Images\Avatar;

it('does not leak fallback or size state between calls', function () {
    $this->asUser()->withCampaign();

    $entityA = Character::factory()->create(['campaign_id' => 1])->entity;
    $entityB = Character::factory()->create(['campaign_id' => 1])->entity;

    $withFallback = Avatar::for($entityA)->fallback()->size(80)->thumbnail();
    $withoutFallback = Avatar::for($entityB)->size(40)->thumbnail();

    expect($withFallback)->not->toBeEmpty()
        ->and($withoutFallback)->toBe('');
});

it('resolves entity campaign fallback without global campaign priming', function () {
    $this->asUser()->withCampaign();

    $entity = Character::factory()->create(['campaign_id' => 1])->entity;

    CampaignLocalization::clearCampaign();

    expect(Avatar::for($entity)->fallback()->size(80)->thumbnail())
        ->toBe(asset('/images/defaults/thumbnail.jpg'));
});

it('does not leak entity state after original or hasImage checks', function () {
    $this->asUser()->withCampaign();

    $entityWithPath = Character::factory()->create(['campaign_id' => 1])->entity;
    $entityWithPath->image_path = 'entities/test-avatar.png';
    $entityWithPath->saveQuietly();

    $entityWithoutPath = Character::factory()->create(['campaign_id' => 1])->entity;

    expect(Avatar::for($entityWithPath)->hasImage())->toBeTrue()
        ->and(Avatar::for($entityWithPath)->original())->toContain('entities/test-avatar.png')
        ->and(Avatar::for($entityWithoutPath)->hasImage())->toBeFalse()
        ->and(Avatar::for($entityWithoutPath)->original())->toBe('');
});

it('returns generic fallback thumbnail instead of subscriber AI images for boosted campaigns', function () {
    $this->asUser()->withCampaign(['boost_count' => 1]);

    $entity = Character::factory()->create(['campaign_id' => 1])->entity;

    expect(Avatar::for($entity)->fallback()->size(80)->thumbnail())
        ->toBe(asset('/images/defaults/thumbnail.jpg'));
});

it('returns empty string for campaignDefault when no entity or campaign default image exists', function () {
    $this->asUser()->withCampaign(['boost_count' => 1]);

    $entity = Character::factory()->create(['campaign_id' => 1])->entity;

    expect(Avatar::for($entity)->campaignDefault()->size(80)->thumbnail())
        ->toBe('');
});

it('returns campaign custom default image when configured for campaignDefault', function () {
    $this->asUser()->withCampaign(['boost_count' => 1]);

    $image = Image::factory()->create(['campaign_id' => 1, 'ext' => 'png']);
    $campaign = Campaign::findOrFail(1);
    $campaign->default_images = ['characters' => $image->id];
    $campaign->saveQuietly();
    CampaignCache::campaign($campaign)->clear();

    $entity = Character::factory()->create(['campaign_id' => 1])->entity;

    expect(Avatar::for($entity)->campaign($campaign)->campaignDefault()->size(80)->thumbnail())
        ->toContain($image->path);
});

it('returns entity image when present with campaignDefault', function () {
    $this->asUser()->withCampaign();

    $entity = Character::factory()->create(['campaign_id' => 1])->entity;
    $entity->image_path = 'entities/test-avatar.png';
    $entity->saveQuietly();

    expect(Avatar::for($entity)->campaignDefault()->size(80)->thumbnail())
        ->toContain('entities/test-avatar.png');
});

it('returns empty thumb and entity type icon in explore listing api when entity has no image', function () {
    $this->asUser()->withCampaign();

    $character = Character::factory()->create(['campaign_id' => 1]);

    $response = $this->getJson(route('entities.index-api', [1, $character->entity->entityType]))
        ->assertSuccessful();

    $item = collect($response->json('entities.data'))->firstWhere('id', $character->entity->id);

    expect($item['images']['thumb'])->toBe('')
        ->and($item['images']['icon'])->not->toBeEmpty();
});

it('renders character organisations page without crashing when organisation has no image', function () {
    $this->asUser()->withCampaign();

    $character = Character::factory()->create(['campaign_id' => 1]);
    $organisation = Organisation::factory()->create(['campaign_id' => 1]);
    OrganisationMember::create([
        'character_id' => $character->id,
        'organisation_id' => $organisation->id,
        'role' => 'Member',
    ]);

    $this->get(route('characters.organisations', [1, $character]))
        ->assertSuccessful()
        ->assertSee($organisation->entity->entityType->icon());
});

it('returns empty image and entity type icon from connections MapService when entity has no image', function () {
    $this->asUser()->withCampaign();

    $character = Character::factory()->create(['campaign_id' => 1]);

    $data = app(MapService::class)
        ->campaign(Campaign::findOrFail(1))
        ->entity($character->entity)
        ->map();

    $entityNode = $data['entities'][$character->entity->id] ?? null;

    expect($entityNode)->not->toBeNull()
        ->and($entityNode['image'])->toBe('')
        ->and($entityNode['icon'])->not->toBeEmpty();
});

it('returns empty image and entity type icon from Web EntityResource when entity has no image', function () {
    $this->asUser()->withCampaign();

    $campaign = Campaign::findOrFail(1);
    $character = Character::factory()->create(['campaign_id' => 1]);

    $payload = (new WebEntityResource($character->entity))->campaign($campaign)->resolve();

    expect($payload['image'])->toBe('')
        ->and($payload['icon'])->not->toBeEmpty();
});
