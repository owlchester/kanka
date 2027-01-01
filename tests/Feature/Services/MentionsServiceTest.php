<?php

use App\Enums\EntityAssetType;
use App\Facades\Attributes;
use App\Facades\Mentions;
use App\Models\Attribute;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\EntityAsset;
use App\Models\Map;
use App\Models\Note;
use App\Models\Post;
use App\Models\Tag;
use App\Services\MentionsService;
use Illuminate\Support\Facades\DB;

test('MentionsService renders entity, custom text, alias, page routes, params, anchor, tags, and icons', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    $character = Character::factory()->create([
        'campaign_id' => 1,
        'name' => 'Aeloria',
        'sex' => 'Female',
    ]);
    $entity = $character->entity;

    $tag = Tag::factory()->create(['campaign_id' => 1, 'name' => 'Mage']);
    $entity->tags()->attach($tag->id);

    $alias = EntityAsset::create([
        'type_id' => EntityAssetType::alias,
        'entity_id' => $entity->id,
        'name' => 'The Archmage',
    ]);

    $map = Map::factory()->create(['campaign_id' => 1, 'is_real' => true]);

    $text = sprintf(
        '[character:%d] [character:%d|Custom Name] [character:%d|alias:%d] [character:%d|page:inventory|params:tab=all|anchor:top] [character:%d|anchor:#post-42] [map:%d|page:explore] [icon:fa-solid fa-star]',
        $entity->id,
        $entity->id,
        $entity->id,
        $alias->id,
        $entity->id,
        $entity->id,
        $map->entity->id
    );

    $rendered = Mentions::mapText($text);

    expect($rendered)
        ->toContain('class="entity-mention"')
        ->toContain('data-entity-tags="id-' . $tag->id . ' ' . $tag->slug . '"')
        ->toContain('data-entity-type="character"')
        ->toContain('data-id="' . $entity->id . '"')
        ->toContain('>Aeloria</a>')
        ->toContain('>Custom Name</a>')
        ->toContain('>The Archmage</a>')
        ->toContain(route('entities.inventory', [$campaign, $entity->id, 'tab' => 'all']) . '#top')
        ->toContain(route('entities.show', [$campaign, $entity]) . '#post-42')
        ->not->toContain('##post-42')
        ->toContain(route('entities.map', [$campaign, $map->entity->id]))
        ->toContain('<i class="fa-solid fa-star" aria-hidden="true"></i>');
});

test('MentionsService handles missing and private entities according to campaign settings', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    $privateCharacter = Character::factory()->create([
        'campaign_id' => 1,
        'name' => 'Secret Agent',
        'is_private' => true,
    ]);
    $secondPrivateCharacter = Character::factory()->create([
        'campaign_id' => 1,
        'name' => 'Hidden Spy',
        'is_private' => true,
    ]);

    // Switch to a non-admin player who cannot view is_private entities
    $this->asPlayer();

    // When showPrivateEntityMentions is false (default)
    $renderedDefault = app(MentionsService::class)->campaign($campaign)->mapText(
        sprintf('[character:999999] [character:%d]', $privateCharacter->entity->id)
    );
    expect($renderedDefault)
        ->toContain('<i class="unknown-mention unknown-entity">' . __('crud.history.unknown') . '</i>')
        ->not->toContain('Secret Agent');

    // When campaign enables showing private entity mentions
    $campaign->settings = array_merge($campaign->settings ?? [], ['private_mention_visibility' => 1]);
    $campaign->save();

    $renderedPrivate = app(MentionsService::class)->campaign($campaign)->mapText(
        sprintf('[character:%d]', $secondPrivateCharacter->entity->id)
    );
    expect($renderedPrivate)
        ->toContain('<i class="unknown-mention unknown-entity" data-entity-type="character">Hidden Spy</i>');
});

test('MentionsService renders entity field mentions and guards nested field:entry loops', function () {
    $this->asUser()->withCampaign();

    $character = Character::factory()->create([
        'campaign_id' => 1,
        'name' => 'Kaelen',
        'sex' => 'Non-binary',
    ]);
    $entity = $character->entity;

    // Self-referential entry should not cause infinite recursion
    $entity->entry = '<p>Hello [character:' . $entity->id . '|field:entry]</p>';
    $entity->saveQuietly();

    $rendered = Mentions::mapText(sprintf(
        '[character:%d|field:gender] [character:%d|field:attributes] [character:%d|field:entry]',
        $entity->id,
        $entity->id,
        $entity->id
    ));

    expect($rendered)
        ->toContain('mention-field-sex')
        ->toContain('>Non-binary</a>')
        ->toContain('entity-attributes-render')
        ->toContain('mention-field-entry block')
        ->toContain('mention-entry-content')
        ->toContain('text-link');
});

test('MentionsService renders post mentions and transcluded posts', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    $note = Note::factory()->create(['campaign_id' => 1, 'name' => 'Lore Note']);
    $post = Post::factory()->create([
        'entity_id' => $note->entity->id,
        'name' => 'Chapter One',
        'entry' => '<p>Once upon a time</p>',
    ]);

    $rendered = Mentions::mapText(sprintf(
        '[post:%d] [post:%d|transclude] [post:999999]',
        $post->id,
        $post->id
    ));

    expect($rendered)
        ->toContain('href="' . route('entities.show', [$campaign, $note->entity]) . '#post-' . $post->id . '"')
        ->not->toContain('%23post-' . $post->id)
        ->toContain('>Chapter One</a>')
        ->toContain('mention-field-post block')
        ->toContain('mention-post-content')
        ->toContain('<p>Once upon a time</p>')
        ->toContain('<i class="unknown-mention unknown-entity">' . __('crud.history.unknown') . '</i>');
});

