<?php

use App\Enums\AttributeType;
use App\Enums\CampaignVisibility;
use App\Enums\Visibility;
use App\Http\Middleware\ReplicationSwitcher;
use App\Models\Attribute;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\Creature;
use App\Models\Event;
use App\Models\Item;
use App\Models\Post;
use App\Models\Tag;
use App\Models\Timeline;
use App\Models\TimelineElement;
use App\Models\TimelineEra;

beforeEach(function () {
    $this->asUser()->withCampaign();
});

function mobileReaderDocument(string $html): DOMXPath
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);

    return new DOMXPath($document);
}

it('retains server rendered stories posts and a single reference sidebar', function () {
    $character = Character::factory()->create([
        'campaign_id' => 1,
        'age' => 'Forty winters',
    ]);
    $entity = $character->entity;
    $entity->update(['entry' => '<h2>Early years</h2><p>A server rendered story.</p>']);
    $post = Post::factory()->create([
        'entity_id' => $entity->id,
        'name' => 'Travel journal',
        'entry' => '<p>A server rendered post.</p>',
        'visibility_id' => Visibility::All,
    ]);

    $response = $this->get(route('entities.show', [1, $entity]))
        ->assertSuccessful()
        ->assertSee('A server rendered story.')
        ->assertSee('A server rendered post.')
        ->assertSee('Forty winters');
    $document = mobileReaderDocument($response->getContent());

    expect($document->query('//*[@id="entity-entry-' . $entity->id . '"]')->length)->toBe(1)
        ->and($document->query('//*[@id="post-' . $post->id . '"]')->length)->toBe(1)
        ->and($document->query('//*[@id="entity-details-' . $entity->id . '"]')->length)->toBe(1)
        ->and($document->query('//*[@data-reader-details-content]//*[@id="sidebar-profile-elements"]')->length)->toBe(1)
        ->and($document->query('//*[@data-reader-details-content]//button[@aria-controls="sidebar-profile-elements"][@aria-expanded="true"]')->length)->toBe(1)
        ->and($document->query('//*[@data-reader-details-content]//*[contains(@class, "entity-history")]')->length)->toBe(1)
        ->and($document->query('//*[@id="sidebar-history"]')->length)->toBe(1)
        ->and($document->query('//nav[@id="sm-a"]//a[@href="#entity-details-' . $entity->id . '"]')->length)->toBe(1)
        ->and($document->query('//nav[@id="sm-a"]//select')->length)->toBe(0);

    $sections = $document->query('//*[@data-reader-details-content]/*');
    expect($sections->item(0)->getAttribute('class'))->toContain('entity-pins')
        ->and($sections->item(1)->getAttribute('class'))->toContain('sidebar-section-profile')
        ->and($sections->item(2)->getAttribute('class'))->toContain('entity-history');
});

it('renders entity header information inline without a disclosure', function () {
    $entity = Character::factory()->create(['campaign_id' => 1])->entity;
    $tag = Tag::factory()->create(['campaign_id' => 1, 'name' => 'Travel companions']);
    $entity->tags()->attach($tag->id);

    $response = $this->get(route('entities.show', [1, $entity]))
        ->assertSuccessful()
        ->assertDontSee('Tags and information');
    $document = mobileReaderDocument($response->getContent());

    $metadata = $document->query('//*[@class="entity-header-secondary"]');

    expect($metadata->length)->toBe(1)
        ->and($metadata->item(0)->textContent)->toContain('Travel companions')
        ->and($document->query('//*[@class="entity-header-secondary"]/ancestor-or-self::details')->length)->toBe(0);
});

it('uses existing destinations and preserves modal navigation in More', function () {
    $entity = Character::factory()->create(['campaign_id' => 1])->entity;

    $response = $this->get(route('entities.show', [1, $entity]))->assertSuccessful();
    $document = mobileReaderDocument($response->getContent());
    $campaign = Campaign::findOrFail(1);
    $story = route('entities.show', [$campaign, $entity]);
    $relations = route('entities.relations.index', [$campaign, $entity]);
    $permissions = route('entities.permissions', [$campaign, $entity]);

    expect($document->query('//nav[@id="sm-a"]/a[@href="' . $story . '"][@aria-current="page"]')->length)->toBe(1)
        ->and($document->query('//nav[@id="sm-a"]/a[@href="' . $relations . '"]')->length)->toBe(1)
        ->and($document->query('//nav[@id="sm-a"]//details//a[@href="' . $permissions . '"][@data-toggle="dialog"]')->length)->toBe(1);
});

