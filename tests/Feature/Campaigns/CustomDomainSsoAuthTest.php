<?php

use App\Enums\CampaignVisibility;
use App\Facades\UserCache;
use App\Http\Middleware\EnforceCustomDomain;
use App\Http\Middleware\ReplicationSwitcher;
use App\Http\Middleware\ResolveCustomDomain;
use App\Models\Campaign;
use App\Models\CampaignDomain;
use App\Models\Entity;
use App\Models\EntityType;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\Auth\DeviceService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    $this->withoutMiddleware(ReplicationSwitcher::class);

    config([
        'auth.driver' => 'sso',
        'auth.sso.url' => 'http://auth.kanka.test:8093',
        'auth.sso.internal_url' => 'http://auth.kanka.test:8093',
        'auth.sso.secret' => 'test-secret',
        'auth.sso.client' => 'kanka',
        'session.domain' => '.kanka.io',
        'session.same_site' => 'none',
    ]);
});

it('completes sso login and logout on a custom domain with host-bound, non-remembered lax cookies', function (): void {
    $this->asUser()->withCampaign([
        'slug' => 'sso-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);
    auth()->shouldUse('web');

    $user = User::first();
    $campaign = Campaign::first();
    $domain = CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
        'domain' => 'myworld.test',
    ]);

    // Guest header on custom domain shows Login (not Register) when SSO is enabled.
    $this->get('http://myworld.test/')
        ->assertSuccessful()
        ->assertSee('http://myworld.test/login', false)
        ->assertDontSee('http://myworld.test/register', false);

    // Initiate SSO login from custom domain with signed return_to.
    $loginUrl = URL::signedRoute('login', ['return_to' => '/w/' . $campaign->slug . '/characters']);
    $loginUrl = str_replace(config('app.url'), 'http://myworld.test', $loginUrl);

    $loginResponse = $this->get('http://myworld.test/login');
    $loginResponse->assertRedirect();

    $location = (string) $loginResponse->headers->get('Location');
    expect($location)->toStartWith('http://auth.kanka.test:8093/login?');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    expect($query['client'] ?? null)->toBe('custom_domain')
        ->and($query['return_to'] ?? null)->toBe('http://myworld.test/auth/callback')
        ->and($query['state'] ?? null)->not->toBeEmpty();

    $state = (string) $query['state'];

    // Exchange code on custom domain callback — even if auth returns remember=true, custom domains must NOT set remember_web_*.
    Http::fake([
        'http://auth.kanka.test:8093/api/sso/exchange' => Http::response([
            'user_id' => $user->id,
            'two_factor_verified' => true,
            'is_new_user' => false,
            'remember' => true,
            'authenticated_at' => now()->timestamp,
        ], 200),
    ]);

    $recallerName = auth()->guard()->getRecallerName();

    $callbackResponse = $this->withSession([
        'sso_state' => $state,
        'login_redirect' => '/w/' . $campaign->slug,
    ])->get('http://myworld.test/auth/callback?code=cd-code&state=' . $state);

    $callbackResponse->assertRedirect('/w/' . $campaign->slug)
        ->assertCookieMissing($recallerName);

    $sessionCookie = collect($callbackResponse->headers->getCookies())
        ->first(fn ($c) => $c->getName() === ResolveCustomDomain::COOKIE_NAME);

    expect($sessionCookie)->not->toBeNull()
        ->and($sessionCookie->getDomain())->toBeNull()
        ->and(strtolower((string) $sessionCookie->getSameSite()))->toBe('lax')
        ->and($sessionCookie->getExpiresTime())->toBeGreaterThan(now()->addDays(29)->getTimestamp())
        ->and(session(EnforceCustomDomain::SESSION_DOMAIN_HOST_KEY))->toBe('myworld.test')
        ->and(session(EnforceCustomDomain::SESSION_DOMAIN_ID_KEY))->toBe($domain->id)
        ->and(session(EnforceCustomDomain::SESSION_REMEMBER_KEY))->toBeTrue();

    Http::assertSent(function ($request): bool {
        return $request->url() === 'http://auth.kanka.test:8093/api/sso/exchange'
            && $request['client'] === 'custom_domain'
            && $request['redirect_uri'] === 'http://myworld.test/auth/callback';
    });

    // Logout on custom domain clears local session and redirects to auth logout with client=custom_domain.
    $logoutResponse = $this->actingAs($user)
        ->withSession([
            EnforceCustomDomain::SESSION_DOMAIN_HOST_KEY => 'myworld.test',
            EnforceCustomDomain::SESSION_DOMAIN_ID_KEY => $domain->id,
        ])
        ->post('http://myworld.test/logout');

    $this->assertGuest();
    $logoutResponse->assertRedirect('http://auth.kanka.test:8093/logout?' . http_build_query([
        'client' => 'custom_domain',
        'return_to' => 'http://myworld.test',
    ]));
});

