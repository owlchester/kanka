<?php

use App\Models\CampaignBoost;
use App\Models\CampaignStyle;
use App\Models\User;

it('POSTS a new campaign_style')
    ->asUser(true)
    ->withCampaign(['boost_count' => 4])
    ->postJson('/api/1.0/campaigns/1/campaign_styles', [
        'name' => fake()->name(),
        'content' => fake()->text(50),
        'is_enabled' => false,
        'is_theme' => false,
    ])
    ->assertStatus(201)
    ->assertJsonStructure([
        'data' => [
            'campaign_id',
            'name',
        ],
    ]);

it('GETS all campaign_styles')
    ->asUser(true)
    ->withCampaign(['boost_count' => 4])
    ->withCampaignStyles()
    ->get('/api/1.0/campaigns/1/campaign_styles')
    ->assertStatus(200)
    ->assertJsonStructure([
        'data' => [
            [
                'campaign_id',
                'name',
            ],
        ],
    ]);

it('GETS a specific campaign_style')
    ->asUser(true)
    ->withCampaign(['boost_count' => 4])
    ->withCampaignStyles()
    ->get('/api/1.0/campaigns/1/campaign_styles/1')
    ->assertStatus(200)
    ->assertJsonStructure([
        'data' => [
            'campaign_id',
            'name',
        ],
    ]);

it('UPDATES a valid campaign_style')
    ->asUser(true)
    ->withCampaign(['boost_count' => 4])
    ->withCampaignStyles()
    ->putJson('/api/1.0/campaigns/1/campaign_styles/1', ['name' => 'bob', 'content' => 'content', 'is_enabled' => true])
    ->assertStatus(200)
    ->assertJsonFragment(['name' => 'bob']);

it('DELETES a campaign_style')
    ->asUser(true)
    ->withCampaign(['boost_count' => 4])
    ->withCampaignStyles()
    ->delete('/api/1.0/campaigns/1/campaign_styles/1')
    ->assertStatus(204);

it('DELETES an invalid campaign_style')
    ->asUser(true)
    ->withCampaign(['boost_count' => 4])
    ->withCampaignStyles()
    ->delete('/api/1.0/campaigns/1/campaign_styles/100')
    ->assertStatus(404);

it('cant GET a campaign_style as a player')
    ->asUser(true)
    ->withCampaign(['boost_count' => 4])
    ->withCampaignStyles()
    ->asPlayer()
    ->get('/api/1.0/campaigns/1/campaign_styles/1')
    ->assertStatus(403);

it('GETS the campaign style editor without vendored CodeMirror assets')
    ->asUser()
    ->withCampaign(['boost_count' => 4])
    ->get('/w/1/campaign_styles/create')
    ->assertOk()
    ->assertSee('data-codemirror', false)
    ->assertDontSee('/vendor/codemirror');

it('has default campaign style limits configured in config/limits.php', function () {
    expect(config('limits.campaigns.styles.premium'))->toBe(45)
        ->and(config('limits.campaigns.styles.wyvern'))->toBe(100)
        ->and(config('limits.campaigns.styles.elemental'))->toBe(100);
});

it('shows current vs max styles on the index for Owlbear, Wyvern, and Elemental campaigns', function (string $pledge, int $expectedLimit) {
    $this->asUser()
        ->withCampaign(['boost_count' => 4])
        ->withCampaignStyles();

    auth()->user()->update(['pledge' => $pledge]);
    CampaignBoost::create([
        'campaign_id' => 1,
        'user_id' => auth()->id(),
    ]);

    $this->get(route('campaign_styles.index', 1))
        ->assertOk()
        ->assertSee(__('campaigns/styles.overview.title'))
        ->assertSee(__('campaigns/styles.overview.limited', ['amount' => 5, 'total' => $expectedLimit]));
})->with([
    'owlbear' => ['Owlbear', 45],
    'wyvern' => ['Wyvern', 100],
    'elemental' => ['Elemental', 100],
]);

it('allows Wyvern and Elemental campaigns to create styles beyond 45', function (string $pledge) {
    $this->asUser()
        ->withCampaign(['boost_count' => 4]);

    auth()->user()->update(['pledge' => $pledge]);
    CampaignBoost::create([
        'campaign_id' => 1,
        'user_id' => auth()->id(),
    ]);

    CampaignStyle::factory()->count(45)->create(['campaign_id' => 1]);

    $this->get(route('campaign_styles.create', 1))
        ->assertOk();
})->with([
    'wyvern' => ['Wyvern'],
    'elemental' => ['Elemental'],
]);

it('shows upgrade guidance to an Owlbear unlocker hitting the style limit', function () {
    $this->asUser()
        ->withCampaign(['boost_count' => 4]);

    auth()->user()->update(['pledge' => 'Owlbear']);
    CampaignBoost::create([
        'campaign_id' => 1,
        'user_id' => auth()->id(),
    ]);

    CampaignStyle::factory()->count(45)->create(['campaign_id' => 1]);

    $this->get(route('campaign_styles.index', 1))
        ->assertOk()
        ->assertSee(__('campaigns/styles.overview.limited', ['amount' => 45, 'total' => 45]))
        ->assertSee(__('campaigns/styles.errors.subscription_upgrade', ['max' => 45, 'upgrade' => 100]))
        ->assertSee(e(route('settings.subscription')), false)
        ->assertDontSee(e(route('campaign_styles.create', 'test-campaign')), false);

    $this->get(route('campaign_styles.create', 1))
        ->assertRedirect(route('campaign_styles.index', 'test-campaign'))
        ->assertSessionHas('error_raw', function (string $message) {
            return str_contains($message, __('campaigns/styles.errors.subscription_upgrade', ['max' => 45, 'upgrade' => 100]))
                && str_contains($message, e(route('settings.subscription')));
        });

    $this->post(route('campaign_styles.store', 1), [
        'name' => 'Extra style',
        'content' => 'body { color: red; }',
        'is_enabled' => true,
    ])
        ->assertRedirect(route('campaign_styles.index', 'test-campaign'))
        ->assertSessionHas('error_raw');

    expect(CampaignStyle::where('campaign_id', 1)->count())->toBe(45);
});

