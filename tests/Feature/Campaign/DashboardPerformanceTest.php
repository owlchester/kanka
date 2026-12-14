<?php

use App\Enums\EntityTypeCode;
use App\Enums\Widget;
use App\Livewire\Widgets\RandomEntity;
use App\Models\Attribute;
use App\Models\Calendar;
use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\Character;
use App\Models\Image;
use App\Models\Relation;
use App\Models\Tag;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('does not query entities or mentions on initial dashboard load for recent list widgets', function () {
    $this->asUser()->withCampaign();

    $tag = Tag::factory()->create(['campaign_id' => 1]);
    $characters = Character::factory()->count(3)->create(['campaign_id' => 1]);
    $characters->each(fn (Character $character) => $character->entity->tags()->attach($tag->id));
    $widget = CampaignDashboardWidget::factory()->create([
        'campaign_id' => 1,
        'widget' => Widget::Recent,
        'entity_type_id' => EntityTypeCode::Character->id(),
        'config' => ['text' => 'Recent Characters'],
    ]);
    $widget->tags()->attach($tag->id);

    DB::enableQueryLog();
    try {
        $response = $this->get('/w/test-campaign')->assertSuccessful();
        $queries = collect(DB::getQueryLog())->pluck('query');
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    expect($queries->contains(fn (string $sql) => str_contains($sql, '"entities"."image_uuid"')))->toBeFalse()
        ->and($queries->contains(fn (string $sql) => str_contains($sql, 'from "entity_mentions"')))->toBeFalse();

    $response->assertDontSee($characters->first()->name);

    $loadedWidget = $response->viewData('widgets')->firstWhere('id', $widget->id);
    expect($loadedWidget->relationLoaded('tags'))->toBeTrue()
        ->and($loadedWidget->tags)->toHaveCount(1);

    $entities = $widget->fresh()->entities();
    expect($entities->first()->relationLoaded('mentions'))->toBeFalse();
});

it('conditionally eager-loads dashboard widget relations without over-fetching mentions', function () {
    $this->asUser()->withCampaign(['boost_count' => 4]);

    $character = Character::factory()->create(['campaign_id' => 1]);
    $targetCharacter = Character::factory()->create(['campaign_id' => 1]);
    $calendar = Calendar::factory()->create(['campaign_id' => 1]);

    Attribute::factory()->create([
        'entity_id' => $character->entity->id,
        'name' => 'Pinned Attr',
        'value' => '42',
        'is_pinned' => true,
    ]);
    Attribute::factory()->create([
        'entity_id' => $character->entity->id,
        'name' => 'Unpinned Attr',
        'value' => '99',
        'is_pinned' => false,
    ]);
    Relation::factory()->create([
        'campaign_id' => 1,
        'owner_id' => $character->entity->id,
        'target_id' => $targetCharacter->entity->id,
        'relation' => 'Ally',
        'is_pinned' => true,
    ]);

    $previewWidget = CampaignDashboardWidget::factory()->create([
        'campaign_id' => 1,
        'widget' => Widget::Preview,
        'entity_id' => $character->entity->id,
        'config' => ['attributes' => '1', 'relations' => '1'],
    ]);

    $iframeWidget = CampaignDashboardWidget::factory()->create([
        'campaign_id' => 1,
        'widget' => Widget::Preview,
        'entity_id' => $targetCharacter->entity->id,
        'config' => ['full' => '2'],
    ]);

    $calendarWidget = CampaignDashboardWidget::factory()->create([
        'campaign_id' => 1,
        'widget' => Widget::Calendar,
        'entity_id' => $calendar->entity->id,
    ]);

    $headerWidget = CampaignDashboardWidget::factory()->create([
        'campaign_id' => 1,
        'widget' => Widget::Header,
        'target_type' => $character->entity->getMorphClass(),
        'target_id' => $character->entity->id,
        'config' => ['text' => 'Linked Header'],
    ]);

    $widgets = $this->get('/w/test-campaign')
        ->assertSuccessful()
        ->viewData('widgets')
        ->keyBy('id');

    $loadedPreview = $widgets->get($previewWidget->id);
    expect($loadedPreview->entity->relationLoaded('status'))->toBeTrue()
        ->and($loadedPreview->entity->relationLoaded('mentions'))->toBeTrue()
        ->and($loadedPreview->entity->relationLoaded('pinnedAttributes'))->toBeTrue()
        ->and($loadedPreview->entity->pinnedAttributes)->toHaveCount(1)
        ->and($loadedPreview->entity->relationLoaded('pinnedRelations'))->toBeTrue()
        ->and($loadedPreview->entity->pinnedRelations)->toHaveCount(1);

    $loadedIframe = $widgets->get($iframeWidget->id);
    expect($loadedIframe->entity->relationLoaded('mentions'))->toBeFalse();

    $loadedCalendar = $widgets->get($calendarWidget->id);
    expect($loadedCalendar->entity->relationLoaded('mentions'))->toBeFalse();

    $loadedHeader = $widgets->get($headerWidget->id);
    expect($loadedHeader->relationLoaded('target'))->toBeTrue()
        ->and($loadedHeader->target->relationLoaded('entityType'))->toBeTrue();
});

it('picks a random entity without ORDER BY RAND and handles empty results', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    $widget = CampaignDashboardWidget::factory()->create([
        'campaign_id' => 1,
        'widget' => Widget::Random,
        'entity_type_id' => EntityTypeCode::Character->id(),
    ]);

    expect($widget->randomEntity())->toBeNull();

    Livewire::test(RandomEntity::class, ['campaign' => $campaign, 'widget' => $widget])
        ->assertSet('entity', null)
        ->assertSee(__('Nothing to show'));

    $character = Character::factory()->create(['campaign_id' => 1]);
    $picked = $widget->fresh()->randomEntity();
    expect($picked)->not->toBeNull()
        ->and($picked->id)->toBe($character->entity->id)
        ->and($picked->relationLoaded('status'))->toBeTrue();

    Livewire::test(RandomEntity::class, ['campaign' => $campaign, 'widget' => $widget->fresh()])
        ->assertSet('entity.id', $character->entity->id)
        ->assertSee($character->name);
});

it('renders gallery carousel as a blade component without livewire', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    $widget = CampaignDashboardWidget::factory()->create([
        'campaign_id' => 1,
        'widget' => Widget::Gallery,
        'config' => [],
    ]);

    $this->blade('<x-widgets.gallery-carousel :campaign="$campaign" :widget="$widget" />', [
        'campaign' => $campaign,
        'widget' => $widget,
    ])->assertSee(__('Nothing to show'))
        ->assertDontSee('wire:snapshot');
});

it('preloads gallery folders on dashboard setup without N+1 queries', function () {
    $this->asUser()->withCampaign();

    $folders = Image::factory()->count(3)->create([
        'campaign_id' => 1,
        'is_folder' => true,
        'name' => 'Gallery Folder',
    ]);

    foreach ($folders as $folder) {
        CampaignDashboardWidget::factory()->create([
            'campaign_id' => 1,
            'widget' => Widget::Gallery,
            'config' => ['folder_id' => $folder->id],
        ]);
    }

    $widgets = $this->get(route('dashboard.setup', Campaign::findOrFail(1)))
        ->assertSuccessful()
        ->assertSee('Gallery Folder')
        ->viewData('widgets');

    foreach ($widgets as $widget) {
        expect($widget->relationLoaded('galleryFolder'))->toBeTrue();
    }
});