it('keeps standard session lifetime on custom domains when auth remember is false', function (): void {
    config([
        'session.lifetime' => 120,
        'domains.custom.remember_lifetime' => 60 * 24 * 30,
    ]);

    $this->asUser()->withCampaign([
        'slug' => 'ephemeral-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);
    auth()->shouldUse('web');

    $user = User::first();
    $campaign = Campaign::first();
    CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
        'domain' => 'ephemeral.test',
    ]);

    Http::fake([
        'http://auth.kanka.test:8093/api/sso/exchange' => Http::response([
            'user_id' => $user->id,
            'two_factor_verified' => true,
            'is_new_user' => false,
            'remember' => false,
            'authenticated_at' => now()->timestamp,
        ], 200),
    ]);

    $response = $this->withSession(['sso_state' => 'short-state'])
        ->get('http://ephemeral.test/auth/callback?code=short-code&state=short-state');

    $response->assertRedirect('http://ephemeral.test');

    $sessionCookie = collect($response->headers->getCookies())
        ->first(fn ($c) => $c->getName() === ResolveCustomDomain::COOKIE_NAME);

    expect($sessionCookie)->not->toBeNull()
        ->and($sessionCookie->getExpiresTime())->toBeLessThan(now()->addHours(3)->getTimestamp())
        ->and(session(EnforceCustomDomain::SESSION_REMEMBER_KEY))->toBeFalse();
});

it('uses the __Host- cookie prefix and Secure flag for custom domain sessions over HTTPS', function (): void {
    config(['session.secure' => true]);

    $this->asUser()->withCampaign([
        'slug' => 'secure-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);
    auth()->shouldUse('web');

    $user = User::first();
    $campaign = Campaign::first();
    CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
        'domain' => 'secure.test',
    ]);

    $response = $this->get('https://secure.test/login');
    $response->assertRedirect();

    $sessionCookie = collect($response->headers->getCookies())
        ->first(fn ($c) => $c->getName() === ResolveCustomDomain::HOST_COOKIE_NAME);

    expect($sessionCookie)->not->toBeNull()
        ->and($sessionCookie->isSecure())->toBeTrue()
        ->and($sessionCookie->getDomain())->toBeNull()
        ->and($sessionCookie->getPath())->toBe('/')
        ->and(strtolower((string) $sessionCookie->getSameSite()))->toBe('lax');
});

it('sanitizes custom domain login_redirect when pointing to another campaign or settings', function (): void {
    $this->asUser()->withCampaign([
        'slug' => 'own-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);
    auth()->shouldUse('web');

    $user = User::first();
    $campaign = Campaign::first();
    CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
        'domain' => 'own.test',
    ]);

    Http::fake([
        'http://auth.kanka.test:8093/api/sso/exchange' => Http::response([
            'user_id' => $user->id,
            'two_factor_verified' => true,
            'is_new_user' => false,
            'remember' => false,
            'authenticated_at' => now()->timestamp,
        ], 200),
    ]);

    $response = $this->withSession([
        'sso_state' => 'state-1',
        'login_redirect' => '/w/other-world/characters',
    ])->get('http://own.test/auth/callback?code=ok&state=state-1');

    $response->assertRedirect('http://own.test');
});

