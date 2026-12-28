<?php

use App\Enums\CampaignDomainStatus;
use App\Enums\CampaignVisibility;
use App\Facades\Domain;
use App\Http\Middleware\ReplicationSwitcher;
use App\Models\Campaign;
use App\Models\CampaignDomain;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->withoutMiddleware(ReplicationSwitcher::class);
});

it('serves an active public premium campaign on its custom domain root, dashboard, and entity pages', function () {
    $this->asUser()->withCampaign([
        'slug' => 'custom-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ])->withCharacters();

    $campaign = Campaign::first();
    $entity = $campaign->entities()->firstOrFail();
    CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => User::first()->id,
        'domain' => 'myworld.test',
    ]);

    $this->get('http://myworld.test/')
        ->assertSuccessful()
        ->assertSee($campaign->name, false);

    $this->get('http://myworld.test/w/' . $campaign->slug)
        ->assertSuccessful()
        ->assertSee($campaign->name, false);

    $this->get('http://myworld.test/w/' . $campaign->slug . '/entities/' . $entity->id)
        ->assertSuccessful();
});

it('serves an active unlisted premium campaign on its custom domain', function () {
    $this->asUser()->withCampaign([
        'slug' => 'unlisted-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::unlisted,
    ]);

    $campaign = Campaign::first();
    CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => User::first()->id,
        'domain' => 'unlisted.test',
    ]);

    $this->get('http://unlisted.test/')
        ->assertSuccessful()
        ->assertSee($campaign->name, false);
});

it('returns 404 for non-servable custom domains', function (array $campaignOverrides, array $domainOverrides) {
    $this->asUser()->withCampaign(array_merge([
        'slug' => 'non-servable',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ], $campaignOverrides));

    $campaign = Campaign::first();
    CampaignDomain::factory()->active()->create(array_merge([
        'campaign_id' => $campaign->id,
        'user_id' => User::first()->id,
        'domain' => 'blocked.test',
    ], $domainOverrides));

    $this->get('http://blocked.test/')->assertNotFound();
    $this->get('http://blocked.test/w/' . $campaign->slug)->assertNotFound();
})->with([
    'pending domain' => [[], ['status' => CampaignDomainStatus::Pending]],
    'suspended domain' => [[], ['status' => CampaignDomainStatus::Suspended]],
    'non-premium campaign' => [['boost_count' => 3], []],
]);

