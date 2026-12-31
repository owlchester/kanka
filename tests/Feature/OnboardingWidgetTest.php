<?php

use App\Enums\Visibility;
use App\Enums\Widget;
use App\Facades\Images;
use App\Livewire\Widgets\EntityListing;
use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\CampaignEvent;
use App\Models\Entity;
use App\Models\User;
use App\Services\ImagesService;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

beforeEach(function () {
    $this->asUser()->withCampaign();
});

it('saves writing and resumes the same entry without repeating setup', function (string $intent, string $type, string $preset) {
    $payload = [
        'intent' => $intent,
        'type' => $type,
        'name' => 'The Stranger',
        'entry' => "A first line.\nA second line with <b>literal text</b>.",
    ];
    $url = route('campaign.onboarding.quick-create', 1);
    $this->postJson($url, $payload)->assertSuccessful()->assertJsonPath('name', 'The Stranger');
    $this->postJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('name');

    $entity = Entity::where('source', 'onboarding_widget')->sole();
    expect($entity->entry)->toContain('A first line.', 'A second line', '&lt;b&gt;')->not->toContain('<b>')
        ->and($entity->entityType->code)->toBe($type)
        ->and(CampaignEvent::where('event', 'onboarding_completed')->count())->toBe(1)
        ->and(Campaign::find(1)->settings['onboarding'])->toBe($intent);

    $campaign = Campaign::findOrFail(1);
    $postUrl = route('entities.posts.create', [$campaign, $entity]);
    $this->getJson(route('campaign.onboarding.widget.state', 1))
        ->assertOk()
        ->assertJsonPath('entry.id', $entity->id)
        ->assertJsonPath('entry.image', null)
        ->assertJsonPath('entry.returning', false)
        ->assertJsonPath('entry.post', $postUrl . '?' . $preset . '=1')
        ->assertJsonPath('entry.edit', route('entities.edit', [$campaign, $entity]));
    $this->travel(1)->day();
    $this->getJson(route('campaign.onboarding.widget.state', 1))
        ->assertOk()->assertJsonPath('entry.returning', true);
})->with([
    ['campaign', 'character', 'secret'],
    ['worldbuilding', 'location', 'legend'],
    ['story', 'character', 'backstory'],
]);

it('prefills the article on the original entry with the campaign visibility', function (string $intent, string $type, string $title) {
    $this->postJson(route('campaign.onboarding.quick-create', 1), [
        'intent' => $intent, 'type' => $type, 'name' => 'Ash',
    ])->assertOk();
    $url = $this->getJson(route('campaign.onboarding.widget.state', 1))->assertOk()->json('entry.post');
    $campaign = Campaign::findOrFail(1);
    $campaign->update(['settings' => [...$campaign->settings, 'default_visibility' => 'members']]);
    $entry = Entity::where('source', 'onboarding_widget')->sole();

    $this->get($url)->assertOk()
        ->assertSee(route('entities.posts.store', [$campaign, $entry]))
        ->assertSeeHtml('value="' . $title . '"')
        ->assertSeeHtml('name="visibility_id" value="' . Visibility::Member->value . '"');
})->with([
    ['worldbuilding', 'location', 'Local legend'],
    ['story', 'character', 'Backstory'],
]);

it('opens a private secret draft only when requested and preserves user changes', function () {
    $this->postJson(route('campaign.onboarding.quick-create', 1), [
        'intent' => 'campaign', 'type' => 'character', 'name' => 'Nell Fox',
    ])->assertOk();
    $url = $this->getJson(route('campaign.onboarding.widget.state', 1))->json('entry.post');
    $this->get($url)->assertOk()
        ->assertSeeHtml('value="Secret"')
        ->assertSeeHtml('name="visibility_id" value="' . Visibility::Self->value . '"');

    $this->get(str_replace('?secret=1', '', $url))->assertOk()
        ->assertDontSeeHtml('value="Secret"')
        ->assertSeeHtml('name="visibility_id" value="' . Campaign::find(1)->defaultVisibility()->value . '"');

    $this->withSession(['_old_input' => ['name' => 'Revised title', 'visibility_id' => Visibility::Admin->value]])
        ->get($url)->assertOk()
        ->assertSeeHtml('value="Revised title"')
        ->assertSeeHtml('name="visibility_id" value="' . Visibility::Admin->value . '"');
});

it('checks writing, intent, and image before configuring the campaign', function () {
    $this->postJson(route('campaign.onboarding.quick-create', 1), [
        'intent' => 'story',
        'type' => 'location',
        'entry' => ['invalid'],
        'entry_image' => UploadedFile::fake()->create('test.txt', 1, 'text/plain'),
    ])->assertUnprocessable()->assertJsonValidationErrors(['type', 'name', 'entry', 'entry_image']);

    expect(CampaignEvent::where('event', 'onboarding_completed')->exists())->toBeFalse()
        ->and(Entity::where('source', 'onboarding_widget')->exists())->toBeFalse();
});

