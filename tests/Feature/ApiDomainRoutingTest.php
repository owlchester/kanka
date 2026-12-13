<?php

use App\Facades\Domain;
use App\Http\Middleware\ReplicationSwitcher;
use App\Models\Campaign;
use App\Providers\RouteServiceProvider;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->withoutMiddleware(ReplicationSwitcher::class);
});

it('serves API routes under the /api prefix when api_use_prefix is enabled', function () {
    $this->asUser()->withCampaign();

    $this->get('/api/health')->assertSuccessful();

    $this->getJson('/api/1.0/campaigns/1/characters')->assertSuccessful();
    expect(Domain::isApi())->toBeTrue();
});

it('serves API routes only on the API subdomain and compiles routes cleanly when api_use_prefix is disabled', function () {
    $this->asUser()->withCampaign()->withCharacters();
    $campaign = Campaign::firstOrFail();
    $entity = $campaign->entities()->firstOrFail();

    config([
        'domains.api_use_prefix' => false,
        'domains.api' => 'api.kanka.test',
        'domains.app' => 'app.kanka.test',
        'app.url' => 'https://app.kanka.test',
    ]);

    $router = app('router');
    $originalRoutes = $router->getRoutes();
    $freshRoutes = new RouteCollection;

    try {
        $router->setRoutes($freshRoutes);
        app()->getProvider(RouteServiceProvider::class)->map();
        $freshRoutes->refreshNameLookups();
        $freshRoutes->refreshActionLookups();
        Route::setRoutes($freshRoutes);

        foreach ($freshRoutes as $route) {
            $route->prepareForSerialization();
        }
        $compiled = $freshRoutes->compile();
        expect($compiled)->toHaveKeys(['compiled', 'attributes']);

        $this->get('http://api.kanka.test/health')->assertSuccessful();
        $this->getJson('http://api.kanka.test/1.0/campaigns/1/characters')->assertSuccessful();

        expect(route('entities.show', [$campaign, $entity]))
            ->toStartWith('https://app.kanka.test/w/')
            ->and(route('api.campaigns.characters.index', $campaign))
            ->toStartWith('http://api.kanka.test/1.0/campaigns/');

        $this->get('http://app.kanka.test/api/health')->assertNotFound();
        $this->getJson('http://app.kanka.test/api/1.0/campaigns/1/characters')->assertNotFound();
        $this->get('http://api.kanka.test/w/' . $campaign->getRouteKey())->assertNotFound();
    } finally {
        $router->setRoutes($originalRoutes);
        Route::setRoutes($originalRoutes);
    }
});
