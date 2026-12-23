<?php

use App\Enums\CampaignExportStatus;
use App\Enums\Permission;
use App\Http\Resources\CharacterResource;
use App\Livewire\Campaigns\ExportsTable;
use App\Models\Campaign;
use App\Models\CampaignExport;
use App\Models\Character;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\PasswordSecurity;
use App\Services\Entity\StandardEntityCreationService;
use App\Services\Mentions\SaveService;
use App\Services\Permissions\EntityPermission;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->asUser()->withCampaign();
    $this->travelTo(now()->startOfSecond());
});

it('skips mention parsing on unchanged entries', function () {
    $character = app(StandardEntityCreationService::class)
        ->campaign(Campaign::findOrFail(1))
        ->entityType(EntityType::findOrFail(config('entities.ids.character')))
        ->create(['name' => 'Wave 1 Hero', 'entry' => '<p>Initial entry</p>']);

    $entity = $character->entity;

    $this->mock(SaveService::class, function ($mock) {
        $mock->shouldNotReceive('text');
    });

    // Save entity with unchanged entry (only is_private changed) -> EntryObserver skips SaveService
    $entity->is_private = true;
    $entity->save();
});

it('resolves localized campaign without querying campaigns and preserves cross-campaign isolation', function () {
    $character = app(StandardEntityCreationService::class)
        ->campaign(Campaign::findOrFail(1))
        ->entityType(EntityType::findOrFail(config('entities.ids.character')))
        ->create(['name' => 'Local Entity']);

    $entity = Entity::findOrFail($character->entity->id);
    expect($entity->relationLoaded('campaign'))->toBeFalse();

    $service = app(EntityPermission::class);
    $service->resetPermissions();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $allowed = $service->canEntity($entity, Permission::View, auth()->user());

    $campaignQueries = collect(DB::getQueryLog())
        ->filter(fn (array $q): bool => str_contains($q['query'], 'from "campaigns"'));

    DB::disableQueryLog();

    expect($allowed)->toBeTrue()
        ->and($campaignQueries)->toHaveCount(0);

    // Cross-campaign entity must still resolve its own campaign
    $otherCampaign = Campaign::factory()->create();
    $otherEntity = Entity::withoutEvents(fn () => Entity::withoutGlobalScopes()->create([
        'campaign_id' => $otherCampaign->id,
        'entity_id' => 99999,
        'type_id' => config('entities.ids.character'),
        'name' => 'Other Campaign Entity',
    ]));

    expect($service->canEntity($otherEntity, Permission::View, auth()->user()))->toBeFalse();
});

it('avoids tag N+1 queries in EntityResource when entity.tags is eager-loaded', function () {
    $character = app(StandardEntityCreationService::class)
        ->campaign(Campaign::findOrFail(1))
        ->entityType(EntityType::findOrFail(config('entities.ids.character')))
        ->create(['name' => 'API Character']);

    $loaded = Character::query()->with(['entity.tags', 'entity.entityType', 'entity.image', 'entity.header', 'entity.status'])->findOrFail($character->id);
    expect($loaded->entity->relationLoaded('tags'))->toBeTrue();

    DB::flushQueryLog();
    DB::enableQueryLog();

    (new CharacterResource($loaded))->toArray(request());

    $tagQueries = collect(DB::getQueryLog())
        ->filter(fn (array $q): bool => str_contains($q['query'], 'from "tags"') || str_contains($q['query'], 'entity_tags'));

    DB::disableQueryLog();

    expect($tagQueries)->toHaveCount(0);
});

it('renders ExportsTable without S3 existence/visibility calls and disables polling when idle', function () {
    Storage::fake('s3');

    $campaign = Campaign::findOrFail(1);

    $activeExport = CampaignExport::create([
        'campaign_id' => $campaign->id,
        'created_by' => auth()->id(),
        'status' => CampaignExportStatus::finished,
        'type' => 1,
        'size' => 1,
        'path' => 'exports/1/active.zip',
    ]);

    $expiredExport = CampaignExport::create([
        'campaign_id' => $campaign->id,
        'created_by' => auth()->id(),
        'status' => CampaignExportStatus::finished,
        'type' => 1,
        'size' => 1,
        'path' => 'exports/1/expired.zip',
    ]);
    $expiredExport->forceFill([
        'created_at' => now()->subHours((int) config('limits.campaigns.export') + 1),
    ])->saveQuietly();

    $component = Livewire::test(ExportsTable::class, ['campaign' => $campaign])
        ->assertDontSee('wire:poll')
        ->assertSee('exports/1/active.zip')
        ->assertDontSee('exports/1/expired.zip')
        ->assertSee(__('campaigns/export.expired'));

    expect($component->instance()->download($activeExport))->toContain('exports/1/active.zip')
        ->and($component->instance()->download($expiredExport))->toContain(__('campaigns/export.expired'));

    // Running export re-enables polling
    CampaignExport::create([
        'campaign_id' => $campaign->id,
        'created_by' => auth()->id(),
        'status' => CampaignExportStatus::running,
        'type' => 1,
        'size' => 0,
    ]);

    Livewire::test(ExportsTable::class, ['campaign' => $campaign])
        ->assertSee('wire:poll.15s');
});

it('invalidates cached 2fa status when PasswordSecurity is saved or deleted', function () {
    $user = auth()->user();
    $cacheKey = PasswordSecurity::twoFactorCacheKey($user->id);

    Cache::put($cacheKey, false, 3600);
    expect(Cache::has($cacheKey))->toBeTrue();

    $security = PasswordSecurity::create([
        'user_id' => $user->id,
        'google2fa_enable' => true,
        'google2fa_secret' => 'TESTSECRET123456',
    ]);

    expect(Cache::has($cacheKey))->toBeFalse();

    Cache::put($cacheKey, true, 3600);
    $security->delete();

    expect(Cache::has($cacheKey))->toBeFalse();
});
