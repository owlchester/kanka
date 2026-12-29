<?php

use App\Enums\CampaignVisibility;
use App\Enums\EntityTypeCode;
use App\Http\Middleware\ReplicationSwitcher;
use App\Models\Campaign;
use App\Models\EntityType;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Support\Facades\Event;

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

it('ignores lang query parameter on GET without redirecting or setting cookies', function () {
    [$campaign] = seedPublicCampaign();

    $response = $this->get('/w/' . $campaign->slug . '?lang=fr');

    $response->assertSuccessful();
    expect($response->headers->getCookies())->toBe([]);
    expect($response->headers->get('Cloudflare-CDN-Cache-Control'))->toBe('max-age=300');
});

it('sets kanka_locale cookie on POST /locale without public edge cache headers', function () {
    [$campaign] = seedPublicCampaign();

    $response = $this->from('/w/' . $campaign->slug)
        ->post('/locale', ['lang' => 'fr']);

    $response->assertRedirect('/w/' . $campaign->slug);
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

it('does not write filter state or locks to shared cache on cookieless guest listing page or api requests', function () {
    [$campaign] = seedPublicCampaign();
    $character = $campaign->characters()->firstOrFail();
    $character->entity->update(['type' => 'Wizard']);
    $type = EntityType::findOrFail(EntityTypeCode::Character->id());

    $writtenKeys = [];
    Event::listen(KeyWritten::class, function (KeyWritten $event) use (&$writtenKeys): void {
        $writtenKeys[] = $event->key;
    });

    $pageResponse = $this->get('/w/' . $campaign->slug . '/t/' . $type->id . '?type=Wizard&order=name');
    $pageResponse->assertSuccessful();
    expect($pageResponse->headers->getCookies())->toBe([]);

    $apiResponse = $this->getJson('/w/' . $campaign->slug . '/t/' . $type->id . '/api?_clean=1&type=Wizard&order=name');
    $apiResponse->assertSuccessful()
        ->assertJsonPath('order', ['name' => 'asc'])
        ->assertJsonCount(1, 'entities.data');
    expect($apiResponse->headers->getCookies())->toBe([]);

    $filterCacheWrites = array_values(array_filter(
        $writtenKeys,
        fn (string $key): bool => str_contains($key, 'filter-service-state') || str_contains($key, 'filter-session'),
    ));
    expect($filterCacheWrites)->toBe([]);
});
