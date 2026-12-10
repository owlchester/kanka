<?php

use App\Models\Campaign;
use App\Models\Character;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    config([
        'ads.provider' => 'nitro',
        'ads.nitro.enabled' => true,
        'ads.nitro.tags.video' => 'ads-nitro-video',
        'ads.nitro.tags.leaderboard' => 'ads-nitro-leaderboard',
        'ads.nitro.tags.siderail_right' => 'yes',
        'ads.nitro.tags.siderail_left' => 'yes',
    ]);
});

it('renders improved ad placements and rail unit on dashboard and campaign overview for eligible users', function () {
    $this->withoutVite()->asUser()->withCampaign();
    $user = auth()->user();
    $user->forceFill(['created_at' => now()->subDays(2)])->saveQuietly();
    $campaign = Campaign::firstOrFail();

    foreach ([route('dashboard', $campaign), route('overview', $campaign)] as $url) {
        $this->get($url)
            ->assertSuccessful()
            ->assertSee('ad-nitro-rail-right')
            ->assertSee('"format": "rail"', false)
            ->assertSee('"mediaQuery": "(min-width: 768px)"', false)
            ->assertSee('"mediaQuery": "(min-width: 1025px)"', false)
            ->assertSee('"refreshVisibleOnly": true', false);
    }
});

it('omits ad placements and rail unit on boosted campaigns and for subscribers', function () {
    $this->withoutVite()->asUser()->withCampaign(['boost_count' => 1]);
    $user = auth()->user();
    $user->forceFill(['created_at' => now()->subDays(2)])->saveQuietly();
    $campaign = Campaign::firstOrFail();

    $this->get(route('dashboard', $campaign))
        ->assertSuccessful()
        ->assertDontSee('ad-nitro-rail-right')
        ->assertDontSee('ad-nitro-leaderboard')
        ->assertDontSee('ad-nitro-video');

    // Non-boosted campaign, but subscribed user (on trial)
    $campaign->forceFill(['boost_count' => 0])->saveQuietly();
    $user->forceFill(['trial_ends_at' => now()->addDays(7)])->saveQuietly();
    Cache::flush();

    $this->get(route('dashboard', $campaign))
        ->assertSuccessful()
        ->assertDontSee('ad-nitro-rail-right')
        ->assertDontSee('ad-nitro-leaderboard')
        ->assertDontSee('ad-nitro-video');
});

it('enables entity listing ads with frequency 10 for eligible users on non-boosted campaigns', function () {
    $this->withoutVite()->asUser()->withCampaign()->withCharacters();
    $user = auth()->user();
    $user->forceFill(['created_at' => now()->subDays(2)])->saveQuietly();
    $campaign = Campaign::firstOrFail();
    $entityType = Character::firstOrFail()->entity->entityType;

    $this->getJson(route('entities.index-api', [$campaign, $entityType]))
        ->assertSuccessful()
        ->assertJsonPath('ads.enabled', true)
        ->assertJsonPath('ads.frequency', 10)
        ->assertJsonPath('i18n.advertisement', __('misc.ads.label'));

    $campaign->forceFill(['boost_count' => 1])->saveQuietly();

    $this->getJson(route('entities.index-api', [$campaign, $entityType]))
        ->assertSuccessful()
        ->assertJsonPath('ads.enabled', false)
        ->assertJsonPath('ads.frequency', 10);
});

it('renders top leaderboard ad on entity subpages for eligible users', function () {
    $this->withoutVite()->asUser()->withCampaign()->withCharacters();
    $user = auth()->user();
    $user->forceFill(['created_at' => now()->subDays(2)])->saveQuietly();
    $campaign = Campaign::firstOrFail();
    $entity = Character::firstOrFail()->entity;

    $response = $this->get(route('entities.relations.index', [$campaign, $entity]))
        ->assertSuccessful()
        ->assertSee('ad-nitro-leaderboard')
        ->assertSee('"mediaQuery": "(min-width: 768px)"', false)
        ->assertSee(__('misc.ads.member'));

    $content = $response->getContent();
    expect(collect(__('misc.ads.prompts'))->contains(fn (string $prompt) => str_contains($content, $prompt)))->toBeTrue();
});