it('blocks access to other campaigns on a custom domain', function () {
    $this->asUser()->withCampaign([
        'slug' => 'primary-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $primary = Campaign::first();
    $other = Campaign::factory()->create([
        'slug' => 'other-public-world',
        'visibility_id' => CampaignVisibility::public,
    ]);

    CampaignDomain::factory()->active()->create([
        'campaign_id' => $primary->id,
        'user_id' => User::first()->id,
        'domain' => 'myworld.test',
    ]);

    $livewirePayload = [
        'components' => [
            ['snapshot' => '{}', 'updates' => [], 'calls' => []],
        ],
    ];

    $this->get('http://myworld.test/w/' . $other->slug)->assertNotFound();
    $this->post('http://myworld.test/livewire/update/' . $other->slug, $livewirePayload)->assertNotFound();
});

it('returns 404 for non-campaign routes on a custom domain', function (string $path) {
    $this->asUser()->withCampaign([
        'slug' => 'my-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $campaign = Campaign::first();
    CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => User::first()->id,
        'domain' => 'myworld.test',
    ]);

    $this->get('http://myworld.test' . $path)->assertNotFound();
})->with([
    'login' => ['/login'],
    'register' => ['/register'],
    'roadmap' => ['/roadmap'],
    'settings profile' => ['/settings/profile'],
    'api campaigns' => ['/api/1.0/campaigns'],
]);

it('enforces read-only methods while allowing livewire updates on custom domains when sso is disabled', function () {
    config(['auth.driver' => 'local']);

    $this->asUser()->withCampaign([
        'slug' => 'my-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $campaign = Campaign::first();
    CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => User::first()->id,
        'domain' => 'myworld.test',
    ]);

    $this->post('http://myworld.test/w/' . $campaign->slug . '/follow')->assertForbidden();
    $this->patch('http://myworld.test/w/' . $campaign->slug)->assertForbidden();
    $this->delete('http://myworld.test/w/' . $campaign->slug)->assertForbidden();

    $livewirePayload = [
        'components' => [
            ['snapshot' => '{}', 'updates' => [], 'calls' => []],
        ],
    ];

    $livewireResponse = $this->post('http://myworld.test/livewire/update/' . $campaign->slug, $livewirePayload);
    expect($livewireResponse->status())->not->toBeIn([403, 404]);
});

it('forces guest-only access on custom domains when sso is disabled and restores normal requests afterwards', function () {
    config(['auth.driver' => 'local']);

    $this->asUser()->withCampaign([
        'slug' => 'my-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $user = User::first();
    $campaign = Campaign::first();
    CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
        'domain' => 'myworld.test',
    ]);

    $this->actingAs($user)
        ->get('http://myworld.test/')
        ->assertSuccessful()
        ->assertSee('is-guest', false)
        ->assertDontSee('nav-switcher', false);

    $this->actingAs($user)
        ->get('http://localhost/w/' . $campaign->slug)
        ->assertSuccessful()
        ->assertSee('nav-switcher', false);
});

it('overrides session cookie domain for custom domain requests and restores it afterwards', function () {
    config(['session.domain' => '.kanka.io']);

    $this->asUser()->withCampaign([
        'slug' => 'my-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $campaign = Campaign::first();
    CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => User::first()->id,
        'domain' => 'myworld.test',
    ]);

    $response = $this->get('http://myworld.test/');
    $response->assertSuccessful();

    foreach ($response->headers->getCookies() as $cookie) {
        expect($cookie->getDomain())->toBeNull();
    }

    expect(config('session.domain'))->toBe('.kanka.io');
});

it('generates non-campaign links using app.url while keeping campaign and utility routes on the custom domain', function () {
    config([
        'app.url' => 'https://selfhosted.example.org',
        'app.name' => 'SelfHostRPG',
    ]);

    $this->asUser()->withCampaign([
        'slug' => 'my-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $campaign = Campaign::first();
    $domain = CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => User::first()->id,
        'domain' => 'myworld.test',
    ]);

    $this->get('http://myworld.test/')
        ->assertSuccessful()
        ->assertSee('https://selfhosted.example.org/w/' . $campaign->slug, false)
        ->assertSee('https://selfhosted.example.org', false)
        ->assertSee('http://myworld.test/w/' . $campaign->slug, false);

    Domain::setCustomDomain($domain, $campaign);
    try {
        expect(route('login'))->toBe('https://selfhosted.example.org/login')
            ->and(route('roadmap'))->toBe('https://selfhosted.example.org/roadmap')
            ->and(route('home'))->toBe('https://selfhosted.example.org');
    } finally {
        Domain::clearCustomDomain();
    }

    $this->get('http://myworld.test/_ccapi/country')->assertSuccessful();
    expect(route('cookieconsent.country'))->toBe('http://myworld.test/_ccapi/country');
});

it('invalidates the custom domain cache when status changes or the domain is deleted', function () {
    $this->asUser()->withCampaign([
        'slug' => 'cached-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $campaign = Campaign::first();
    $domain = CampaignDomain::factory()->pending()->create([
        'campaign_id' => $campaign->id,
        'user_id' => User::first()->id,
        'domain' => 'Cached.Test.',
    ]);

    expect($domain->domain)->toBe('cached.test');

    $this->get('http://cached.test/')->assertNotFound();

    $domain->update(['status' => CampaignDomainStatus::Active]);
    $this->get('http://cached.test/')->assertSuccessful();

    $domain->update(['status' => CampaignDomainStatus::Suspended]);
    $this->get('http://cached.test/')->assertNotFound();

    $domain->update(['status' => CampaignDomainStatus::Active]);
    $this->get('http://cached.test/')->assertSuccessful();

    $domain->delete();
    expect(Cache::has(CampaignDomain::cacheKey('cached.test')))->toBeFalse();
    $this->get('http://cached.test/')->assertRedirect();
});