it('keeps private attributes out of the mobile menu and reference content for readers', function () {
    $entity = Character::factory()->create(['campaign_id' => 1])->entity;
    $entity->update(['is_attributes_private' => true]);
    Attribute::create([
        'entity_id' => $entity->id,
        'name' => 'Hidden attribute',
        'value' => 'Secret reference value',
        'type_id' => AttributeType::Standard,
        'is_pinned' => true,
    ]);
    $this->asPlayer();

    $response = $this->get(route('entities.show', [1, $entity]))
        ->assertSuccessful()
        ->assertDontSee('Secret reference value');
    $document = mobileReaderDocument($response->getContent());

    expect($document->query('//nav[@id="sm-a"]//a[@href="' . route('entities.attributes', [Campaign::findOrFail(1), $entity]) . '"]')->length)->toBe(0)
        ->and($document->query('//nav[@id="sm-a"]//a[@href="' . route('entities.permissions', [Campaign::findOrFail(1), $entity]) . '"]')->length)->toBe(0);
});

it('retains attribute access in the menu and pins for administrators', function () {
    $entity = Character::factory()->create(['campaign_id' => 1])->entity;
    $entity->update(['is_attributes_private' => true]);
    Attribute::create([
        'entity_id' => $entity->id,
        'name' => 'Admin attribute',
        'value' => 'Admin reference value',
        'type_id' => AttributeType::Standard,
        'is_pinned' => true,
    ]);

    $response = $this->get(route('entities.show', [1, $entity]))
        ->assertSuccessful()
        ->assertSee('Admin reference value');
    $document = mobileReaderDocument($response->getContent());

    expect($document->query('//nav[@id="sm-a"]//a[@href="' . route('entities.attributes', [Campaign::findOrFail(1), $entity]) . '"]')->length)->toBe(1);
});

it('marks the current secondary destination without offering an unavailable details sidebar', function () {
    $entity = Character::factory()->create(['campaign_id' => 1])->entity;

    $response = $this->get(route('entities.attributes', [1, $entity]))->assertSuccessful();
    $document = mobileReaderDocument($response->getContent());

    expect($document->query('//nav[@id="sm-a"]//summary[@aria-current="true"]')->length)->toBe(1)
        ->and($document->query('//nav[@id="sm-a"]//a[@href="' . route('entities.attributes', [Campaign::findOrFail(1), $entity]) . '"][@aria-current="page"]')->length)->toBe(1)
        ->and($document->query('//*[@data-reader-details-link]')->length)->toBe(0);
});

it('omits mobile enhancements from the printable submenu', function () {
    $entity = Character::factory()->create(['campaign_id' => 1])->entity;

    $this->blade('<x-entities.submenu :entity="$entity" :campaign="$campaign" active="story" :printing="true" />', [
        'entity' => $entity,
        'campaign' => Campaign::findOrFail(1),
    ])->assertDontSee('js-entity-reader')
        ->assertDontSee('entity-mobile-navigation');
});

it('retains public attribute navigation for guests without exposing restricted posts', function () {
    $campaign = Campaign::findOrFail(1);
    $campaign->update(['visibility_id' => CampaignVisibility::public]);
    $entity = Character::factory()->create(['campaign_id' => 1])->entity;
    Post::factory()->create([
        'entity_id' => $entity->id,
        'name' => 'A public post',
        'visibility_id' => Visibility::All,
    ]);
    Post::factory()->create([
        'entity_id' => $entity->id,
        'name' => 'An admin only post',
        'visibility_id' => Visibility::Admin,
    ]);
    auth()->guard('api')->forgetUser();
    $this->withoutMiddleware(ReplicationSwitcher::class);

    $response = $this->get(route('entities.show', [$campaign, $entity]))
        ->assertSuccessful()
        ->assertSee('A public post')
        ->assertDontSee('An admin only post');
    $document = mobileReaderDocument($response->getContent());

    expect($document->query('//nav[@id="sm-a"]//a[@href="' . route('entities.attributes', [$campaign, $entity]) . '"]')->length)->toBe(1);
});