it('rejects custom domain sessions replayed on app.kanka.io or another custom domain and rejects unbound sessions on custom domains', function (): void {
    $this->asUser()->withCampaign([
        'slug' => 'world-one',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ])->withCampaigns([
        'slug' => 'world-two',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);
    auth()->shouldUse('web');

    $user = User::first();
    $worldOne = Campaign::findOrFail(1);
    $worldTwo = Campaign::findOrFail(2);

    $domainOne = CampaignDomain::factory()->active()->create([
        'campaign_id' => $worldOne->id,
        'user_id' => $user->id,
        'domain' => 'world1.test',
    ]);

    CampaignDomain::factory()->active()->create([
        'campaign_id' => $worldTwo->id,
        'user_id' => User::factory()->create()->id,
        'domain' => 'world2.test',
    ]);

    // 1. Custom domain session replayed on app.kanka.io is invalidated and rejected.
    $this->actingAs($user)
        ->withSession([
            EnforceCustomDomain::SESSION_DOMAIN_HOST_KEY => 'world1.test',
            EnforceCustomDomain::SESSION_DOMAIN_ID_KEY => $domainOne->id,
        ])
        ->get('http://localhost/settings/profile')
        ->assertRedirect();

    $this->assertGuest();

    // 2. Session bound to world1.test replayed on world2.test is invalidated (treated as guest).
    $this->actingAs($user)
        ->withSession([
            EnforceCustomDomain::SESSION_DOMAIN_HOST_KEY => 'world1.test',
            EnforceCustomDomain::SESSION_DOMAIN_ID_KEY => $domainOne->id,
        ])
        ->get('http://world2.test/')
        ->assertSuccessful()
        ->assertSee('is-guest', false)
        ->assertDontSee('nav-switcher', false);

    $this->assertGuest();

    // 3. Unbound main-app session replayed on world1.test is rejected.
    $this->actingAs($user)
        ->get('http://world1.test/')
        ->assertSuccessful()
        ->assertSee('is-guest', false)
        ->assertDontSee('nav-switcher', false);

    $this->assertGuest();

    // 4. Global remember_web_* cookie replayed on world1.test is stripped and cannot authenticate.
    $user->forceFill(['remember_token' => 'secret-remember-token'])->save();
    $recallerName = auth()->guard()->getRecallerName();
    $recallerValue = $user->id . '|secret-remember-token|' . $user->password;

    $this->withCookie($recallerName, $recallerValue)
        ->get('http://world1.test/')
        ->assertSuccessful()
        ->assertSee('is-guest', false)
        ->assertDontSee('nav-switcher', false);

    $this->assertGuest();
});

it('supports full read/write, filters, and navigation without poisoning UserCache on custom domains', function (): void {
    config(['app.url' => 'https://app.kanka.io']);

    $this->asUser()->withCampaign([
        'slug' => 'writable-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ])->withCampaigns([
        'slug' => 'other-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);
    auth()->shouldUse('web');

    $user = User::first();
    $campaign = Campaign::findOrFail(1);
    $otherCampaign = Campaign::findOrFail(2);

    $domain = CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
        'domain' => 'write.test',
    ]);

    $sessionBinding = [
        EnforceCustomDomain::SESSION_DOMAIN_HOST_KEY => 'write.test',
        EnforceCustomDomain::SESSION_DOMAIN_ID_KEY => $domain->id,
    ];

    $entityType = EntityType::where('code', 'character')->firstOrFail();

    // Authenticated member can POST to create an entity on the custom domain.
    $createResponse = $this->actingAs($user)
        ->withSession($sessionBinding)
        ->post('http://write.test/w/' . $campaign->slug . '/t/' . $entityType->getRouteKey() . '/create', [
            'name' => 'Aria the Bold',
        ]);

    $createResponse->assertRedirect();
    expect((string) $createResponse->headers->get('Location'))->toStartWith('http://write.test/w/' . $campaign->slug . '/');

    $entity = Entity::withoutGlobalScopes()
        ->where('campaign_id', $campaign->id)
        ->where('name', 'Aria the Bold')
        ->first();

    expect($entity)->not->toBeNull();

    // Authenticated member can PATCH and DELETE on the custom domain.
    $this->actingAs($user)
        ->withSession($sessionBinding)
        ->patch('http://write.test/w/' . $campaign->slug . '/entities/' . $entity->id . '/save', [
            'name' => 'Aria the Fearless',
        ])
        ->assertRedirect();

    expect($entity->fresh()->name)->toBe('Aria the Fearless');

    $this->actingAs($user)
        ->withSession($sessionBinding)
        ->delete('http://write.test/w/' . $campaign->slug . '/entities/' . $entity->id . '/delete')
        ->assertRedirect();

    expect($entity->fresh()->trashed())->toBeTrue();

    // Full listing filters and preferences are enabled when SSO is enabled.

    $this->actingAs($user)
        ->withSession($sessionBinding)
        ->getJson('http://write.test/w/' . $campaign->slug . '/t/' . $entityType->getRouteKey() . '/api')
        ->assertSuccessful()
        ->assertJsonPath('filters.enabled', true)
        ->assertJsonPath('urls.preferences', 'http://write.test/w/' . $campaign->slug . '/t/' . $entityType->getRouteKey() . '/preferences');

    // Navigation drawer works on custom domains and anchors other campaigns to app.url without poisoning UserCache.
    UserCache::user($user)->clear();

    $navResponse = $this->actingAs($user)
        ->withSession($sessionBinding)
        ->getJson('http://write.test/settings/layout/navigation')
        ->assertSuccessful();

    $memberCampaigns = collect($navResponse->json('campaigns.member'));
    $currentEntry = $memberCampaigns->firstWhere('id', $campaign->id);
    $otherEntry = $memberCampaigns->firstWhere('id', $otherCampaign->id);

    expect($currentEntry['url'] ?? null)->toBe('http://write.test')
        ->and($otherEntry['url'] ?? null)->toBe('https://app.kanka.io/w/' . $otherCampaign->slug);

    // Cached UserCache routes never store the custom domain host.
    $cachedOther = collect(UserCache::user($user)->campaigns())->firstWhere('id', $otherCampaign->id);
    expect($cachedOther['route'] ?? null)->toBe('https://app.kanka.io/w/' . $otherCampaign->slug);

    // Authenticated member can POST editor-layout prompt and tutorial dismissal on the custom domain.
    $this->actingAs($user)
        ->withSession($sessionBinding)
        ->postJson('http://write.test/settings/appearance/entry-form-layout')
        ->assertSuccessful();

    expect($user->fresh()->entry_form_layout)->toBe('modern');

    $this->actingAs($user)
        ->withSession($sessionBinding)
        ->postJson('http://write.test/settings/tutorials/v4_entry_form_layout/dismiss')
        ->assertSuccessful();

    // Non-campaign routes remain 404 even when authenticated on the custom domain.
    $this->actingAs($user)->withSession($sessionBinding)->get('http://write.test/settings/profile')->assertNotFound();
    $this->actingAs($user)->withSession($sessionBinding)->get('http://write.test/register')->assertNotFound();
    $this->actingAs($user)->withSession($sessionBinding)->get('http://write.test/w/' . $otherCampaign->slug)->assertNotFound();
});

it('serves private campaigns behind a login gate for guests/non-members and grants full access to members', function (): void {
    config(['app.url' => 'https://app.kanka.io']);

    $this->asUser()->withCampaign([
        'name' => 'Top Secret World',
        'slug' => 'secret-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::private,
    ])->withCharacters();
    auth()->shouldUse('web');

    $member = User::first();
    $nonMember = User::factory()->create();
    $campaign = Campaign::first();
    $entity = $campaign->entities()->firstOrFail();

    $domain = CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $member->id,
        'domain' => 'private.test',
    ]);

    // Guest hitting root gets private campaign gate without leaking name, with noindex and no-store.
    $guestRoot = $this->get('http://private.test/');
    $guestRoot->assertSuccessful()
        ->assertViewIs('errors.private-campaign')
        ->assertSee('<meta name="robots" content="noindex, nofollow" />', false)
        ->assertSee('http://private.test/login', false)
        ->assertDontSee('Top Secret World', false);

    expect(strtolower((string) $guestRoot->headers->get('Cache-Control')))->toContain('no-store');

    // Guest hitting campaign path also gets private campaign gate with no-store.
    $guestEntity = $this->get('http://private.test/w/' . $campaign->slug . '/entities/' . $entity->id);
    $guestEntity->assertSuccessful()
        ->assertViewIs('errors.private-campaign')
        ->assertDontSee('Top Secret World', false);

    expect(strtolower((string) $guestEntity->headers->get('Cache-Control')))->toContain('no-store');

    // Authenticated non-member is blocked from seeing private campaign content.
    $this->actingAs($nonMember)
        ->withSession([
            EnforceCustomDomain::SESSION_DOMAIN_HOST_KEY => 'private.test',
            EnforceCustomDomain::SESSION_DOMAIN_ID_KEY => $domain->id,
        ])
        ->get('http://private.test/')
        ->assertSuccessful()
        ->assertViewIs('errors.private-campaign')
        ->assertDontSee('Top Secret World', false);

    // Authenticated member sees full campaign with noindex, nofollow.
    $this->actingAs($member)
        ->withSession([
            EnforceCustomDomain::SESSION_DOMAIN_HOST_KEY => 'private.test',
            EnforceCustomDomain::SESSION_DOMAIN_ID_KEY => $domain->id,
        ])
        ->get('http://private.test/')
        ->assertSuccessful()
        ->assertSee('Top Secret World', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow" />', false)
        ->assertSee('nav-switcher', false);

    $this->actingAs($member)
        ->withSession([
            EnforceCustomDomain::SESSION_DOMAIN_HOST_KEY => 'private.test',
            EnforceCustomDomain::SESSION_DOMAIN_ID_KEY => $domain->id,
        ])
        ->get('http://private.test/w/' . $campaign->slug . '/entities/' . $entity->id)
        ->assertSuccessful();
});

