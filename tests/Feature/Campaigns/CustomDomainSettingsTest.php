<?php

use App\Enums\CampaignDomainStatus;
use App\Enums\CampaignVisibility;
use App\Facades\CampaignCache;
use App\Http\Middleware\ReplicationSwitcher;
use App\Jobs\Campaigns\DiscordCustomDomainJob;
use App\Models\Campaign;
use App\Models\CampaignDomain;
use App\Models\CampaignRole;
use App\Models\CampaignRoleUser;
use App\Models\CampaignUser;
use App\Models\Pledge;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\VisibilitiesTableSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

it('redirects guests from custom domain settings to login', function () {
    $this->seed(VisibilitiesTableSeeder::class);
    $campaign = Campaign::factory()->create([
        'slug' => 'guest-world',
        'visibility_id' => CampaignVisibility::public,
    ]);

    $this->withoutMiddleware(ReplicationSwitcher::class)
        ->get('/w/' . $campaign->slug . '/custom-domain')
        ->assertRedirect();
});

it('allows campaign admins to view custom domain settings and blocks non-admins or disabled feature', function () {
    $this->asUser(true)->withCampaign([
        'slug' => 'my-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $admin = User::first();
    $campaign = Campaign::first();

    $this->actingAs($admin)
        ->get('/w/' . $campaign->slug . '/custom-domain')
        ->assertSuccessful()
        ->assertSee(__('campaigns/custom-domain.title'), false);

    $player = User::factory()->create();
    CampaignUser::create([
        'campaign_id' => $campaign->id,
        'user_id' => $player->id,
    ]);
    CampaignRoleUser::create([
        'campaign_role_id' => 3,
        'user_id' => $player->id,
    ]);

    $this->actingAs($player)
        ->get('/w/' . $campaign->slug . '/custom-domain')
        ->assertForbidden();

    config(['domains.custom.enabled' => false]);

    $this->actingAs($admin)
        ->get('/w/' . $campaign->slug . '/custom-domain')
        ->assertForbidden();
});

it('lets eligible elemental subscribers and site admins request a custom domain and dispatches a discord notification', function (string $tier, CampaignVisibility $visibility, bool $siteAdmin) {
    Queue::fake();

    $this->asUser(true)->withCampaign([
        'slug' => 'eligible-world',
        'boost_count' => 4,
        'visibility_id' => $visibility,
    ]);

    $user = User::first();
    $user->update(['pledge' => $tier]);
    if ($siteAdmin) {
        $adminRole = new Role;
        $adminRole->name = 'admin';
        $adminRole->display_name = 'Admin';
        $adminRole->save();
        $user->roles()->attach($adminRole->id);
    }
    $campaign = Campaign::first();

    $this->actingAs($user)
        ->post('/w/' . $campaign->slug . '/custom-domain', [
            'domain' => 'Wiki.Example.Com.',
        ])
        ->assertRedirect('/w/' . $campaign->slug . '/custom-domain')
        ->assertSessionHas('success');

    $domain = CampaignDomain::where('campaign_id', $campaign->id)->first();
    expect($domain)->not->toBeNull()
        ->and($domain->domain)->toBe('wiki.example.com')
        ->and($domain->user_id)->toBe($user->id)
        ->and($domain->status)->toBe(CampaignDomainStatus::Pending);

    Queue::assertPushed(DiscordCustomDomainJob::class, function (DiscordCustomDomainJob $job) use ($domain) {
        return $job->campaignDomain->is($domain);
    });
})->with([
    'elemental public' => [Pledge::ELEMENTAL, CampaignVisibility::public, false],
    'elemental unlisted' => [Pledge::ELEMENTAL, CampaignVisibility::unlisted, false],
    'elemental private' => [Pledge::ELEMENTAL, CampaignVisibility::private, false],
    'site admin' => [Pledge::KOBOLD, CampaignVisibility::public, true],
]);

it('sends the discord webhook embed when DiscordCustomDomainJob runs', function () {
    Http::fake(['*' => Http::response(['id' => '123'], 200)]);
    config(['discord.webhooks.admin' => 'https://discord.test/api/webhooks/admin']);

    $this->asUser(true)->withCampaign([
        'slug' => 'discord-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $user = User::first();
    $campaign = Campaign::first();
    $domain = CampaignDomain::factory()->pending()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
        'domain' => 'lore.example.com',
    ]);

    (new DiscordCustomDomainJob($domain))->handle();

    Http::assertSent(function ($request) {
        $data = $request->data();

        return str_starts_with($request->url(), 'https://discord.test/api/webhooks/admin')
            && ($data['embeds'][0]['title'] ?? null) === 'Custom domain request: lore.example.com'
            && str_contains($data['embeds'][0]['description'] ?? '', 'lore.example.com');
    });
});

it('rejects ineligible custom domain requests', function (string $tier, int $boostCount, CampaignVisibility $visibility) {
    Queue::fake();

    $this->asUser(true)->withCampaign([
        'slug' => 'ineligible-world',
        'boost_count' => $boostCount,
        'visibility_id' => $visibility,
    ]);

    $user = User::first();
    $user->update(['pledge' => $tier]);
    $campaign = Campaign::first();

    $this->actingAs($user)
        ->post('/w/' . $campaign->slug . '/custom-domain', [
            'domain' => 'wiki.example.com',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors();

    expect(CampaignDomain::count())->toBe(0);
    Queue::assertNotPushed(DiscordCustomDomainJob::class);
})->with([
    'kobold tier' => [Pledge::KOBOLD, 4, CampaignVisibility::public],
    'owlbear tier' => [Pledge::OWLBEAR, 4, CampaignVisibility::public],
    'wyvern tier' => [Pledge::WYVERN, 4, CampaignVisibility::public],
    'non-premium campaign' => [Pledge::ELEMENTAL, 3, CampaignVisibility::public],
]);

it('enforces one custom domain per subscriber and one per campaign', function () {
    Queue::fake();

    $this->asUser(true)->withCampaign([
        'slug' => 'first-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ])->withCampaigns([
        'slug' => 'second-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $user = User::first();
    $first = Campaign::findOrFail(1);
    $second = Campaign::findOrFail(2);

    CampaignDomain::factory()->active()->create([
        'campaign_id' => $first->id,
        'user_id' => $user->id,
        'domain' => 'first.example.com',
    ]);

    $this->actingAs($user)
        ->post('/w/' . $second->slug . '/custom-domain', [
            'domain' => 'second.example.com',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors();

    expect(CampaignDomain::where('campaign_id', $second->id)->exists())->toBeFalse();

    // Advance user ID past 2 so CampaignPolicy::admin()'s static $cache['2-1'] from earlier tests is not reused.
    User::factory()->create();
    $otherAdmin = User::factory()->create(['pledge' => Pledge::ELEMENTAL]);
    CampaignUser::create(['campaign_id' => $first->id, 'user_id' => $otherAdmin->id]);
    $adminRole = CampaignRole::where('campaign_id', $first->id)->where('is_admin', true)->firstOrFail();
    CampaignRoleUser::create(['campaign_role_id' => $adminRole->id, 'user_id' => $otherAdmin->id]);
    CampaignCache::campaign($first)->clear();

    $this->actingAs($otherAdmin)
        ->post('/w/' . $first->slug . '/custom-domain', [
            'domain' => 'hijack.example.com',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors();

    expect(CampaignDomain::where('campaign_id', $first->id)->value('domain'))->toBe('first.example.com');
});

it('validates custom domain format, reserved hosts, and uniqueness', function (string $badDomain) {
    config(['app.url' => 'https://selfhosted.example.org']);

    $this->asUser(true)->withCampaign([
        'slug' => 'valid-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ])->withCampaigns([
        'slug' => 'taken-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $user = User::first();
    $campaign = Campaign::findOrFail(1);
    $other = Campaign::findOrFail(2);

    CampaignDomain::factory()->active()->create([
        'campaign_id' => $other->id,
        'user_id' => User::factory()->create()->id,
        'domain' => 'taken.example.com',
    ]);

    $this->actingAs($user)
        ->post('/w/' . $campaign->slug . '/custom-domain', [
            'domain' => $badDomain,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('domain');
})->with([
    'with protocol' => ['https://wiki.example.com'],
    'with path' => ['wiki.example.com/world'],
    'with port' => ['wiki.example.com:8080'],
    'with spaces' => ['wiki example.com'],
    'ip address' => ['192.168.1.1'],
    'single label' => ['localhost'],
    'invalid chars' => ['bad_domain.example.com'],
    'kanka root' => ['kanka.io'],
    'kanka subdomain' => ['evil.kanka.io'],
    'app url host' => ['selfhosted.example.org'],
    'app url subdomain' => ['sub.selfhosted.example.org'],
    'already taken' => ['TAKEN.example.com'],
]);

it('resets status to pending when updating an active domain and frees the slot when removed', function () {
    Queue::fake();

    $this->asUser(true)->withCampaign([
        'slug' => 'first-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ])->withCampaigns([
        'slug' => 'second-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $user = User::first();
    $first = Campaign::findOrFail(1);
    $second = Campaign::findOrFail(2);

    $domain = CampaignDomain::factory()->active()->create([
        'campaign_id' => $first->id,
        'user_id' => $user->id,
        'domain' => 'old.example.com',
        'grace_ends_at' => now()->addDays(5),
    ]);

    $this->actingAs($user)
        ->post('/w/' . $first->slug . '/custom-domain', [
            'domain' => 'new.example.com',
        ])
        ->assertRedirect('/w/' . $first->slug . '/custom-domain')
        ->assertSessionHas('success');

    $domain->refresh();
    expect($domain->domain)->toBe('new.example.com')
        ->and($domain->status)->toBe(CampaignDomainStatus::Pending)
        ->and($domain->verified_at)->toBeNull()
        ->and($domain->grace_ends_at)->toBeNull();

    $this->actingAs($user)
        ->delete('/w/' . $first->slug . '/custom-domain')
        ->assertRedirect('/w/' . $first->slug . '/custom-domain')
        ->assertSessionHas('success');

    expect(CampaignDomain::where('campaign_id', $first->id)->exists())->toBeFalse();

    $this->actingAs($user)
        ->post('/w/' . $second->slug . '/custom-domain', [
            'domain' => 'second.example.com',
        ])
        ->assertRedirect('/w/' . $second->slug . '/custom-domain')
        ->assertSessionHas('success');

    expect(CampaignDomain::where('campaign_id', $second->id)->value('domain'))->toBe('second.example.com');
});