it('keeps the full reference profile in the printable entity page', function () {
    $entity = Character::factory()->create(['campaign_id' => 1, 'age' => 'Forty winters'])->entity;

    $this->get(route('entities.html-export', [1, $entity]))
        ->assertSuccessful()
        ->assertSee('Forty winters')
        ->assertDontSee('js-entity-reader')
        ->assertDontSee('entity-mobile-navigation');
});

it('retains reader navigation and entries on type specific story layouts', function (string $model) {
    $entity = $model::factory()->create(['campaign_id' => 1])->entity;
    $entity->update(['entry' => '<h2>Background</h2><p>A category specific story.</p>']);

    $response = $this->get(route('entities.show', [1, $entity]))
        ->assertSuccessful()
        ->assertSee('A category specific story.');
    $document = mobileReaderDocument($response->getContent());

    expect($document->query('//nav[@id="sm-a"]//*[@data-entity-id="' . $entity->id . '"]')->length)->toBe(1)
        ->and($document->query('//*[contains(@class, "entity-main-block")]//*[@id="entity-entry-' . $entity->id . '"]')->length)->toBe(1);
})->with([
    'items' => [Item::class],
    'creatures' => [Creature::class],
]);

it('renders timeline reader markers, era sibling lists, and element title and date spans in order', function () {
    $timeline = Timeline::factory()->create(['campaign_id' => 1]);
    $timeline->entity->update(['entry' => '<h2>Background</h2><p>Timeline intro.</p>']);

    $era1 = TimelineEra::factory()->create([
        'timeline_id' => $timeline->id,
        'name' => 'First Age',
        'abbreviation' => 'FA',
        'position' => 1,
        'is_collapsed' => true,
    ]);
    $era2 = TimelineEra::factory()->create([
        'timeline_id' => $timeline->id,
        'name' => 'Second Age',
        'abbreviation' => null,
        'position' => 2,
        'is_collapsed' => false,
    ]);

    $era3 = TimelineEra::factory()->create([
        'timeline_id' => $timeline->id,
        'name' => ' &nbsp; ',
        'abbreviation' => 'AE',
        'position' => 3,
        'is_collapsed' => false,
    ]);

    $event = Event::factory()->create([
        'campaign_id' => 1,
        'name' => 'Eclipse Festival',
        'date' => '12 FA',
    ]);
    $character = Character::factory()->create([
        'campaign_id' => 1,
        'name' => 'Original Character Name',
    ]);

    $el1 = TimelineElement::factory()->create([
        'timeline_id' => $timeline->id,
        'era_id' => $era1->id,
        'name' => 'Founding of the city',
        'date' => '42 FA',
        'is_collapsed' => true,
        'position' => 1,
    ]);
    $el2 = TimelineElement::factory()->create([
        'timeline_id' => $timeline->id,
        'era_id' => $era1->id,
        'entity_id' => $event->entity->id,
        'name' => '',
        'use_event_date' => true,
        'is_collapsed' => false,
        'position' => 2,
    ]);
    $el3 = TimelineElement::factory()->create([
        'timeline_id' => $timeline->id,
        'era_id' => $era2->id,
        'entity_id' => $character->entity->id,
        'name' => 'Custom battle name',
        'date' => '0',
        'is_collapsed' => false,
        'position' => 1,
    ]);
    TimelineElement::factory()->create([
        'timeline_id' => $timeline->id,
        'era_id' => $era3->id,
        'name' => 'Blank era item',
        'position' => 1,
    ]);

    $response = $this->get(route('entities.show', [1, $timeline->entity]))
        ->assertSuccessful()
        ->assertSee('Timeline intro.');
    $document = mobileReaderDocument($response->getContent());

    expect($document->query('//nav[@id="sm-a"]//*[contains(@class, "js-entity-reader")]')->length)->toBe(1)
        ->and($document->query('//nav[@id="sm-a"]//select')->length)->toBe(0)
        ->and($document->query('//*[contains(@class, "entity-main-block")][@data-reader-timeline][@data-reader-era-fallback="Era"][@data-reader-element-fallback="Timeline element"]')->length)->toBe(1);

    // Era 1 collapsed box precedes sibling list with matching aria-labelledby and separate title/abbr spans
    expect($document->query('//*[@id="era' . $era1->id . '"]/following-sibling::*[1][self::ul][@id="era-items-' . $era1->id . '"][@aria-labelledby="reader-era-name-' . $era1->id . '"][contains(@class, "hidden")]')->length)->toBe(1)
        ->and(trim(preg_replace('/\s+/', ' ', $document->query('//*[@id="reader-era-name-' . $era1->id . '"][@data-reader-era-name]')->item(0)->textContent)))->toBe('First Age (FA)')
        ->and(trim($document->query('//*[@id="reader-era-name-' . $era1->id . '"]//*[@data-reader-era-title]')->item(0)->textContent))->toBe('First Age')
        ->and(trim($document->query('//*[@id="reader-era-name-' . $era1->id . '"]//*[@data-reader-era-abbr]')->item(0)->textContent))->toBe('(FA)')
        ->and($document->query('//*[@id="era' . $era1->id . '"]//*[contains(@class, "element-toggle")][@data-target="#era-items-' . $era1->id . '"][contains(@class, "animate-collapsed")]')->length)->toBe(1);

    // Era 3 keeps sr-only Era fallback inside title span separate from abbreviation so both AX tree and JS get Era #id (AE)
    expect(trim($document->query('//*[@id="reader-era-name-' . $era3->id . '"]//*[@data-reader-era-title]')->item(0)->textContent))->toBe('Era #' . $era3->id)
        ->and($document->query('//*[@id="reader-era-name-' . $era3->id . '"]//*[@data-reader-era-title]/*[contains(@class, "sr-only")]')->length)->toBe(1)
        ->and(trim($document->query('//*[@id="reader-era-name-' . $era3->id . '"]//*[@data-reader-era-abbr]')->item(0)->textContent))->toBe('(AE)')
        ->and(trim(preg_replace('/\s+/', ' ', $document->query('//*[@id="reader-era-name-' . $era3->id . '"]')->item(0)->textContent)))->toBe('Era #' . $era3->id . ' (AE)')
        ->and($document->query('//ul[@id="era-items-' . $era3->id . '"][@aria-labelledby="reader-era-name-' . $era3->id . '"]')->length)->toBe(1);

    // Direct li children in Era 1 stay ordered
    $era1Items = $document->query('//ul[@id="era-items-' . $era1->id . '"]/li');
    expect($era1Items->length)->toBe(2)
        ->and($era1Items->item(0)->getAttribute('id'))->toBe('timeline-element-' . $el1->id)
        ->and($era1Items->item(1)->getAttribute('id'))->toBe('timeline-element-' . $el2->id);

    // Element 1 collapsed state, title, date, aria-labelledby, and copy-mention fragments
    expect($document->query('//li[@id="timeline-element-' . $el1->id . '"][@aria-labelledby="reader-element-title-' . $el1->id . '"]')->length)->toBe(1)
        ->and(trim($document->query('//*[@id="reader-element-title-' . $el1->id . '"][@data-reader-element-title]')->item(0)->textContent))->toBe('Founding of the city')
        ->and(trim($document->query('//li[@id="timeline-element-' . $el1->id . '"]//*[@data-reader-element-date]')->item(0)->textContent))->toBe('42 FA')
        ->and($document->query('//*[@id="timeline-element-body-' . $el1->id . '"][contains(@class, "hidden")]')->length)->toBe(1)
        ->and($document->query('//li[@id="timeline-element-' . $el1->id . '"]//*[contains(@class, "element-toggle")][@data-target="#timeline-element-body-' . $el1->id . '"][contains(@class, "animate-collapsed")]')->length)->toBe(1)
        ->and($document->query('//li[@id="timeline-element-' . $el1->id . '"]//*[@data-clipboard="[timeline:' . $timeline->entity->id . '|anchor:timeline-element-' . $el1->id . ']"]')->length)->toBe(1);

    // Element 2 falls back to linked event name, retains link href, and uses event date
    expect(trim($document->query('//*[@id="reader-element-title-' . $el2->id . '"][@data-reader-element-title]')->item(0)->textContent))->toBe('Eclipse Festival')
        ->and($document->query('//*[@id="reader-element-title-' . $el2->id . '"]//a[@href="' . $event->entity->url('show') . '"]')->length)->toBe(1)
        ->and(trim($document->query('//li[@id="timeline-element-' . $el2->id . '"]//*[@data-reader-element-date]')->item(0)->textContent))->toBe('12 FA');

    // Element 3 keeps custom slot title, retains link href, and preserves zero date
    expect(trim($document->query('//*[@id="reader-element-title-' . $el3->id . '"][@data-reader-element-title]')->item(0)->textContent))->toBe('Custom battle name')
        ->and($document->query('//*[@id="reader-element-title-' . $el3->id . '"]//a[@href="' . $character->entity->url('show') . '"]')->length)->toBe(1)
        ->and(trim($document->query('//li[@id="timeline-element-' . $el3->id . '"]//*[@data-reader-element-date]')->item(0)->textContent))->toBe('0');
});

