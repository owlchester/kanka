<?php

use App\Enums\EntityTypeCode;
use App\Models\Campaign;
use App\Models\Character;
use App\Models\Image;

it('keeps search-list backwards-compatible without a page parameter', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    for ($i = 1; $i <= 30; $i++) {
        Character::factory()->create([
            'campaign_id' => $campaign->id,
            'name' => sprintf('Elf %02d', $i),
        ]);
    }

    $response = $this->getJson(route('search-list', [$campaign, EntityTypeCode::Character->id(), 'q' => 'Elf']))
        ->assertOk();

    $data = $response->json();
    expect($data)->toBeArray()->toHaveCount(10);
    expect($data[0])->toHaveKeys(['id', 'entity_id', 'name', 'text']);
});

it('paginates search-list results when page is requested', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    for ($i = 1; $i <= 30; $i++) {
        Character::factory()->create([
            'campaign_id' => $campaign->id,
            'name' => sprintf('Elf %02d', $i),
        ]);
    }
    Character::factory()->create([
        'campaign_id' => $campaign->id,
        'name' => 'Dwarf Guard',
    ]);

    $page1 = $this->getJson(route('search-list', [$campaign, EntityTypeCode::Character->id(), 'q' => 'Elf', 'page' => 1]))
        ->assertOk()
        ->assertJsonPath('pagination.page', 1)
        ->assertJsonPath('pagination.per_page', 15)
        ->assertJsonPath('pagination.total', 30)
        ->assertJsonPath('pagination.more', true)
        ->json();

    expect($page1['results'])->toHaveCount(15);

    $page2 = $this->getJson(route('search-list', [$campaign, EntityTypeCode::Character->id(), 'q' => 'Elf', 'page' => 2]))
        ->assertOk()
        ->assertJsonPath('pagination.page', 2)
        ->assertJsonPath('pagination.per_page', 15)
        ->assertJsonPath('pagination.total', 30)
        ->assertJsonPath('pagination.more', false)
        ->json();

    expect($page2['results'])->toHaveCount(15);

    $idsPage1 = collect($page1['results'])->pluck('id')->all();
    $idsPage2 = collect($page2['results'])->pluck('id')->all();
    expect(array_intersect($idsPage1, $idsPage2))->toBeEmpty();
});

it('paginates relation entity lookups when page is requested', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    for ($i = 1; $i <= 20; $i++) {
        Character::factory()->create([
            'campaign_id' => $campaign->id,
            'name' => sprintf('Wood Elf %02d', $i),
        ]);
    }

    $page1 = $this->getJson(route('search.entities-with-relations', [$campaign, 'q' => 'Elf', 'page' => 1]))
        ->assertOk()
        ->assertJsonPath('pagination.page', 1)
        ->assertJsonPath('pagination.per_page', 15)
        ->assertJsonPath('pagination.total', 20)
        ->assertJsonPath('pagination.more', true)
        ->json();

    expect($page1['results'])->toHaveCount(15);

    $page2 = $this->getJson(route('search.entities-with-relations', [$campaign, 'q' => 'Elf', 'page' => 2]))
        ->assertOk()
        ->assertJsonPath('pagination.page', 2)
        ->assertJsonPath('pagination.per_page', 15)
        ->assertJsonPath('pagination.total', 20)
        ->assertJsonPath('pagination.more', false)
        ->json();

    expect($page2['results'])->toHaveCount(5);

    $idsPage1 = collect($page1['results'])->pluck('id')->all();
    $idsPage2 = collect($page2['results'])->pluck('id')->all();
    expect(array_intersect($idsPage1, $idsPage2))->toBeEmpty();
});

it('paginates images.find when page is requested while preserving legacy output without page', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    for ($i = 1; $i <= 18; $i++) {
        Image::factory()->create([
            'campaign_id' => $campaign->id,
            'name' => sprintf('Elf Portrait %02d', $i),
            'ext' => 'png',
        ]);
    }

    $legacy = $this->getJson(route('images.find', [$campaign, 'q' => 'Elf']))
        ->assertOk()
        ->json();
    expect($legacy)->toHaveCount(10);

    $page1 = $this->getJson(route('images.find', [$campaign, 'q' => 'Elf', 'page' => 1]))
        ->assertOk()
        ->assertJsonPath('pagination.total', 18)
        ->assertJsonPath('pagination.more', true)
        ->json();
    expect($page1['results'])->toHaveCount(15);

    $page2 = $this->getJson(route('images.find', [$campaign, 'q' => 'Elf', 'page' => 2]))
        ->assertOk()
        ->assertJsonPath('pagination.total', 18)
        ->assertJsonPath('pagination.more', false)
        ->json();
    expect($page2['results'])->toHaveCount(3);
});

it('paginates search.templates when page is requested', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    for ($i = 1; $i <= 17; $i++) {
        $character = Character::factory()->create([
            'campaign_id' => $campaign->id,
            'name' => sprintf('Elf Template %02d', $i),
        ]);
        $character->entity->update(['is_template' => true]);
    }

    $page1 = $this->getJson(route('search.templates', [$campaign, EntityTypeCode::Character->id(), 'q' => 'Elf', 'page' => 1]))
        ->assertOk()
        ->assertJsonPath('pagination.total', 17)
        ->assertJsonPath('pagination.more', true)
        ->json();

    expect($page1['results'])->toHaveCount(15);

    $page2 = $this->getJson(route('search.templates', [$campaign, EntityTypeCode::Character->id(), 'q' => 'Elf', 'page' => 2]))
        ->assertOk()
        ->assertJsonPath('pagination.total', 17)
        ->assertJsonPath('pagination.more', false)
        ->json();

    expect($page2['results'])->toHaveCount(2);
});

it('returns empty results for non-entity types on search-list and search.templates', function (string $routeName) {
    $this->asUser()->withCampaign();
    $campaign = Campaign::findOrFail(1);

    $this->getJson(route($routeName, [$campaign, EntityTypeCode::Bookmark->id()]))
        ->assertOk()
        ->assertExactJson([]);

    $this->getJson(route($routeName, [$campaign, EntityTypeCode::Bookmark->id(), 'page' => 1]))
        ->assertOk()
        ->assertExactJson([
            'results' => [],
            'pagination' => [
                'page' => 1,
                'per_page' => 15,
                'total' => 0,
                'more' => false,
            ],
        ]);
})->with([
    'search-list' => 'search-list',
    'search.templates' => 'search.templates',
]);
