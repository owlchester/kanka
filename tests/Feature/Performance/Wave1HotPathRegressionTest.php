<?php

use App\Enums\CampaignExportStatus;
use App\Enums\EntityTypeCode;
use App\Enums\Permission;
use App\Http\Resources\CharacterResource;
use App\Jobs\EntityWebhookJob;
use App\Livewire\Campaigns\ExportsTable;
use App\Models\Campaign;
use App\Models\CampaignExport;
use App\Models\Character;
use App\Models\Entity;
use App\Services\Entity\StandardEntityCreationService;
use App\Services\Mentions\SaveService;
use App\Services\Permissions\EntityPermission;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->asUser()->withCampaign();
    $this->travelTo(now()->startOfSecond());
});

it('skips mention parsing on unchanged entries and skips entity webhook cascades on child saves', function () {
    $character = app(StandardEntityCreationService::class)
        ->campaign(Campaign::findOrFail(1))
        ->entityType(EntityTypeCode::Character->entityType())
        ->create(['name' => 'Wave 1 Hero', 'entry' => '<p>Initial entry</p>']);

    $entity = $character->entity;
    $campaign = Campaign::findOrFail(1);
    $campaign->updateQuietly(['boost_count' => 1]);

    $this->mock(SaveService::class, function ($mock) {
        $mock->shouldNotReceive('text');
    });

    // Save entity with unchanged entry (only is_private changed) -> EntryObserver skips SaveService
    $entity->is_private = true;
    $entity->save();

    Bus::fake([EntityWebhookJob::class]);

    // Save child MiscModel -> updates entity.updated_at without firing EntityObserver::updated webhook
    $this->travel(1)->hour();
    $character->title = 'Updated Title';
    $character->save();

    expect($entity->fresh()->updated_at->equalTo(now()))->toBeTrue();
    Bus::assertNotDispatched(EntityWebhookJob::class);
});

it('resolves localized campaign without querying campaigns and preserves cross-campaign isolation', function () {
    $character = app(StandardEntityCreationService::class)
        ->campaign(Campaign::findOrFail(1))
        ->entityType(EntityTypeCode::Character->entityType())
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
        'type_id' => EntityTypeCode::Character->id(),
        'name' => 'Other Campaign Entity',
    ]));

    expect($service->canEntity($otherEntity, Permission::View, auth()->user()))->toBeFalse();
});

it('gates heavy API v1 relations behind related=1 and avoids tag N+1 queries in EntityResource', function () {
    $character = app(StandardEntityCreationService::class)
        ->campaign(Campaign::findOrFail(1))
        ->entityType(EntityTypeCode::Character->entityType())
        ->create(['name' => 'API Character']);

    $withoutRelated = Character::query()->withApi()->findOrFail($character->id);
    expect($withoutRelated->entity->relationLoaded('posts'))->toBeFalse()
        ->and($withoutRelated->entity->relationLoaded('attributes'))->toBeFalse()
        ->and($withoutRelated->entity->relationLoaded('inventories'))->toBeFalse()
        ->and($withoutRelated->entity->relationLoaded('tags'))->toBeTrue();

    DB::flushQueryLog();
    DB::enableQueryLog();

    (new CharacterResource($withoutRelated))->toArray(request());

    $tagQueries = collect(DB::getQueryLog())
        ->filter(fn (array $q): bool => str_contains($q['query'], 'from "tags"') || str_contains($q['query'], 'entity_tags'));

    DB::disableQueryLog();

    expect($tagQueries)->toHaveCount(0);

    request()->merge(['related' => 1]);
    $withRelated = Character::query()->withApi()->findOrFail($character->id);
    expect($withRelated->entity->relationLoaded('posts'))->toBeTrue()
        ->and($withRelated->entity->relationLoaded('attributes'))->toBeTrue()
        ->and($withRelated->entity->relationLoaded('inventories'))->toBeTrue();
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
