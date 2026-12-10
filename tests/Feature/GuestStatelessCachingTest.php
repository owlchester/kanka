<?php

use App\Enums\CampaignVisibility;
use App\Http\Middleware\ReplicationSwitcher;
use App\Models\Campaign;

beforeEach(function () {
    $this->withoutMiddleware(ReplicationSwitcher::class);
});

function seedPublicCampaign(): array
{
    test()->asUser()->withCampaign([
        'slug' => 'public-world',
        'visibility_id' => CampaignVisibility::public,
    ])->withCharacters();

    $campaign = Campaign::firstOrFail();
    $entity = $campaign->entities()->firstOrFail();

    app('auth')->forgetGuards();

    return [$campaign, $entity];
}

it('serves cookieless guest campaign dashboard and entity pages without session or xsrf cookies and with edge cache headers', function () {
    [$campaign, $entity] = seedPublicCampaign();

    $dashboardResponse = $this->get('/w/' . $campaign->slug);
    $dashboardResponse->assertSuccessful();
    expect($dashboardResponse->headers->getCookies())->toBe([]);
    expect($dashboardResponse->headers->get('Cache-Control'))->toBe('max-age=0, public, s-maxage=300');
    expect($dashboardResponse->headers->get('Cloudflare-CDN-Cache-Control'))->toBe('max-age=300');

    $entityResponse = $this->get('/w/' . $campaign->slug . '/entities/' . $entity->id);
    $entityResponse->assertSuccessful();
    expect($entityResponse->headers->getCookies())->toBe([]);
    expect($entityResponse->headers->get('Cache-Control'))->toBe('max-age=0, public, s-maxage=300');
    expect($entityResponse->headers->get('Cloudflare-CDN-Cache-Control'))->toBe('max-age=300');
});

it('keeps kanka_locale cookie requests stateless but omits public edge cache headers', function () {
    [$campaign] = seedPublicCampaign();

    $response = $this->withUnencryptedCookie('kanka_locale', 'fr')
        ->get('/w/' . $campaign->slug);

    $response->assertSuccessful();
    expect($response->headers->getCookies())->toBe([]);
    expect($response->headers->get('Cloudflare-CDN-Cache-Control'))->toBeNull();
    expect((string) $response->headers->get('Cache-Control'))->not->toContain('s-maxage');
});

it('does not cache lang query redirects and sets kanka_locale cookie', function () {
    [$campaign] = seedPublicCampaign();

    $response = $this->get('/w/' . $campaign->slug . '?lang=fr');

    $response->assertRedirect();
    $response->assertPlainCookie('kanka_locale', 'fr');
    expect($response->headers->get('Cloudflare-CDN-Cache-Control'))->toBeNull();
    expect((string) $response->headers->get('Cache-Control'))->not->toContain('s-maxage');
});

it('starts a stateful session with cookies on login page', function () {
    $response = $this->get('/login');

    $response->assertSuccessful();
    $cookieNames = array_map(fn ($cookie) => $cookie->getName(), $response->headers->getCookies());
    expect($cookieNames)->toContain(config('session.cookie'));
    expect($cookieNames)->toContain('XSRF-TOKEN');
    expect($response->headers->get('Cloudflare-CDN-Cache-Control'))->toBeNull();
});

it('stays stateful and uncached when guest sends an existing session or remember_web cookie', function () {
    [$campaign] = seedPublicCampaign();

    $sessionResponse = $this->withCookie(config('session.cookie'), 'existing-session-id')
        ->get('/w/' . $campaign->slug);

    $sessionResponse->assertSuccessful();
    $sessionCookieNames = array_map(fn ($cookie) => $cookie->getName(), $sessionResponse->headers->getCookies());
    expect($sessionCookieNames)->toContain(config('session.cookie'));
    expect($sessionResponse->headers->get('Cloudflare-CDN-Cache-Control'))->toBeNull();

    $rememberResponse = $this->withCookie('remember_web_12345', 'token')
        ->get('/w/' . $campaign->slug);

    $rememberResponse->assertSuccessful();
    $rememberCookieNames = array_map(fn ($cookie) => $cookie->getName(), $rememberResponse->headers->getCookies());
    expect($rememberCookieNames)->toContain(config('session.cookie'));
    expect($rememberResponse->headers->get('Cloudflare-CDN-Cache-Control'))->toBeNull();
});

it('stays stateful and uncached for authenticated users', function () {
    $this->asUser()->withCampaign([
        'slug' => 'auth-world',
        'visibility_id' => CampaignVisibility::public,
    ])->withCharacters();

    $campaign = Campaign::firstOrFail();
    $entity = $campaign->entities()->firstOrFail();

    $response = $this->get('/w/' . $campaign->slug . '/entities/' . $entity->id);

    $response->assertSuccessful();
    $cookieNames = array_map(fn ($cookie) => $cookie->getName(), $response->headers->getCookies());
    expect($cookieNames)->toContain(config('session.cookie'));
    expect($cookieNames)->toContain('XSRF-TOKEN');
    expect($response->headers->get('Cloudflare-CDN-Cache-Control'))->toBeNull();
});
