<?php

use App\Enums\EntityTypeCode;
use App\Enums\Widget;
use App\Livewire\Widgets\EntityListing;
use App\Models\Campaign;
use App\Models\CampaignDashboardWidget;
use App\Models\Character;
use App\Models\Tag;
use App\Models\User;
use Dom\HTMLDocument;
use Livewire\Livewire;

beforeEach(function () {
    $this->asUser()->withCampaign(['boost_count' => 4]);
    $this->widget = CampaignDashboardWidget::factory()->create([
        'campaign_id' => 1,
        'widget' => Widget::Recent,
        'entity_type_id' => EntityTypeCode::Character->id(),
        'config' => ['order' => 'name_asc'],
    ]);
});

it('links the entire row and shows the last editor, time and visible tags in place of Example', function () {
    $editor = User::factory()->create(['name' => 'Jay']);
    $entity = Character::factory()->create(['campaign_id' => 1, 'name' => 'Nell Fox'])->entity;
    $entity->forceFill(['source' => 'onboarding', 'updated_by' => $editor->id, 'updated_at' => now()->subMinutes(5)])->saveQuietly();
    $entity->tags()->attach(Tag::factory()->create(['campaign_id' => 1, 'name' => 'Ranger', 'icon' => 'fa-solid fa-leaf']));
    $entity->tags()->attach(Tag::factory()->create(['campaign_id' => 1, 'name' => 'NPC']));
    $entity->tags()->attach(Tag::factory()->create(['campaign_id' => 1, 'name' => 'Ally']));

    $component = Livewire::test(EntityListing::class, ['campaign' => Campaign::findOrFail(1), 'widget' => $this->widget])
        ->assertSeeHtml('href="' . $entity->url() . '"')
        ->assertSeeInOrder(['Nell Fox', 'Jay', '5 minutes ago'])
        ->assertDontSee('Example');

    $document = HTMLDocument::createFromString($component->html(), LIBXML_NOERROR);
    $row = $document->querySelector('a[data-recent-entity]');
    expect($document->querySelectorAll('a'))->toHaveCount(1)
        ->and($row->querySelectorAll('.badge'))->toHaveCount(3)
        ->and($row->querySelector('[aria-label="Ranger"] .fa-leaf'))->not->toBeNull()
        ->and(trim($row->querySelector('[aria-label="NPC"]')->textContent))->toBe('N')
        ->and(trim($row->querySelector('[aria-label="Ally"]')->textContent))->toBe('A');
});

it('shows Example only for onboarding entities without visible tags, including after load more', function () {
    $example = Character::factory()->create(['campaign_id' => 1, 'name' => 'A starter'])->entity;
    $example->update(['source' => 'onboarding']);
    $example->tags()->attach(Tag::factory()->create(['campaign_id' => 1, 'name' => 'Spoilers', 'is_hidden' => true]));
    Character::factory()->create(['campaign_id' => 1, 'name' => 'B original'])->entity->update(['source' => 'onboarding_widget']);
    Character::factory()->count(8)->sequence(fn ($sequence) => ['name' => 'C ' . $sequence->index])->create(['campaign_id' => 1]);
    Character::factory()->create(['campaign_id' => 1, 'name' => 'Z starter'])->entity->update(['source' => 'onboarding']);

    $component = Livewire::test(EntityListing::class, ['campaign' => Campaign::findOrFail(1), 'widget' => $this->widget])
        ->assertSeeInOrder(['A starter', 'Example', 'B original'])
        ->assertDontSee('Spoilers')
        ->assertDontSee('Z starter');
    expect(substr_count($component->html(), 'Example'))->toBe(1);

    $component->call('loadEntities')
        ->assertSeeInOrder(['A starter', 'Example', 'B original', 'Z starter', 'Example'])
        ->assertDontSee('Spoilers');
    expect(substr_count($component->html(), 'Example'))->toBe(2);
});

it('keeps tag bubbles linked by default outside the row', function () {
    $campaign = Campaign::findOrFail(1);
    $tag = Tag::factory()->create(['campaign_id' => 1, 'name' => 'Mage']);

    $this->blade('<x-tags.bubble :tag="$tag" :campaign="$campaign" />', compact('tag', 'campaign'))
        ->assertSee('href="' . route('entities.show', [$campaign, $tag->entity]) . '"', false)
        ->assertSeeText('M');
});
