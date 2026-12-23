<?php

use App\Facades\ImportIdMapper;
use App\Models\AttributeTemplate;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\Entity;
use App\Models\EntityMention;
use App\Models\EntityType;
use App\Services\Campaign\Import\ImportIdMapper as IdMapper;
use App\Services\Campaign\Import\ImportMentions;
use App\Services\MarkdownMentionsService;
use App\Services\Mentions\SaveService;
use App\Services\MentionsService;

function makeCustomType(string $code, string $singular): EntityType
{
    $entityType = new EntityType([
        'code' => $code,
        'is_special' => true,
        'is_enabled' => true,
    ]);
    $entityType->campaign_id = 1;
    $entityType->singular = $singular;
    $entityType->plural = $singular . 's';
    $entityType->icon = 'fa-solid fa-star';
    $entityType->save();

    return $entityType;
}

function makeCustomEntity(EntityType $type, string $name): Entity
{
    $entity = new Entity([
        'campaign_id' => 1,
        'entity_id' => 0,
        'name' => $name,
    ]);
    $entity->type_id = $type->id;
    $entity->save();

    return $entity;
}

test('EntityMappingService creates mentions for underscores, hyphens, and digits while ignoring timestamps', function () {
    $this->asUser()->withCampaign()->withCharacters();

    $author = Character::find(1)->entity;
    $template = AttributeTemplate::factory()->create(['campaign_id' => 1, 'name' => 'Stat Block']);

    $underscoreEntity = makeCustomEntity(makeCustomType('my_category', 'My Category'), 'Underscore Target');
    $hyphenEntity = makeCustomEntity(makeCustomType('my-category', 'My-Category'), 'Hyphen Target');
    $digitEntity = makeCustomEntity(makeCustomType('tier-1', 'Tier 1'), 'Tier Target');
    $leadingDigitEntity = makeCustomEntity(makeCustomType('2nd-edition', '2nd Edition'), 'Edition Target');

    $author->entry = sprintf(
        '[attribute_template:%d] [my_category:%d] [my-category:%d] [tier-1:%d] [2nd-edition:%d] [12:30]',
        $template->entity->id,
        $underscoreEntity->id,
        $hyphenEntity->id,
        $digitEntity->id,
        $leadingDigitEntity->id
    );
    $author->save();

    foreach ([$template->entity, $underscoreEntity, $hyphenEntity, $digitEntity, $leadingDigitEntity] as $target) {
        expect(EntityMention::where('mentionable_id', $author->id)->where('target_id', $target->id)->exists())->toBeTrue();
    }

    expect(EntityMention::where('mentionable_id', $author->id)->count())->toBe(5);
});

test('MentionsService renders and parses for edit mentions with underscores, hyphens, and digits while leaving timestamps intact', function () {
    $this->asUser()->withCampaign()->withCharacters();
    $campaign = Campaign::findOrFail(1);
    $author = Character::find(1)->entity;
    $template = AttributeTemplate::factory()->create(['campaign_id' => 1, 'name' => 'Stat Block']);

    $underscoreEntity = makeCustomEntity(makeCustomType('my_category', 'My Category'), 'Underscore Target');
    $hyphenEntity = makeCustomEntity(makeCustomType('my-category', 'My-Category'), 'Hyphen Target');
    $digitEntity = makeCustomEntity(makeCustomType('tier-1', 'Tier 1'), 'Tier Target');

    $raw = sprintf(
        '<p>[attribute_template:%d] [my_category:%d] [my-category:%d] [tier-1:%d] at [12:30]</p>',
        $template->entity->id,
        $underscoreEntity->id,
        $hyphenEntity->id,
        $digitEntity->id
    );

    $rendered = app(MentionsService::class)->campaign($campaign)->mapText($raw);
    expect($rendered)
        ->toContain('Stat Block')
        ->toContain('Underscore Target')
        ->toContain('Hyphen Target')
        ->toContain('Tier Target')
        ->toContain('[12:30]')
        ->toContain('data-entity-type="attribute_template"')
        ->toContain('data-entity-type="my_category"')
        ->toContain('data-entity-type="my-category"')
        ->toContain('data-entity-type="tier-1"');

    $author->entry = $raw;
    $author->saveQuietly();

    $forEdit = app(MentionsService::class)->campaign($campaign)->parseForEdit($author);
    expect($forEdit)
        ->toContain('data-mention="[attribute_template:' . $template->entity->id . ']"')
        ->toContain('data-mention="[my_category:' . $underscoreEntity->id . ']"')
        ->toContain('data-mention="[my-category:' . $hyphenEntity->id . ']"')
        ->toContain('data-mention="[tier-1:' . $digitEntity->id . ']"')
        ->toContain('[12:30]');
});

