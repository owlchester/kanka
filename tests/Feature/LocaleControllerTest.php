<?php

use App\Enums\CampaignVisibility;
use App\Http\Middleware\ReplicationSwitcher;
use App\Models\Campaign;

beforeEach(function () {
    $this->withoutMiddleware(ReplicationSwitcher::class);
});

it('renders language switcher as a POST form without crawlable lang links', function () {
    $this->asUser()->withCampaign([
        'slug' => 'locale-world',
        'visibility_id' => CampaignVisibility::public,
    ]);
    $campaign = Campaign::firstOrFail();
    app('auth')->forgetGuards();

    $response = $this->get('/w/' . $campaign->slug);

    $response->assertSuccessful();
    $response->assertSee('action="' . route('locale.update') . '"', false);
    $response->assertSee('name="lang" value="fr"', false);
    $response->assertDontSee('?lang=fr', false);
});

it('updates kanka_locale cookie for guests via POST /locale', function () {
    $response = $this->from('/roadmap')
        ->post(route('locale.update'), ['lang' => 'de']);

    $response->assertRedirect('/roadmap');
    $response->assertPlainCookie('kanka_locale', 'de');
});

it('updates user locale for authenticated users via POST /locale', function () {
    $this->asUser();
    $user = auth()->user();

    $response = $this->from('/roadmap')
        ->post(route('locale.update'), ['lang' => 'fr']);

    $response->assertRedirect('/roadmap');
    expect($user->fresh()->locale)->toBe('fr');
});

it('ignores invalid or disabled locales on POST /locale', function (string $invalidLocale) {
    $this->asUser();
    $user = auth()->user();
    $originalLocale = $user->locale;

    $response = $this->from('/roadmap')
        ->post(route('locale.update'), ['lang' => $invalidLocale]);

    $response->assertRedirect('/roadmap');
    expect($user->fresh()->locale)->toBe($originalLocale);
})->with([
    'unknown locale' => 'xx',
    'disabled locale' => 'he',
    'empty locale' => '',
]);
