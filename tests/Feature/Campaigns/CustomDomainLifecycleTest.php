<?php

use App\Enums\CampaignDomainStatus;
use App\Enums\CampaignVisibility;
use App\Http\Middleware\ReplicationSwitcher;
use App\Jobs\SubscriptionEndJob;
use App\Models\Campaign;
use App\Models\CampaignBoost;
use App\Models\CampaignDomain;
use App\Models\Pledge;
use App\Models\Role;
use App\Models\User;
use App\Services\Campaign\BoostService;
use App\Services\Campaign\LeaveService;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->withoutMiddleware(ReplicationSwitcher::class);
});

it('starts a grace period on unboost while keeping the domain servable, and clears it when premium is restored', function () {
    Queue::fake();

    $this->asUser(true)->withCampaign([
        'slug' => 'grace-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $user = User::first();
    $role = new Role;
    $role->id = 5;
    $role->name = Pledge::ROLE;
    $role->display_name = 'Subscriber';
    $role->save();
    $user->roles()->syncWithoutDetaching([$role->id]);
    $campaign = Campaign::first();

    for ($i = 0; $i < 4; $i++) {
        CampaignBoost::create([
            'campaign_id' => $campaign->id,
            'user_id' => $user->id,
        ]);
    }
    $firstBoost = CampaignBoost::where('campaign_id', $campaign->id)->firstOrFail();

    $domain = CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
        'domain' => 'grace.test',
    ]);

    app(BoostService::class)
        ->campaign($campaign)
        ->user($user)
        ->unboost($firstBoost);

    $domain->refresh();
    $campaign->refresh();

    expect($campaign->premium())->toBeFalse()
        ->and($domain->status)->toBe(CampaignDomainStatus::Active)
        ->and($domain->grace_ends_at)->not->toBeNull()
        ->and($domain->inGracePeriod())->toBeTrue();

    $this->get('http://grace.test/')->assertSuccessful();

    app(BoostService::class)
        ->campaign($campaign)
        ->user($user)
        ->premium();

    $domain->refresh();
    expect($domain->grace_ends_at)->toBeNull()
        ->and($domain->status)->toBe(CampaignDomainStatus::Active);
});

it('suspends a pending custom domain immediately when premium is lost', function () {
    Queue::fake();

    $this->asUser(true)->withCampaign([
        'slug' => 'pending-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $user = User::first();
    $role = new Role;
    $role->id = 5;
    $role->name = Pledge::ROLE;
    $role->display_name = 'Subscriber';
    $role->save();
    $user->roles()->syncWithoutDetaching([$role->id]);
    $campaign = Campaign::first();

    $boost = CampaignBoost::create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
    ]);

    $domain = CampaignDomain::factory()->pending()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
        'domain' => 'pending.test',
    ]);

    app(BoostService::class)
        ->campaign($campaign)
        ->user($user)
        ->unboost($boost);

    $domain->refresh();
    expect($domain->status)->toBe(CampaignDomainStatus::Suspended)
        ->and($domain->grace_ends_at)->toBeNull();
});

it('starts a grace period when a subscription ends via SubscriptionEndJob', function () {
    Queue::fake();

    $this->asUser(true)->withCampaign([
        'slug' => 'ended-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $user = User::first();
    $role = new Role;
    $role->id = 5;
    $role->name = Pledge::ROLE;
    $role->display_name = 'Subscriber';
    $role->save();
    $user->roles()->syncWithoutDetaching([$role->id]);
    $campaign = Campaign::first();
    $user->subscriptions()->delete();

    $domain = CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
        'domain' => 'ended.test',
    ]);

    (new SubscriptionEndJob($user))->handle();

    $domain->refresh();
    expect($domain->status)->toBe(CampaignDomainStatus::Active)
        ->and($domain->grace_ends_at)->not->toBeNull();
});

it('removes a custom domain only when its owner leaves the campaign', function () {
    Queue::fake();

    $this->asUser(true)->withCampaign([
        'slug' => 'leave-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $owner = User::first();
    $campaign = Campaign::first();

    $otherMember = User::factory()->create();
    $campaign->users()->attach($otherMember->id);

    $domain = CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $owner->id,
        'domain' => 'leave.test',
    ]);

    app(LeaveService::class)
        ->campaign($campaign)
        ->user($otherMember)
        ->leave();

    expect(CampaignDomain::find($domain->id))->not->toBeNull();

    app(LeaveService::class)
        ->campaign($campaign)
        ->user($owner)
        ->leave();

    expect(CampaignDomain::find($domain->id))->toBeNull();
});

