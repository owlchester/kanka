<?php

use App\Http\Middleware\ReplicationSwitcher;
use App\Jobs\Emails\MailSettingsChangeJob;
use App\Models\Campaign;
use App\Models\User;
use App\Services\StarterService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Laravel\Passport\ClientRepository;

beforeEach(function (): void {
    config([
        'auth.driver' => 'sso',
        'auth.sso.url' => 'http://auth.kanka.test:8093',
        'auth.sso.internal_url' => 'http://auth.kanka.test:8093',
        'auth.sso.secret' => 'test-secret',
        'auth.sso.client' => 'kanka',
        'google2fa.enabled' => true,
    ]);
});

it('redirects login to sso provider while preserving signed world return_to', function (): void {
    $target = '/w/test-world/t/1';
    $response = $this->get(URL::signedRoute('login', ['return_to' => $target]));

    $response->assertRedirect();
    $location = (string) $response->headers->get('Location');

    expect($location)->toStartWith('http://auth.kanka.test:8093/login?');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

    expect($query['client'] ?? null)->toBe('kanka')
        ->and($query['return_to'] ?? null)->toBe(route('sso.callback'))
        ->and($query['state'] ?? null)->not->toBeEmpty()
        ->and(session('sso_state'))->toBe($query['state'])
        ->and(session('login_redirect'))->toBe($target);
});

it('redirects register and forgot password to sso provider', function (): void {
    config(['auth.register_enabled' => true]);

    $registerResponse = $this->get('/register');
    $registerResponse->assertRedirect();
    $registerLocation = (string) $registerResponse->headers->get('Location');

    expect($registerLocation)->toStartWith('http://auth.kanka.test:8093/register?');
    parse_str((string) parse_url($registerLocation, PHP_URL_QUERY), $query);

    expect($query['client'] ?? null)->toBe('kanka')
        ->and($query['return_to'] ?? null)->toBe(route('sso.callback'))
        ->and(session('sso_state'))->toBe($query['state'] ?? null);

    $this->get('/password/reset')
        ->assertRedirect('http://auth.kanka.test:8093/forgot-password');
});

it('rejects callback with missing or mismatched state or failed exchange', function (): void {
    $this->withSession(['sso_state' => 'expected-state'])
        ->get('/auth/callback?code=abc&state=wrong-state')
        ->assertForbidden();

    $this->get('/auth/callback?code=abc')
        ->assertForbidden();

    Http::fake([
        'http://auth.kanka.test:8093/api/sso/exchange' => Http::response(['message' => 'Invalid'], 401),
    ]);

    $this->withSession(['sso_state' => 'valid-state'])
        ->get('/auth/callback?code=bad-code&state=valid-state')
        ->assertForbidden();

    $this->assertGuest();
});

it('rejects banned users on sso callback', function (): void {
    $user = User::factory()->create([
        'banned_until' => now()->addDay(),
    ]);

    Http::fake([
        'http://auth.kanka.test:8093/api/sso/exchange' => Http::response([
            'user_id' => $user->id,
            'two_factor_verified' => true,
            'is_new_user' => false,
            'authenticated_at' => now()->timestamp,
        ], 200),
    ]);

    $this->withSession(['sso_state' => 'valid-state'])
        ->get('/auth/callback?code=ok-code&state=valid-state')
        ->assertForbidden();

    $this->assertGuest();
});

it('authenticates existing user on callback, skips local 2fa, and honors login_redirect', function (): void {
    $user = User::factory()->create();

    Http::fake([
        'http://auth.kanka.test:8093/api/sso/exchange' => Http::response([
            'user_id' => $user->id,
            'two_factor_verified' => true,
            'is_new_user' => false,
            'authenticated_at' => now()->timestamp,
        ], 200),
    ]);

    $response = $this->withSession([
        'sso_state' => 'valid-state',
        'login_redirect' => '/w/test-world/t/1',
    ])->get('/auth/callback?code=ok-code&state=valid-state');

    $response->assertRedirect('/w/test-world/t/1');
    $this->assertAuthenticatedAs($user);
    expect(session('sso_authenticated'))->toBeTrue()
        ->and(session('sso_2fa_verified'))->toBeTrue();
});

it('runs post-registration onboarding hooks when is_new_user is true', function (): void {
    Queue::fake();

    $user = User::factory()->create([
        'settings' => ['mail_release' => 1],
    ]);

    Http::fake([
        'http://auth.kanka.test:8093/api/sso/exchange' => Http::response([
            'user_id' => $user->id,
            'two_factor_verified' => false,
            'is_new_user' => true,
            'authenticated_at' => now()->timestamp,
        ], 200),
    ]);

    $response = $this->withSession([
        'sso_state' => 'valid-state',
        'tracking' => ['utm_source' => 'reddit'],
        'invite_token' => 'inv-123',
    ])->get('/auth/callback?code=new-code&state=valid-state');

    $response->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);

    $fresh = $user->fresh('attribution');
    expect(session('user_registered'))->toBeTrue()
        ->and($fresh?->attribution?->source)->toBe('reddit')
        ->and($fresh?->attribution?->invited)->toBeTrue()
        ->and($fresh?->settings)->not->toHaveKey('tracking')
        ->and($fresh?->settings)->not->toHaveKey('invited');

    Queue::assertPushed(MailSettingsChangeJob::class);
});