it('records the rotated session id on UserDevice so revoking the device ends the live custom-domain session', function (): void {
    $sessionDir = storage_path('framework/testing/cd-sessions-' . uniqid());
    File::ensureDirectoryExists($sessionDir);

    config([
        'session.driver' => 'file',
        'session.files' => $sessionDir,
        'trusted_device.cookie_domain' => '.kanka.io',
    ]);
    app('session')->forgetDrivers();

    try {
        $this->asUser()->withCampaign([
            'name' => 'Revocable World',
            'slug' => 'revocable-world',
            'boost_count' => 4,
            'visibility_id' => CampaignVisibility::private,
        ]);
        auth()->shouldUse('web');

        $user = User::first();
        $campaign = Campaign::first();
        CampaignDomain::factory()->active()->create([
            'campaign_id' => $campaign->id,
            'user_id' => $user->id,
            'domain' => 'revoke.test',
        ]);

        // Step 1: start SSO login so a real file session exists with sso_state.
        $loginResponse = $this->get('http://revoke.test/login');
        $loginResponse->assertRedirect();
        parse_str((string) parse_url((string) $loginResponse->headers->get('Location'), PHP_URL_QUERY), $query);
        $state = (string) ($query['state'] ?? '');

        $initialCookie = collect($loginResponse->headers->getCookies())
            ->first(fn ($c) => $c->getName() === ResolveCustomDomain::COOKIE_NAME);
        expect($initialCookie)->not->toBeNull();

        Http::fake([
            'http://auth.kanka.test:8093/api/sso/exchange' => Http::response([
                'user_id' => $user->id,
                'two_factor_verified' => true,
                'is_new_user' => false,
                'remember' => true,
                'authenticated_at' => now()->timestamp,
            ], 200),
        ]);

        // Step 2: complete SSO callback; session ID is rotated and synced to UserDevice.
        $callbackResponse = $this->withUnencryptedCookie($initialCookie->getName(), (string) $initialCookie->getValue())
            ->get('http://revoke.test/auth/callback?code=ok&state=' . $state);
        $callbackResponse->assertRedirect('http://revoke.test');

        $liveCookie = collect($callbackResponse->headers->getCookies())
            ->first(fn ($c) => $c->getName() === ResolveCustomDomain::COOKIE_NAME);
        $trustedDeviceCookie = collect($callbackResponse->headers->getCookies())
            ->first(fn ($c) => $c->getName() === DeviceService::COOKIE_NAME);

        expect($liveCookie)->not->toBeNull()
            ->and($trustedDeviceCookie)->toBeNull();

        $device = UserDevice::query()->where('user_id', $user->id)->latest('id')->first();
        expect($device)->not->toBeNull()
            ->and(File::exists($sessionDir . '/' . $device->session_id))->toBeTrue();

        // Step 3: verify the live cookie accesses the private campaign.
        app('auth')->forgetGuards();
        $this->withUnencryptedCookie($liveCookie->getName(), (string) $liveCookie->getValue())
            ->get('http://revoke.test/')
            ->assertSuccessful()
            ->assertSee('Revocable World', false);

        // Step 4: revoking the device from main app destroys the live custom-domain session immediately.
        app(DeviceService::class)->revoke($device);
        expect(File::exists($sessionDir . '/' . $device->session_id))->toBeFalse();

        app('auth')->forgetGuards();
        $this->withUnencryptedCookie($liveCookie->getName(), (string) $liveCookie->getValue())
            ->get('http://revoke.test/')
            ->assertSuccessful()
            ->assertViewIs('errors.private-campaign')
            ->assertDontSee('Revocable World', false);
    } finally {
        File::deleteDirectory($sessionDir);
    }
});

