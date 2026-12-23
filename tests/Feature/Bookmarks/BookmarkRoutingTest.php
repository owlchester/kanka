<?php

use App\Enums\EntityTypeCode;
use App\Models\Bookmark;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\EntityType;
use App\Models\Organisation;
use App\Models\Tag;
use App\Services\Bookmarks\RoutingService;

it('builds properly separated query parameters for filtered list bookmarks', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $entityType = EntityType::findOrFail(EntityTypeCode::Character->id());

    $bookmark = Bookmark::factory()->create([
        'campaign_id' => $campaign->id,
        'entity_type_id' => $entityType->id,
        'filters' => 'm=&tags[]=8',
        'options' => ['is_nested' => '1'],
    ]);

    $url = app(RoutingService::class)
        ->campaign($campaign)
        ->bookmark($bookmark)
        ->url();

    expect($url)
        ->not->toContain('%3D')
        ->not->toContain('%26');

    $query = parse_url($url, PHP_URL_QUERY);
    parse_str((string) $query, $params);

    expect($params)->toMatchArray([
        'm' => '',
        'tags' => ['8'],
        '_clean' => 'true',
        '_from' => 'bookmark',
        'bookmark' => (string) $bookmark->id,
        'n' => '1',
    ]);
});

it('handles unfiltered list bookmarks and leading query separators', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $entityType = EntityType::findOrFail(EntityTypeCode::Character->id());

    $unfiltered = Bookmark::factory()->create([
        'campaign_id' => $campaign->id,
        'entity_type_id' => $entityType->id,
        'filters' => null,
    ]);

    $unfilteredUrl = app(RoutingService::class)
        ->campaign($campaign)
        ->bookmark($unfiltered)
        ->url();

    expect($unfilteredUrl)
        ->not->toContain('?&')
        ->not->toContain('%3D')
        ->not->toContain('%26');

    parse_str((string) parse_url($unfilteredUrl, PHP_URL_QUERY), $unfilteredParams);
    expect($unfilteredParams)->toBe([
        '_clean' => 'true',
        '_from' => 'bookmark',
        'bookmark' => (string) $unfiltered->id,
    ]);

    $leadingSeparator = Bookmark::factory()->create([
        'campaign_id' => $campaign->id,
        'entity_type_id' => $entityType->id,
        'filters' => '?type=NPC',
    ]);

    $leadingUrl = app(RoutingService::class)
        ->campaign($campaign)
        ->bookmark($leadingSeparator)
        ->url();

    expect($leadingUrl)
        ->not->toContain('%3D')
        ->not->toContain('%26');

    parse_str((string) parse_url($leadingUrl, PHP_URL_QUERY), $leadingParams);
    expect($leadingParams)->toMatchArray([
        'type' => 'NPC',
        '_clean' => 'true',
        '_from' => 'bookmark',
        'bookmark' => (string) $leadingSeparator->id,
    ]);
});

it('parses subview_filter into separate query parameters for entity subview bookmarks', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $organisation = Organisation::factory()->create(['campaign_id' => $campaign->id]);

    $bookmark = Bookmark::factory()->create([
        'campaign_id' => $campaign->id,
        'entity_id' => $organisation->entity->id,
        'menu' => 'all-members',
        'options' => ['subview_filter' => 'k=name&s=desc'],
    ]);

    $service = app(RoutingService::class)
        ->campaign($campaign)
        ->bookmark($bookmark);

    $params = $service->getRouteParams(false);
    expect($params)->toHaveKey('all_members', 1)
        ->toHaveKey('bookmark', $bookmark->id)
        ->toHaveKey('k', 'name')
        ->toHaveKey('s', 'desc');

    $url = $service->url();
    expect($url)
        ->not->toContain('%3D')
        ->not->toContain('%26');

    parse_str((string) parse_url($url, PHP_URL_QUERY), $queryParams);
    expect($queryParams)->toMatchArray([
        'all_members' => '1',
        'bookmark' => (string) $bookmark->id,
        'k' => 'name',
        's' => 'desc',
    ]);
});

it('applies bookmark tag filters end-to-end when visiting the generated bookmark url', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);
    $entityType = EntityType::findOrFail(EntityTypeCode::Character->id());

    $matchingCharacter = Character::factory()->create([
        'campaign_id' => $campaign->id,
        'name' => 'Tagged Hero',
    ]);
    $otherCharacter = Character::factory()->create([
        'campaign_id' => $campaign->id,
        'name' => 'Untagged NPC',
    ]);

    $tag = Tag::factory()->create(['campaign_id' => $campaign->id]);
    $matchingCharacter->entity->tags()->attach($tag->id);

    $bookmark = Bookmark::factory()->create([
        'campaign_id' => $campaign->id,
        'entity_type_id' => $entityType->id,
        'filters' => 'm=&tags[]=' . $tag->id,
    ]);

    $url = app(RoutingService::class)
        ->campaign($campaign)
        ->bookmark($bookmark)
        ->url();

    $this->get($url)->assertOk();

    $apiUrl = route('entities.index-api', [$campaign, $entityType]) . '?' . parse_url($url, PHP_URL_QUERY);

    $response = $this->getJson($apiUrl)->assertOk();

    expect($response->json('filters.count'))->toBe(1);
    expect($response->json('entities.data'))->toHaveCount(1);
    expect($response->json('entities.data.0.id'))->toBe($matchingCharacter->entity->id);
    expect($response->json('filters.urls.clear'))
        ->toBe(route('entities.index', [$campaign, $entityType, 'reset-filter' => true]))
        ->not->toContain('_from')
        ->not->toContain('bookmark');
});
