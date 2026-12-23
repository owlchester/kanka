<?php

use App\Models\Campaign;
use App\Models\Character;
use App\Models\Post;
use App\Models\User;

beforeEach(function () {
    $this->asUser()->withCampaign();
    $this->campaign = Campaign::findOrFail(1);
    $this->character = Character::factory()->create([
        'campaign_id' => $this->campaign->id,
        'name' => 'Aria Silverwind',
    ]);
});

it('returns v2 format by default on search.live', function () {
    $response = $this->getJson(route('search.live', [
        'campaign' => $this->campaign,
        'q' => 'Aria',
    ]))->assertSuccessful();

    $response->assertJsonStructure([
        'entities' => [
            '*' => [
                'id',
                'name',
                'is_private',
                'image',
                'link',
                'type',
                'icon',
                'preview',
                'mention',
                'action',
                'aliases',
            ],
        ],
        'pages',
    ]);

    expect($response->json('entities'))->toHaveCount(1)
        ->and($response->json('entities.0.id'))->toBe($this->character->entity->id)
        ->and($response->json('entities.0.name'))->toBe('Aria Silverwind')
        ->and($response->json('entities.0.mention'))->toBe('[character:' . $this->character->entity->id . ']');
});

it('still accepts v2=true on search.live for backwards compatibility', function () {
    $response = $this->getJson(route('search.live', [
        'campaign' => $this->campaign,
        'q' => 'Aria',
        'v2' => 'true',
    ]))->assertSuccessful();

    expect($response->json('entities'))->toHaveCount(1)
        ->and($response->json('entities.0.id'))->toBe($this->character->entity->id);
});

it('returns legacy mention format and new entity options on search.legacy-mentions', function () {
    $response = $this->getJson(route('search.legacy-mentions', [
        'campaign' => $this->campaign,
        'q' => 'Aria',
    ]))->assertSuccessful();

    $results = collect($response->json());
    $entity = $results->firstWhere('id', $this->character->entity->id);

    expect($entity)->not->toBeNull()
        ->and($entity)->toHaveKeys([
            'id',
            'fullname',
            'image',
            'name',
            'type',
            'model_type',
            'url',
            'alias_id',
            'advanced_mention',
            'advanced_mention_alias',
        ])
        ->and($entity['fullname'])->toBe('Aria Silverwind')
        ->and($entity['model_type'])->toBe('character')
        ->and($results->where('new', true))->not->toBeEmpty()
        ->and($results->firstWhere('inject', '[new:character|Aria]'))->not->toBeNull();
});

it('includes entity posts on search.legacy-mentions when posts=1', function () {
    $post = Post::create([
        'entity_id' => $this->character->entity->id,
        'name' => 'Backstory',
        'entry' => 'Some backstory',
        'position' => 1,
        'created_by' => User::first()->id,
    ]);

    $response = $this->getJson(route('search.legacy-mentions', [
        'campaign' => $this->campaign,
        'q' => 'Aria',
        'posts' => 1,
    ]))->assertSuccessful();

    $results = collect($response->json());
    $postResult = $results->firstWhere('model_type', 'post');

    expect($postResult)->not->toBeNull()
        ->and($postResult['id'])->toBe($post->id)
        ->and($postResult['fullname'])->toBe('Backstory');
});