it('links an optional portrait in the gallery without changing the campaign image', function () {
    $campaign = Campaign::findOrFail(1);
    $campaign->update(['image' => 'campaigns/original.png']);
    // Resolve the observer's request-bound service during the upload, after fixture setup.
    Images::clearResolvedInstance('images');
    app()->forgetInstance(ImagesService::class);
    $this->postJson(route('campaign.onboarding.quick-create', 1), [
        'intent' => 'story',
        'type' => 'character',
        'name' => 'Mara',
        'entry_image' => UploadedFile::fake()->image('portrait.png'),
    ])->assertOk();

    $entity = Entity::where('source', 'onboarding_widget')->sole();
    expect($entity->image->campaign_id)->toBe(1);
    expect($campaign->fresh()->image)->toBe('campaigns/original.png');
    $this->getJson(route('campaign.onboarding.widget.state', $campaign))
        ->assertOk()
        ->assertJsonPath('entry.image', $entity->image->getUrl(256, 256));
});

it('displays the saved entry in the existing Recent Changes list and respects private defaults', function () {
    $campaign = Campaign::findOrFail(1);
    $campaign->update(['entity_visibility' => true]);
    $recent = CampaignDashboardWidget::create(['campaign_id' => 1, 'widget' => Widget::Recent, 'position' => 4]);
    $this->postJson(route('campaign.onboarding.quick-create', $campaign), [
        'intent' => 'campaign', 'type' => 'character', 'name' => 'Nell Fox',
    ])->assertOk();

    $entry = Entity::where('source', 'onboarding_widget')->sole();
    expect((bool) $entry->is_private)->toBeTrue();
    Livewire::test(EntityListing::class, ['campaign' => $campaign, 'widget' => $recent->fresh()])
        ->assertSee('Nell Fox')
        ->assertSeeHtml('data-recent-entity="' . $entry->id . '"');
    expect($recent->fresh()->position)->toEqual(4);
});

it('denies members without campaign management rights', function () {
    $member = User::factory()->create();
    $campaign = Campaign::findOrFail(1);
    $campaign->members()->create(['user_id' => $member->id]);
    $this->actingAs($member);
    $this->getJson(route('campaign.onboarding.widget.state', $campaign))->assertForbidden();
    $this->postJson(route('campaign.onboarding.quick-create', $campaign), [
        'intent' => 'campaign', 'type' => 'character', 'name' => 'Nell Fox',
    ])->assertForbidden();
});

it('resumes the first legacy child without confusing character and location IDs', function () {
    foreach (['character', 'location'] as $type) {
        $this->postJson(route('campaign.onboarding.quick-create', 1), [
            'type' => $type, 'name' => $type,
        ])->assertOk()->assertJsonPath('id', 1);
    }
    $this->postJson(route('campaign.onboarding.widget.progress', 1), [
        'intent' => 'worldbuilding', 'step' => 3, 'entity_id' => 1,
    ])->assertOk();
    $this->getJson(route('campaign.onboarding.widget.state', 1))
        ->assertOk()->assertJsonPath('entry.name', 'location');
});

it('never resolves an entry from another campaign', function () {
    $this->withCampaigns();
    $this->postJson(route('campaign.onboarding.quick-create', 1), [
        'intent' => 'story', 'type' => 'character', 'name' => 'Only in one',
    ])->assertOk();
    Campaign::find(2)->update(['settings' => Campaign::find(1)->settings]);
    $this->getJson(route('campaign.onboarding.widget.state', 2))
        ->assertOk()->assertJsonMissingPath('entry');
});

it('only dismisses the onboarding widget and preserves Recent Changes', function () {
    $widget = CampaignDashboardWidget::create(['campaign_id' => 1, 'widget' => Widget::Onboarding, 'position' => 0]);
    $recent = CampaignDashboardWidget::create(['campaign_id' => 1, 'widget' => Widget::Recent, 'position' => 1]);
    $url = route('campaign.onboarding.widget.dismiss', 1);
    $this->postJson($url, ['step' => 1, 'widget_id' => $recent->id])->assertNotFound();
    $this->postJson($url, ['step' => 1, 'widget_id' => $widget->id])->assertOk();
    $this->assertModelMissing($widget);
    $this->assertModelExists($recent);
});

it('renders the writing paths and existing widget without changing campaign settings', function () {
    $settings = Campaign::find(1)->settings;
    CampaignDashboardWidget::create(['campaign_id' => 1, 'widget' => Widget::Onboarding, 'position' => 0]);
    CampaignDashboardWidget::create(['campaign_id' => 1, 'widget' => Widget::Recent, 'position' => 1]);

    $this->get(route('dashboard', 1))
        ->assertOk()
        ->assertSee('Run a campaign')
        ->assertSee('Build a world')
        ->assertSee('Write a story')
        ->assertSee('Add secret')
        ->assertSee('Add local legend')
        ->assertSee('Add backstory')
        ->assertSee('widget-recent-list')
        ->assertSee('can-upload')
        ->assertSee(route('campaign.import', Campaign::find(1)));

    $this->getJson(route('campaign.onboarding.widget.state', 1))
        ->assertOk()->assertJsonPath('step', 1);
    expect(Campaign::find(1)->settings)->toBe($settings);
});