it('omits ACL-inaccessible and orphaned linked timeline elements from rendered markup', function () {
    $timeline = Timeline::factory()->create(['campaign_id' => 1]);
    $era = TimelineEra::factory()->create(['timeline_id' => $timeline->id, 'name' => 'Visible Era']);

    $publicCharacter = Character::factory()->create(['campaign_id' => 1, 'name' => 'Public Hero']);
    $privateCharacter = Character::factory()->create(['campaign_id' => 1, 'name' => 'Hidden Villain', 'is_private' => true]);
    $orphanedCharacter = Character::factory()->create(['campaign_id' => 1, 'name' => 'Orphaned Character']);
    $orphanedEntityId = $orphanedCharacter->entity->id;

    $visible = TimelineElement::factory()->create([
        'timeline_id' => $timeline->id,
        'era_id' => $era->id,
        'entity_id' => $publicCharacter->entity->id,
        'name' => 'Public Hero Event',
        'position' => 1,
    ]);
    TimelineElement::factory()->create([
        'timeline_id' => $timeline->id,
        'era_id' => $era->id,
        'entity_id' => $privateCharacter->entity->id,
        'name' => 'Secret link label',
        'date' => '99 Secret',
        'position' => 2,
    ]);
    TimelineElement::factory()->create([
        'timeline_id' => $timeline->id,
        'era_id' => $era->id,
        'entity_id' => $orphanedEntityId,
        'name' => 'Orphaned element',
        'position' => 3,
    ]);
    $orphanedCharacter->delete();

    $this->asPlayer();

    $response = $this->get(route('entities.show', [1, $timeline->entity]))
        ->assertSuccessful()
        ->assertSee('Public Hero Event')
        ->assertDontSee('Secret link label')
        ->assertDontSee('99 Secret')
        ->assertDontSee('Orphaned element');
    $document = mobileReaderDocument($response->getContent());

    expect($document->query('//li[starts-with(@id, "timeline-element-")]')->length)->toBe(1)
        ->and($document->query('//li[@id="timeline-element-' . $visible->id . '"]')->length)->toBe(1);
});

it('omits timeline reader markers on non-timeline stories and omits reader from timeline print exports', function () {
    $character = Character::factory()->create(['campaign_id' => 1])->entity;
    $characterResponse = $this->get(route('entities.show', [1, $character]))->assertSuccessful();
    $characterDocument = mobileReaderDocument($characterResponse->getContent());

    expect($characterDocument->query('//*[@data-reader-timeline]')->length)->toBe(0)
        ->and($characterDocument->query('//*[@data-reader-era-name]')->length)->toBe(0)
        ->and($characterDocument->query('//*[@data-reader-element-title]')->length)->toBe(0);

    $timeline = Timeline::factory()->create(['campaign_id' => 1]);
    $era = TimelineEra::factory()->create(['timeline_id' => $timeline->id, 'name' => 'Printed Era']);
    TimelineElement::factory()->create(['timeline_id' => $timeline->id, 'era_id' => $era->id, 'name' => 'Printed Event']);

    $this->get(route('entities.html-export', [1, $timeline->entity]))
        ->assertSuccessful()
        ->assertSee('Printed Era')
        ->assertSee('Printed Event')
        ->assertDontSee('js-entity-reader')
        ->assertDontSee('entity-mobile-navigation');
});
