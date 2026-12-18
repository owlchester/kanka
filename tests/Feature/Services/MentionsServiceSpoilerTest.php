<?php

use App\Facades\Mentions;
use App\Models\Character;
use App\Services\Entity\MarkdownExportService;
use App\Services\Entity\TooltipService;

test('MentionsService renders inline pipe spoilers and mentions inside spoilers', function () {
    $this->asUser()->withCampaign();

    $character = Character::factory()->create([
        'campaign_id' => 1,
        'name' => 'Aeloria',
    ]);

    $rendered = Mentions::mapText(sprintf('<p>Secret: ||[character:%d] is the traitor||</p>', $character->entity->id));

    expect($rendered)
        ->toContain('<span class="spoiler">')
        ->toContain('class="entity-mention"')
        ->toContain('Aeloria')
        ->toContain('is the traitor</span>');
});

test('TooltipService and Entity::mappedPreview strip spoilers', function () {
    $this->asUser()->withCampaign();

    $character = Character::factory()->create([
        'campaign_id' => 1,
        'name' => 'Aeloria',
    ]);
    $character->entity->update([
        'entry' => '<p>Known mage. <span class="spoiler">Actually a lich.</span> ||Also a dragon.||</p>',
    ]);

    $tooltip = app(TooltipService::class)
        ->campaign($character->campaign)
        ->entity($character->entity)
        ->tooltip();

    $preview = $character->entity->mappedPreview($character->campaign);

    expect($tooltip)
        ->toContain('Known mage.')
        ->not->toContain('Actually a lich')
        ->not->toContain('Also a dragon');

    expect($preview)
        ->toContain('Known mage.')
        ->not->toContain('Actually a lich')
        ->not->toContain('Also a dragon');
});

test('MarkdownExportService exports spoiler spans as pipe syntax', function () {
    $this->asUser()->withCampaign();

    $character = Character::factory()->create([
        'campaign_id' => 1,
        'name' => 'Aeloria',
    ]);
    $character->entity->update([
        'entry' => '<p>Known mage. <span class="spoiler">Actually a lich.</span></p>',
    ]);

    $markdown = app(MarkdownExportService::class)
        ->campaign($character->campaign)
        ->entity($character->entity)
        ->module('characters')
        ->single(true)
        ->markdown();

    expect($markdown)->toContain('Known mage. ||Actually a lich.||');
});