it('keeps remembered file sessions alive past standard lifetime and expires non-remembered ones', function (): void {
    $sessionDir = storage_path('framework/testing/cd-file-ttl-' . uniqid());
    File::ensureDirectoryExists($sessionDir);

    config([
        'session.driver' => 'file',
        'session.files' => $sessionDir,
        'session.lifetime' => 120,
        'domains.custom.remember_lifetime' => 60 * 24 * 30,
    ]);
    app('session')->forgetDrivers();

    try {
        $this->asUser()->withCampaign([
            'name' => 'Persistent World',
            'slug' => 'persistent-world',
            'boost_count' => 4,
            'visibility_id' => CampaignVisibility::private,
        ]);
        auth()->shouldUse('web');

        $user = User::first();
        $campaign = Campaign::first();
        CampaignDomain::factory()->active()->create([
            'campaign_id' => $campaign->id,
            'user_id' => $user->id,
            'domain' => 'persist.test',
        ]);

        Http::fake([
            'http://auth.kanka.test:8093/api/sso/exchange' => Http::sequence()
                ->push([
                    'user_id' => $user->id,
                    'two_factor_verified' => true,
                    'is_new_user' => false,
                    'remember' => true,
                    'authenticated_at' => now()->timestamp,
                ], 200)
                ->push([
                    'user_id' => $user->id,
                    'two_factor_verified' => true,
                    'is_new_user' => false,
                    'remember' => false,
                    'authenticated_at' => now()->timestamp,
                ], 200),
        ]);

        // Helper closure to perform a full file-backed SSO login and return the live session cookie.
        $loginViaSso = function () {
            app('auth')->forgetGuards();
            $loginResp = $this->get('http://persist.test/login');
            parse_str((string) parse_url((string) $loginResp->headers->get('Location'), PHP_URL_QUERY), $q);
            $initCookie = collect($loginResp->headers->getCookies())
                ->first(fn ($c) => $c->getName() === ResolveCustomDomain::COOKIE_NAME);

            $cbResp = $this->withUnencryptedCookie($initCookie->getName(), (string) $initCookie->getValue())
                ->get('http://persist.test/auth/callback?code=c&state=' . $q['state']);
            $cbResp->assertRedirect('http://persist.test');

            return collect($cbResp->headers->getCookies())
                ->first(fn ($c) => $c->getName() === ResolveCustomDomain::COOKIE_NAME);
        };

        $rememberedCookie = $loginViaSso();
        $ephemeralCookie = $loginViaSso();

        // Travel 3 hours forward (> 120 min standard lifetime, < 30 day remember lifetime).
        Carbon::setTestNow(now()->addHours(3));

        app('auth')->forgetGuards();
        $this->withUnencryptedCookie($rememberedCookie->getName(), (string) $rememberedCookie->getValue())
            ->get('http://persist.test/')
            ->assertSuccessful()
            ->assertSee('Persistent World', false);

        app('auth')->forgetGuards();
        $this->withUnencryptedCookie($ephemeralCookie->getName(), (string) $ephemeralCookie->getValue())
            ->get('http://persist.test/')
            ->assertSuccessful()
            ->assertViewIs('errors.private-campaign')
            ->assertDontSee('Persistent World', false);
    } finally {
        Carbon::setTestNow();
        File::deleteDirectory($sessionDir);
    }
});
