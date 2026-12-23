<?php

use App\Enums\CampaignVisibility;
use App\Enums\Visibility;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\Entity;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;

beforeEach(function () {
    $this->asUser()->withCampaign(['visibility_id' => CampaignVisibility::public]);
    $this->campaign = Campaign::findOrFail(1);

    // Ranking uses MariaDB-only FIELD/RLIKE; exercise post search on SQLite without entity ranking.
    Entity::addGlobalScope('search-test-ordering', fn (Builder $query) => $query->reorder());
});

afterEach(function () {
    $scopes = Entity::getAllGlobalScopes();
    unset($scopes[Entity::class]['search-test-ordering']);
    Entity::setAllGlobalScopes($scopes);
});

it('searches posts across all campaign entities and prioritizes the current entity', function () {
    $currentEntity = Character::factory()->create(['campaign_id' => $this->campaign->id, 'name' => 'Current Hero'])->entity;
    $otherEntity = Character::factory()->create(['campaign_id' => $this->campaign->id, 'name' => 'Other NPC'])->entity;
    $archivedEntity = Character::factory()->create(['campaign_id' => $this->campaign->id, 'name' => 'Archived NPC'])->entity;
    $archivedEntity->archived_at = now();
    $archivedEntity->saveQuietly();

    $otherPost = Post::factory()->create(['entity_id' => $otherEntity->id, 'name' => 'Alpha Secret Note']);
    $currentPost = Post::factory()->create(['entity_id' => $currentEntity->id, 'name' => 'Zeta Secret Note']);
    $archivedPost = Post::factory()->create(['entity_id' => $archivedEntity->id, 'name' => 'Archived Secret Note']);

    $response = $this->getJson(route('search.mention', [
        'campaign' => $this->campaign,
        'entity' => $currentEntity->id,
        'q' => 'Secret Note',
    ]))->assertSuccessful();

    $posts = collect($response->json('posts'));

    expect($posts->pluck('id')->all())->toBe([$currentPost->id, $otherPost->id])
        ->and($posts->pluck('id'))->not->toContain($archivedPost->id);

    expect($posts->first())->toMatchArray([
        'type' => 'post',
        'id' => $currentPost->id,
        'name' => 'Zeta Secret Note',
        'entity_id' => $currentEntity->id,
        'entity_name' => 'Current Hero',
        'is_current_entity' => true,
        'inject' => "[post:{$currentPost->id}]",
    ]);
    expect($posts->first()['url'])->toContain('#post-' . $currentPost->id);

    expect($posts->last())->toMatchArray([
        'type' => 'post',
        'id' => $otherPost->id,
        'name' => 'Alpha Secret Note',
        'entity_id' => $otherEntity->id,
        'entity_name' => 'Other NPC',
        'is_current_entity' => false,
        'inject' => "[post:{$otherPost->id}]",
    ]);
});

it('excludes admin-only posts from mention search for players', function () {
    $entity = Character::factory()->create(['campaign_id' => $this->campaign->id, 'name' => 'Town'])->entity;
    $publicPost = Post::factory()->create(['entity_id' => $entity->id, 'name' => 'Public Lore', 'visibility_id' => Visibility::All]);
    $adminPost = Post::factory()->create(['entity_id' => $entity->id, 'name' => 'Admin Lore', 'visibility_id' => Visibility::Admin]);

    $this->asPlayer();

    $console = new ReflectionProperty(app(), 'isRunningInConsole');
    $console->setValue(app(), false);

    try {
        $response = $this->getJson(route('search.mention', [
            'campaign' => $this->campaign,
            'q' => 'Lore',
        ]))->assertSuccessful();

        $postIds = collect($response->json('posts'))->pluck('id')->all();

        expect($postIds)->toBe([$publicPost->id])
            ->and($postIds)->not->toContain($adminPost->id);
    } finally {
        $console->setValue(app(), true);
    }
});

it('loads post metadata for mention hydration', function () {
    $entity = Character::factory()->create(['campaign_id' => $this->campaign->id, 'name' => 'Aldric'])->entity;
    $post = Post::factory()->create(['entity_id' => $entity->id, 'name' => 'Backstory']);

    $response = $this->postJson(route('search.mention.load', ['campaign' => $this->campaign]), [
        'entities' => [],
        'posts' => [$post->id],
    ])->assertSuccessful();

    $loaded = collect($response->json())->firstWhere('id', $post->id);

    expect($loaded)->toMatchArray([
        'type' => 'post',
        'id' => $post->id,
        'name' => 'Backstory',
        'entity_id' => $entity->id,
        'entity_name' => 'Aldric',
        'inject' => "[post:{$post->id}]",
    ]);
    expect($loaded['url'])->toContain('#post-' . $post->id);
});