test('SaveService normalizes mention anchors and creates new entities for underscores, hyphens, and digits', function () {
    $this->asUser()->withCampaign(['boost_count' => 4]);

    makeCustomType('my_category', 'My Category');
    makeCustomType('my-category', 'My-Category');
    makeCustomType('tier-1', 'Tier 1');

    $campaign = Campaign::findOrFail(1);

    $html = '<p>'
        . '<a href="#" class="mention" data-name="Stat Block" data-mention="[attribute_template:101|page:attributes]">Stat Block</a> '
        . '<a href="#" class="mention" data-name="Under" data-mention="[my_category:102]">Under</a> '
        . '<a href="#" class="mention" data-name="Hyphen" data-mention="[my-category:103]">Hyphen</a> '
        . '<a href="#" class="mention" data-name="Tier" data-mention="[tier-1:104]">Tier</a> '
        . '[new:my_category|Fresh Under] [new:my-category|Fresh Hyphen] [new:tier-1|Fresh Tier]'
        . '</p>';

    $saved = app(SaveService::class)
        ->campaign($campaign)
        ->user(auth()->user())
        ->text($html)
        ->save();

    expect($saved)
        ->toContain('[attribute_template:101]')
        ->toContain('[my_category:102]')
        ->toContain('[my-category:103]')
        ->toContain('[tier-1:104]');

    $freshUnder = Entity::where('campaign_id', 1)->where('name', 'Fresh Under')->first();
    $freshHyphen = Entity::where('campaign_id', 1)->where('name', 'Fresh Hyphen')->first();
    $freshTier = Entity::where('campaign_id', 1)->where('name', 'Fresh Tier')->first();

    expect($freshUnder)->not->toBeNull()
        ->and($freshHyphen)->not->toBeNull()
        ->and($freshTier)->not->toBeNull();

    expect($saved)
        ->toContain('[my_category:' . $freshUnder->id . ']')
        ->toContain('[my-category:' . $freshHyphen->id . ']')
        ->toContain('[tier-1:' . $freshTier->id . ']');
});

test('MarkdownMentionsService renders mentions with underscores, hyphens, and digits', function () {
    $this->asUser()->withCampaign()->withCharacters();
    $campaign = Campaign::findOrFail(1);
    $author = Character::find(1)->entity;
    $template = AttributeTemplate::factory()->create(['campaign_id' => 1, 'name' => 'Stat Block']);

    $underscoreEntity = makeCustomEntity(makeCustomType('my_category', 'My Category'), 'Underscore Target');
    $hyphenEntity = makeCustomEntity(makeCustomType('my-category', 'My-Category'), 'Hyphen Target');
    $digitEntity = makeCustomEntity(makeCustomType('tier-1', 'Tier 1'), 'Tier Target');

    $author->entry = sprintf(
        '[attribute_template:%d] [my_category:%d] [my-category:%d] [tier-1:%d] [12:30]',
        $template->entity->id,
        $underscoreEntity->id,
        $hyphenEntity->id,
        $digitEntity->id
    );
    $author->saveQuietly();

    $markdown = app(MarkdownMentionsService::class)
        ->campaign($campaign)
        ->user(auth()->user())
        ->single()
        ->parseForMarkdown($author);

    expect($markdown)
        ->toContain('Stat Block')
        ->toContain('Underscore Target')
        ->toContain('Hyphen Target')
        ->toContain('Tier Target')
        ->toContain('[12:30]');
});

test('ImportMentions remaps mentions with underscores, hyphens, and digits while leaving timestamps intact', function () {
    ImportIdMapper::swap(new IdMapper);
    ImportIdMapper::putEntity(10, 100);
    ImportIdMapper::putEntity(20, 200);
    ImportIdMapper::putEntity(30, 300);
    ImportIdMapper::putEntity(40, 400);

    $importer = new class
    {
        use ImportMentions;

        public function remap(string $text): ?string
        {
            return $this->mentions($text);
        }
    };

    $input = '[attribute_template:10] [my_category:20|Custom] [my-category:30] [tier-1:40|page:overview] [12:30]';
    $output = $importer->remap($input);

    expect($output)->toBe('[attribute_template:100] [my_category:200|Custom] [my-category:300] [tier-1:400|page:overview] [12:30]');
});