it('logs out locally and redirects to sso logout', function (): void {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('http://auth.kanka.test:8093/logout?' . http_build_query([
        'client' => 'kanka',
        'return_to' => url('/'),
    ]));
});

it('returns 404 for removed login-as routes', function (): void {
    $user = User::factory()->create();

    $this->get('/login-as')->assertNotFound();
    $this->get('/login-as-user/' . $user->id)->assertNotFound();
});

it('creates starter kit campaign and starts onboarding when is_new_user is true without invite_token', function (): void {
    Queue::fake();

    $user = User::factory()->create();
    $campaign = Campaign::factory()->make();

    $starter = Mockery::mock(StarterService::class);
    $starter->shouldReceive('user')
        ->once()
        ->with(Mockery::on(fn (User $u): bool => $u->is($user)))
        ->andReturnSelf();
    $starter->shouldReceive('create')
        ->once()
        ->andReturn($campaign);
    $this->app->instance(StarterService::class, $starter);

    Http::fake([
        'http://auth.kanka.test:8093/api/sso/exchange' => Http::response([
            'user_id' => $user->id,
            'two_factor_verified' => false,
            'is_new_user' => true,
            'authenticated_at' => now()->timestamp,
        ], 200),
    ]);

    $this->withSession(['sso_state' => 'valid-state'])
        ->get('/auth/callback?code=new-code&state=valid-state')
        ->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
    expect(session('user_registered'))->toBeTrue()
        ->and(session()->has('first_login'))->toBeFalse();
});

it('respects remember flag from sso exchange', function (): void {
    $user = User::factory()->create();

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

    $recallerName = auth()->guard()->getRecallerName();

    $this->withSession(['sso_state' => 'state-remember'])
        ->get('/auth/callback?code=code-1&state=state-remember')
        ->assertCookie($recallerName);

    auth()->logout();

    $this->withSession(['sso_state' => 'state-no-remember'])
        ->get('/auth/callback?code=code-2&state=state-no-remember')
        ->assertCookieMissing($recallerName);
});

it('redirects back to oauth authorize after sso login for unauthenticated users', function (): void {
    $this->withoutMiddleware(ReplicationSwitcher::class);

    $user = User::factory()->create();

    $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient(
        name: 'Test OAuth App',
        redirectUris: ['https://app.example/callback'],
        confidential: false,
        enableDeviceFlow: false,
    );

    $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', 'test-verifier', true)), '+/', '-_'), '=');
    $authorizeUrl = route('passport.authorizations.authorize', [
        'client_id' => $client->id,
        'code_challenge' => $codeChallenge,
        'code_challenge_method' => 'S256',
        'redirect_uri' => 'https://app.example/callback',
        'response_type' => 'code',
        'scope' => '',
    ]);

    // Step 1: Guest visits /oauth/authorize (even with a stale login_redirect in session)
    $this->withSession(['login_redirect' => '/w/stale-world'])
        ->get($authorizeUrl)
        ->assertRedirect(route('login'));

    expect(session('url.intended'))->toBe($authorizeUrl)
        ->and(session()->has('login_redirect'))->toBeFalse();

    // Step 2: /login redirects to SSO provider while preserving url.intended
    $loginResponse = $this->get(route('login'));
    $loginResponse->assertRedirect();
    parse_str((string) parse_url((string) $loginResponse->headers->get('Location'), PHP_URL_QUERY), $query);
    $state = (string) ($query['state'] ?? '');

    expect($state)->not->toBeEmpty()
        ->and(session('url.intended'))->toBe($authorizeUrl);

    // Step 3: SSO callback authenticates user and redirects back to /oauth/authorize
    Http::fake([
        'http://auth.kanka.test:8093/api/sso/exchange' => Http::response([
            'user_id' => $user->id,
            'two_factor_verified' => true,
            'is_new_user' => false,
            'authenticated_at' => now()->timestamp,
        ], 200),
    ]);

    $this->get('/auth/callback?code=oauth-code&state=' . $state)
        ->assertRedirect($authorizeUrl);

    $this->assertAuthenticatedAs($user);
    expect(session()->has('url.intended'))->toBeFalse();

    // Step 4: Following the redirect renders the OAuth authorization screen
    $this->get($authorizeUrl)
        ->assertOk()
        ->assertViewIs('vendor.passport.authorize')
        ->assertSee('Test OAuth App');
});

it('ignores unsafe external url.intended on sso callback', function (): void {
    $user = User::factory()->create();

    Http::fake([
        'http://auth.kanka.test:8093/api/sso/exchange' => Http::response([
            'user_id' => $user->id,
            'two_factor_verified' => true,
            'is_new_user' => false,
            'authenticated_at' => now()->timestamp,
        ], 200),
    ]);

    $this->withSession([
        'sso_state' => 'valid-state',
        'url.intended' => 'https://evil.example/phish',
    ])->get('/auth/callback?code=ok-code&state=valid-state')
        ->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
});
