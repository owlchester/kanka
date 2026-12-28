<?php

use App\Enums\CampaignDomainStatus;
use App\Enums\CampaignVisibility;
use App\Http\Middleware\ReplicationSwitcher;
use App\Models\Campaign;
use App\Models\CampaignDomain;
use App\Models\EntityType;
use App\Models\User;

beforeEach(function () {
    $this->withoutMiddleware(ReplicationSwitcher::class);
});

it('renders self-host-safe header and compact footer on custom domains when sso is disabled', function () {
    config([
        'auth.driver' => 'local',
        'app.url' => 'https://worldbuilder.example.org',
        'app.name' => 'MyRPGHost',
    ]);

    $this->asUser()->withCampaign([
        'slug' => 'polish-world',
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
        ->assertSee('Open in MyRPGHost', false)
        ->assertSee('https://worldbuilder.example.org/w/' . $campaign->slug, false)
        ->assertSee('Powered by MyRPGHost', false)
        ->assertSee('href="https://worldbuilder.example.org"', false)
        ->assertSee('language-select-modal', false)
        ->assertDontSee('Owlchester SNC', false)
        ->assertDontSee('/roadmap', false)
        ->assertDontSee('>Login<', false)
        ->assertDontSee('>Register<', false);

    $this->get('http://myworld.test/w/' . $campaign->slug . '/entities/' . $entity->id)
        ->assertSuccessful()
        ->assertSee('https://worldbuilder.example.org/w/' . $campaign->slug . '/entities/' . $entity->id, false);
});

it('sets canonical, og:site_name, og:url, and robots tags properly on custom domains and the main app', function () {
    config([
        'app.url' => 'https://worldbuilder.example.org',
        'app.name' => 'MyRPGHost',
        'app.site_name' => 'MyRPGHost',
    ]);

    $this->asUser()->withCampaign([
        'slug' => 'seo-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ])->withCharacters();

    $campaign = Campaign::first();
    $entity = $campaign->entities()->firstOrFail();

    $domain = CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => User::first()->id,
        'domain' => 'myworld.test',
    ]);

    $this->get('http://myworld.test/')
        ->assertSuccessful()
        ->assertSee('<meta property="og:site_name" content="' . e($campaign->name) . '" />', false)
        ->assertSee('<meta property="og:url" content="http://myworld.test" />', false)
        ->assertSee('<link rel="canonical" href="http://myworld.test" />', false)
        ->assertDontSee('<meta name="robots" content="noindex, nofollow" />', false);

    $this->get('http://myworld.test/w/' . $campaign->slug)
        ->assertSuccessful()
        ->assertSee('<link rel="canonical" href="http://myworld.test" />', false);

    $this->get('http://myworld.test/w/' . $campaign->slug . '/entities/' . $entity->id)
        ->assertSuccessful()
        ->assertSee('<link rel="canonical" href="http://myworld.test/w/' . $campaign->slug . '/entities/' . $entity->id . '" />', false);

    auth()->shouldUse('web');

    $this->get('https://worldbuilder.example.org/w/' . $campaign->slug)
        ->assertSuccessful()
        ->assertSee('<link rel="canonical" href="https://myworld.test" />', false);

    $this->get('https://worldbuilder.example.org/w/' . $campaign->slug . '/entities/' . $entity->id)
        ->assertSuccessful()
        ->assertSee('<link rel="canonical" href="https://myworld.test/w/' . $campaign->slug . '/entities/' . $entity->id . '" />', false);

    $this->actingAs(User::first())
        ->get('https://worldbuilder.example.org/w/' . $campaign->slug)
        ->assertSuccessful()
        ->assertSee('<link rel="canonical" href="https://worldbuilder.example.org/w/' . $campaign->slug . '" />', false);
    auth('web')->logout();

    $domain->update(['status' => CampaignDomainStatus::Suspended]);

    $this->get('https://worldbuilder.example.org/w/' . $campaign->slug)
        ->assertSuccessful()
        ->assertSee('<link rel="canonical" href="https://worldbuilder.example.org/w/' . $campaign->slug . '" />', false);

    $domain->update(['status' => CampaignDomainStatus::Active]);

    $this->get('https://worldbuilder.example.org/w/' . $campaign->slug)
        ->assertSuccessful()
        ->assertSee('<link rel="canonical" href="https://myworld.test" />', false);

    $campaign->update(['visibility_id' => CampaignVisibility::unlisted]);

    $this->get('http://myworld.test/')
        ->assertSuccessful()
        ->assertSee('<meta name="robots" content="noindex, nofollow" />', false);
});

it('suppresses third-party ads, analytics, and cookie consent on custom domains even during grace periods', function () {
    config([
        'tracking.ga' => 'G-TEST12345',
        'tracking.consent' => true,
        'ads.nitro.enabled' => true,
    ]);

    $this->asUser()->withCampaign([
        'slug' => 'adless-world',
        'boost_count' => 0,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $campaign = Campaign::first();

    CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => User::first()->id,
        'domain' => 'adless.test',
        'grace_ends_at' => now()->addDays(7),
    ]);

    $this->get('http://adless.test/')
        ->assertSuccessful()
        ->assertDontSee('googletagmanager.com', false)
        ->assertDontSee('nitropay.com', false)
        ->assertDontSee('data-cookie-consent-bar', false);
});

it('renders a neutral 404 inactive page without leaking campaign details', function (array $campaignOverrides, array $domainOverrides) {
    config([
        'app.url' => 'https://worldbuilder.example.org',
        'app.name' => 'MyRPGHost',
    ]);

    $this->asUser()->withCampaign(array_merge([
        'name' => 'Secret Campaign Name',
        'slug' => 'secret-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ], $campaignOverrides));

    $campaign = Campaign::first();

    CampaignDomain::factory()->active()->create(array_merge([
        'campaign_id' => $campaign->id,
        'user_id' => User::first()->id,
        'domain' => 'inactive.test',
    ], $domainOverrides));

    $response = $this->get('http://inactive.test/');

    $response->assertNotFound()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('<meta name="robots" content="noindex, nofollow" />', false)
        ->assertSee(__('campaigns/custom-domain.inactive.title'))
        ->assertSee(__('campaigns/custom-domain.inactive.dns_ok', ['app' => 'MyRPGHost']))
        ->assertSee('https://worldbuilder.example.org', false)
        ->assertSee('MyRPGHost', false)
        ->assertDontSee('Secret Campaign Name', false);

    if (($domainOverrides['status'] ?? null) === CampaignDomainStatus::Pending) {
        $response->assertSee(__('campaigns/custom-domain.inactive.pending_activation', ['app' => 'MyRPGHost']));
    } else {
        $response->assertSee(__('campaigns/custom-domain.inactive.not_active', ['app' => 'MyRPGHost']));
    }
})->with([
    'pending domain' => [[], ['status' => CampaignDomainStatus::Pending]],
    'suspended domain' => [[], ['status' => CampaignDomainStatus::Suspended]],
    'non-premium campaign' => [['boost_count' => 3], []],
]);

it('restricts default thumbnails to campaign members and hides it from non-member sidebars', function () {
    config(['limits.campaigns.premium' => true]);

    $this->asUser()->withCampaign([
        'slug' => 'thumb-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $campaign = Campaign::first();
    $member = User::first();
    $nonMember = User::factory()->create();

    CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $member->id,
        'domain' => 'thumb.test',
    ]);

    $this->get('http://thumb.test/')
        ->assertSuccessful()
        ->assertDontSee('/placeholder-images', false);

    $this->get('http://thumb.test/w/' . $campaign->slug . '/placeholder-images')
        ->assertRedirect();

    auth()->shouldUse('web');
    $this->get('http://localhost/w/' . $campaign->slug . '/placeholder-images')
        ->assertRedirect();

    $this->actingAs($nonMember)
        ->get('http://localhost/w/' . $campaign->slug . '/placeholder-images')
        ->assertForbidden();

    $this->actingAs($member)
        ->get('http://localhost/w/' . $campaign->slug . '/placeholder-images')
        ->assertSuccessful();
});

it('hides entity listing filters and the 100 per-page option on custom domains when sso is disabled', function () {
    config(['auth.driver' => 'local']);

    $this->asUser()->withCampaign([
        'slug' => 'grid-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ])->withCharacters();

    $campaign = Campaign::first();
    CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => User::first()->id,
        'domain' => 'grid.test',
    ]);

    $entityType = EntityType::where('code', 'character')->firstOrFail();

    $this->getJson('http://grid.test/w/' . $campaign->slug . '/t/' . $entityType->getRouteKey() . '/api')
        ->assertSuccessful()
        ->assertJsonPath('filters.enabled', false)
        ->assertJsonPath('perPageOptions', [15, 25, 45])
        ->assertJsonPath('subscriberPerPageOptions', [])
        ->assertJsonPath('urls.preferences', null)
        ->assertJsonPath('urls.preferencesReset', null);

    auth()->shouldUse('web');
    $this->getJson('http://localhost/w/' . $campaign->slug . '/t/' . $entityType->getRouteKey() . '/api')
        ->assertSuccessful()
        ->assertJsonPath('filters.enabled', true)
        ->assertJsonPath('perPageOptions', [15, 25, 45, 100])
        ->assertJsonPath('subscriberPerPageOptions', [100]);
});