test('MentionsService renders attributes, fallbacks, and self-reference protection', function () {
    $this->asUser()->withCampaign();

    $note = Note::factory()->create(['campaign_id' => 1]);
    $attribute = Attribute::factory()->create([
        'entity_id' => $note->entity->id,
        'name' => 'Strength',
        'value' => '18',
    ]);

    $rendered = Mentions::mapText(sprintf(
        '{attribute:%d} {attribute:999999|Default Str} {attribute:999999}',
        $attribute->id
    ));

    expect($rendered)
        ->toContain('class="attribute attribute-mention" data-title="Strength" data-toggle="tooltip"')
        ->toContain('18')
        ->toContain('<i class="unknown-mention unknown-attribute">Default Str</i>')
        ->toContain('<i class="unknown-mention unknown-attribute">' . __('crud.history.unknown') . '</i>');

    $selfReferencing = Attribute::factory()->create([
        'entity_id' => $note->entity->id,
        'name' => 'LoopAttr',
        'type_id' => 0,
        'value' => 'temp',
    ]);
    $selfReferencing->value = $selfReferencing->mentionName();
    $selfReferencing->saveQuietly();

    expect(Mentions::mapAttribute($selfReferencing))
        ->toBe(Attributes::parse($selfReferencing))
        ->not->toContain('attribute-mention');
});

test('MentionsService singleton does not leak onlyName or isCopying flags across calls', function () {
    $this->asUser()->withCampaign();

    $character = Character::factory()->create(['campaign_id' => 1, 'name' => 'Lyra']);
    $mention = '[character:' . $character->entity->id . ']';

    $onlyNameResult = Mentions::onlyName()->mapText($mention);
    $normalResultAfterOnlyName = Mentions::mapText($mention);

    expect($onlyNameResult)->toBe('Lyra')
        ->and($normalResultAfterOnlyName)->toContain('class="entity-mention"');

    $copiedResult = Mentions::mapCopiedEntry($mention);
    $normalResultAfterCopy = Mentions::mapText($mention);

    expect($copiedResult)->toContain('class="external-mention text-link"')
        ->and($normalResultAfterCopy)->toContain('class="entity-mention"')
        ->not->toContain('external-mention');
});

test('MentionsService parseForEdit renders standard mentions, advanced mentions with alias, posts, icons, and attributes', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    $character = Character::factory()->create(['campaign_id' => 1, 'name' => 'Valen']);
    $alias = EntityAsset::create([
        'type_id' => EntityAssetType::alias,
        'entity_id' => $character->entity->id,
        'name' => 'Shadow',
    ]);
    $note = Note::factory()->create(['campaign_id' => 1, 'name' => 'Journal']);
    $post = Post::factory()->create([
        'entity_id' => $note->entity->id,
        'name' => 'Entry 1',
        'entry' => 'Text',
    ]);
    $attribute = Attribute::factory()->create([
        'entity_id' => $note->entity->id,
        'name' => 'AC',
        'value' => '15',
    ]);

    $note->entity->entry = sprintf(
        '[character:%d] [character:%d|alias:%d] [post:%d] [icon:fa-solid fa-shield] {attribute:%d}',
        $character->entity->id,
        $character->entity->id,
        $alias->id,
        $post->id,
        $attribute->id
    );
    $note->entity->saveQuietly();

    $forEdit = app(MentionsService::class)->campaign($campaign)->parseForEdit($note->entity);

    expect($forEdit)
        ->toContain('class="mention" data-name="Valen" data-mention="[character:' . $character->entity->id . ']"')
        ->toContain('<ins class="' . MentionsService::ADVANCED_MENTION_CLASS . '" data-name="Valen"></ins>')
        ->toContain('<ins class="' . MentionsService::ADVANCED_MENTION_CLASS . '" data-name="Shadow"></ins>')
        ->toContain('class="post-mention" data-name="Entry 1" data-mention="[post:' . $post->id . ']"')
        ->toContain('[icon:fa-solid fa-shield]')
        ->toContain('class="attribute attribute-mention" data-attribute="{attribute:' . $attribute->id . '}">{AC}</a>');
});

test('MentionsService batch preloads entities, posts, aliases, and attributes without N+1 queries', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    $characters = Character::factory()->count(10)->create(['campaign_id' => 1]);
    $note = Note::factory()->create(['campaign_id' => 1]);
    $posts = Post::factory()->count(6)->create(['entity_id' => $note->entity->id]);
    $attributes = Attribute::factory()->count(6)->create(['entity_id' => $note->entity->id]);

    $aliases = $characters->map(fn (Character $char, int $index) => EntityAsset::create([
        'type_id' => EntityAssetType::alias,
        'entity_id' => $char->entity->id,
        'name' => 'Alias ' . $index,
    ]));

    $parts = [];
    foreach ($characters as $index => $character) {
        $parts[] = sprintf('[character:%d|alias:%d]', $character->entity->id, $aliases[$index]->id);
    }
    foreach ($posts as $post) {
        $parts[] = sprintf('[post:%d]', $post->id);
    }
    foreach ($attributes as $attribute) {
        $parts[] = sprintf('{attribute:%d}', $attribute->id);
    }

    $text = implode(' ', $parts);

    $service = app(MentionsService::class)->campaign($campaign);

    DB::flushQueryLog();
    DB::enableQueryLog();

    $rendered = $service->mapText($text);

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    // 10 characters + 10 aliases + 6 posts + 6 attributes (32 models) should be batched in O(1) queries
    expect(count($queries))->toBeLessThanOrEqual(12)
        ->and($rendered)->toContain('Alias 0')
        ->and($rendered)->toContain('Alias 9');
});
