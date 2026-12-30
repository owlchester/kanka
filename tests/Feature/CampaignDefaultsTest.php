<?php

use App\Models\Campaign;
use App\Models\Character;
use App\Models\Family;
use App\Models\Location;

it('preserves custom sidebar settings when saving campaign defaults', function () {
    $this->asUser()->withCampaign([
        'ui_settings' => [
            'sidebar' => [
                'order' => ['characters' => null],
                'labels' => ['characters' => 'Heroes'],
            ],
        ],
    ]);

    $this->post(route('campaign-defaults-save', 'test-campaign'), [
        'ui_settings' => [
            'connections' => 1,
            'connections_mode' => 2,
            'post_collapsed' => 1,
            'descendants' => 1,
        ],
    ])
        ->assertRedirect(route('campaign-defaults', 'test-campaign'));

    $campaign = Campaign::firstOrFail()->refresh();

    expect($campaign->ui_settings)
        ->toMatchArray([
            'sidebar' => [
                'order' => ['characters' => null],
                'labels' => ['characters' => 'Heroes'],
            ],
            'connections' => 1,
            'connections_mode' => 2,
            'post_collapsed' => 1,
            'descendants' => 1,
        ]);
});

it('shows and saves kinship as the default entry relations view', function () {
    $this->asUser()->withCampaign();

    $this->get(route('campaign-defaults', 'test-campaign'))
        ->assertSuccessful()
        ->assertSee(__('campaigns/defaults.values.connections.kinship'));

    $this->post(route('campaign-defaults-save', 'test-campaign'), [
        'ui_settings' => [
            'connections' => 2,
        ],
    ])
        ->assertRedirect(route('campaign-defaults', 'test-campaign'));

    $campaign = Campaign::firstOrFail()->refresh();

    expect($campaign->ui_settings['connections'])->toBe(2)
        ->and($campaign->defaultConnectionView())->toBe('kinship')
        ->and($campaign->defaultToConnection())->toBeFalse();

    $this->post(route('campaign-defaults-save', 'test-campaign'), [
        'ui_settings' => [
            'connections' => 3,
        ],
    ])
        ->assertSessionHasErrors('ui_settings.connections');
});

it('uses kinship as the default relations view for characters and families on boosted campaigns', function () {
    $this->asUser()->withCampaign([
        'ui_settings' => [
            'connections' => 2,
        ],
    ]);

    $campaign = Campaign::firstOrFail();
    $campaign->forceFill(['boost_count' => 1])->save();

    $character = Character::factory()->create(['campaign_id' => $campaign->id])->entity;
    $family = Family::factory()->create(['campaign_id' => $campaign->id])->entity;
    $location = Location::factory()->create(['campaign_id' => $campaign->id])->entity;

    $this->get(route('entities.relations.index', [$campaign, $character]))
        ->assertSuccessful()
        ->assertSee('data-active-mode="kinship"', false)
        ->assertSee('mode="kinship"', false);

    $this->get(route('entities.relations.index', [$campaign, $family]))
        ->assertSuccessful()
        ->assertSee('data-active-mode="kinship"', false)
        ->assertSee('mode="kinship"', false);

    $this->get(route('entities.relations.index', [$campaign, $location]))
        ->assertSuccessful()
        ->assertSee('data-active-mode="map"', false);
});

it('falls back to table view on non-boosted campaigns when kinship is the campaign default', function () {
    $this->asUser()->withCampaign([
        'ui_settings' => [
            'connections' => 2,
        ],
    ]);

    $campaign = Campaign::firstOrFail();
    $character = Character::factory()->create(['campaign_id' => $campaign->id])->entity;

    $this->get(route('entities.relations.index', [$campaign, $character]))
        ->assertSuccessful()
        ->assertSee('data-active-mode="table"', false);
});