it('shows non-unlocker limit message without subscription link when Owlbear campaign hits the style limit', function () {
    $this->asUser()
        ->withCampaign(['boost_count' => 4]);

    $unlocker = User::factory()->create(['pledge' => 'Owlbear']);
    CampaignBoost::create([
        'campaign_id' => 1,
        'user_id' => $unlocker->id,
    ]);

    CampaignStyle::factory()->count(45)->create(['campaign_id' => 1]);

    $this->get(route('campaign_styles.index', 1))
        ->assertOk()
        ->assertSee(__('campaigns/styles.errors.subscription_limit', ['max' => 45, 'upgrade' => 100]))
        ->assertDontSee(__('campaigns/styles.errors.subscription_upgrade', ['max' => 45, 'upgrade' => 100]))
        ->assertDontSee(e(route('settings.subscription')), false);

    $this->get(route('campaign_styles.create', 1))
        ->assertRedirect(route('campaign_styles.index', 'test-campaign'))
        ->assertSessionHas('error', __('campaigns/styles.errors.subscription_limit', ['max' => 45, 'upgrade' => 100]));
});

it('shows max reached message without upgrade guidance when Wyvern or Elemental hits the max limit', function (string $pledge) {
    config([
        'limits.campaigns.styles.wyvern' => 2,
        'limits.campaigns.styles.elemental' => 2,
    ]);

    $this->asUser()
        ->withCampaign(['boost_count' => 4]);

    auth()->user()->update(['pledge' => $pledge]);
    CampaignBoost::create([
        'campaign_id' => 1,
        'user_id' => auth()->id(),
    ]);

    CampaignStyle::factory()->count(2)->create(['campaign_id' => 1]);

    $this->get(route('campaign_styles.index', 1))
        ->assertOk()
        ->assertSee(__('campaigns/styles.overview.limited', ['amount' => 2, 'total' => 2]))
        ->assertSee(__('campaigns/styles.errors.max_reached', ['max' => 2]))
        ->assertDontSee(e(route('settings.subscription')), false);

    $this->get(route('campaign_styles.create', 1))
        ->assertRedirect(route('campaign_styles.index', 'test-campaign'))
        ->assertSessionHas('error', __('campaigns/styles.errors.max_reached', ['max' => 2]));
})->with([
    'wyvern' => ['Wyvern'],
    'elemental' => ['Elemental'],
]);

it('rejects API style creation with 422 when an Owlbear campaign reaches the limit', function () {
    $this->asUser(true)
        ->withCampaign(['boost_count' => 4]);

    auth()->user()->update(['pledge' => 'Owlbear']);
    CampaignBoost::create([
        'campaign_id' => 1,
        'user_id' => auth()->id(),
    ]);

    CampaignStyle::factory()->count(45)->create(['campaign_id' => 1]);

    $this->postJson('/api/1.0/campaigns/1/campaign_styles', [
        'name' => 'Extra API style',
        'content' => 'body { color: red; }',
        'is_enabled' => true,
    ])
        ->assertStatus(422)
        ->assertJson([
            'error' => __('campaigns/styles.errors.subscription_upgrade', ['max' => 45, 'upgrade' => 100]),
        ]);

    expect(CampaignStyle::where('campaign_id', 1)->count())->toBe(45);
});

it('allows API style creation beyond 45 styles for Wyvern and Elemental campaigns', function (string $pledge) {
    $this->asUser(true)
        ->withCampaign(['boost_count' => 4]);

    auth()->user()->update(['pledge' => $pledge]);
    CampaignBoost::create([
        'campaign_id' => 1,
        'user_id' => auth()->id(),
    ]);

    CampaignStyle::factory()->count(45)->create(['campaign_id' => 1]);

    $this->postJson('/api/1.0/campaigns/1/campaign_styles', [
        'name' => 'Style 46',
        'content' => 'body { color: blue; }',
        'is_enabled' => true,
    ])
        ->assertStatus(201);
})->with([
    'wyvern' => ['Wyvern'],
    'elemental' => ['Elemental'],
]);

it('rejects API style creation with 422 when Wyvern or Elemental reaches its cap', function (string $pledge) {
    config([
        'limits.campaigns.styles.wyvern' => 2,
        'limits.campaigns.styles.elemental' => 2,
    ]);

    $this->asUser(true)
        ->withCampaign(['boost_count' => 4]);

    auth()->user()->update(['pledge' => $pledge]);
    CampaignBoost::create([
        'campaign_id' => 1,
        'user_id' => auth()->id(),
    ]);

    CampaignStyle::factory()->count(2)->create(['campaign_id' => 1]);

    $this->postJson('/api/1.0/campaigns/1/campaign_styles', [
        'name' => 'Over cap style',
        'content' => 'body { color: green; }',
        'is_enabled' => true,
    ])
        ->assertStatus(422)
        ->assertJson([
            'error' => __('campaigns/styles.errors.max_reached', ['max' => 2]),
        ]);
})->with([
    'wyvern' => ['Wyvern'],
    'elemental' => ['Elemental'],
]);