it('keeps a site admin custom domain active without grace period when SubscriptionEndJob runs', function () {
    Queue::fake();

    $this->asUser(true)->withCampaign([
        'slug' => 'admin-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $user = User::first();
    $role = new Role;
    $role->id = 5;
    $role->name = Pledge::ROLE;
    $role->display_name = 'Subscriber';
    $role->save();

    $adminRole = new Role;
    $adminRole->name = 'admin';
    $adminRole->display_name = 'Admin';
    $adminRole->save();
    $user->roles()->attach($adminRole->id);
    $user->subscriptions()->delete();

    $campaign = Campaign::first();

    $domain = CampaignDomain::factory()->active()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
        'domain' => 'admin.test',
    ]);

    (new SubscriptionEndJob($user))->handle();

    $domain->refresh();
    expect($domain->status)->toBe(CampaignDomainStatus::Active)
        ->and($domain->grace_ends_at)->toBeNull();
});

it('expires grace periods via artisan command and stops serving expired domains immediately', function () {
    $this->asUser(true)->withCampaign([
        'slug' => 'expired-world',
        'boost_count' => 0,
        'visibility_id' => CampaignVisibility::public,
    ])->withCampaigns([
        'slug' => 'future-world',
        'boost_count' => 0,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $user1 = User::first();
    $user2 = User::factory()->create(['pledge' => Pledge::ELEMENTAL]);
    $expiredCampaign = Campaign::findOrFail(1);
    $futureCampaign = Campaign::findOrFail(2);

    $expiredDomain = CampaignDomain::factory()->active()->create([
        'campaign_id' => $expiredCampaign->id,
        'user_id' => $user1->id,
        'domain' => 'expired.test',
        'grace_ends_at' => now()->subMinute(),
    ]);

    $futureDomain = CampaignDomain::factory()->active()->create([
        'campaign_id' => $futureCampaign->id,
        'user_id' => $user2->id,
        'domain' => 'future.test',
        'grace_ends_at' => now()->addDays(5),
    ]);

    $this->get('http://expired.test/')->assertNotFound();
    $this->get('http://future.test/')->assertSuccessful();

    $this->artisan('campaigns:expire-custom-domains')
        ->assertSuccessful()
        ->expectsOutputToContain('1');

    $expiredDomain->refresh();
    $futureDomain->refresh();

    expect($expiredDomain->status)->toBe(CampaignDomainStatus::Suspended)
        ->and($expiredDomain->grace_ends_at)->toBeNull()
        ->and($futureDomain->status)->toBe(CampaignDomainStatus::Active)
        ->and($futureDomain->grace_ends_at)->not->toBeNull();
});

it('activates, suspends, and deletes custom domains via the manage artisan command', function () {
    $this->asUser(true)->withCampaign([
        'slug' => 'cli-world',
        'boost_count' => 4,
        'visibility_id' => CampaignVisibility::public,
    ]);

    $user = User::first();
    $role = new Role;
    $role->id = 5;
    $role->name = Pledge::ROLE;
    $role->display_name = 'Subscriber';
    $role->save();
    $user->roles()->syncWithoutDetaching([$role->id]);
    $campaign = Campaign::first();

    $domain = CampaignDomain::factory()->pending()->create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
        'domain' => 'cli.test',
    ]);

    $this->get('http://cli.test/')->assertNotFound();

    $this->artisan('campaigns:custom-domain', ['action' => 'activate', 'domain' => 'cli.test'])
        ->assertSuccessful();

    $domain->refresh();
    expect($domain->status)->toBe(CampaignDomainStatus::Active)
        ->and($domain->verified_at)->not->toBeNull();

    $this->get('http://cli.test/')->assertSuccessful();

    $this->artisan('campaigns:custom-domain', ['action' => 'suspend', 'domain' => 'cli.test'])
        ->assertSuccessful();

    $domain->refresh();
    expect($domain->status)->toBe(CampaignDomainStatus::Suspended);

    $this->get('http://cli.test/')->assertNotFound();

    $this->artisan('campaigns:custom-domain', ['action' => 'delete', 'domain' => 'cli.test'])
        ->assertSuccessful();

    expect(CampaignDomain::find($domain->id))->toBeNull();
});
