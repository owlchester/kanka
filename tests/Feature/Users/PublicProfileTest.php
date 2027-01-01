<?php

use App\Enums\CampaignVisibility;
use App\Http\Middleware\ReplicationSwitcher;
use App\Models\Campaign;
use App\Models\Entity;
use App\Models\EntityLog;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->withoutMiddleware(ReplicationSwitcher::class);
    config(['marketplace.enabled' => false, 'entities.logs_delete' => 60]);
});

it('shows the public identity and escapes plain text without leaking account details', function () {
    $user = User::factory()->create([
        'name' => 'Private name',
        'profile' => [
            'marketplace_name' => 'The Cartographer',
            'bio' => '<b>Storyteller</b> & narrator',
            'pronouns' => 'she/her',
            'cover' => 'worldbuilding',
            'link' => 'https://www.example.org/stories',
        ],
    ]);

    $this->get(route('users.profile', $user))->assertOk()
        ->assertSeeText(['The Cartographer', 'she/her', 'example.org'])
        ->assertDontSee('images/onboarding/')
        ->assertSee('Storyteller &amp; narrator', false)
        ->assertDontSee('<b>Storyteller</b>', false)
        ->assertDontSee(['Private name', $user->email, route('settings.profile')])
        ->assertDontSeeText(__('users/profile.activity.title'));
});

it('lists only discoverable public campaigns', function () {
    $this->asUser()
        ->withCampaign(['name' => 'Listed world', 'visibility_id' => CampaignVisibility::public->value])
        ->withCampaigns(['name' => 'Unlisted world', 'visibility_id' => CampaignVisibility::unlisted->value]);

    $this->get(route('users.profile', auth()->user()))->assertOk()
        ->assertSeeText('Listed world')
        ->assertSee('backgrounds/mountain-background-medium.jpg')
        ->assertDontSee(['images/onboarding/', 'fa-solid fa-star'])
        ->assertDontSeeText('Unlisted world')
        ->assertSee(route('settings.profile'));
});

it('only links to published non-personal plugins and refreshes the count daily', function () {
    config(['marketplace.enabled' => true]);
    Schema::create('plugins', function (Blueprint $table) {
        $table->id();
        $table->integer('created_by');
        $table->integer('status_id');
        $table->boolean('is_personal')->default(false);
        $table->softDeletes();
    });
    $user = User::factory()->create();
    $url = route('users.profile', $user);
    $library = rtrim(config('marketplace.url'), '/') . '/profiles/' . $user->id;
    DB::table('plugins')->insert([
        ['created_by' => $user->id, 'status_id' => 1, 'is_personal' => false],
        ['created_by' => $user->id, 'status_id' => 3, 'is_personal' => true],
    ]);
    $this->get($url)->assertOk()->assertDontSee($library);

    DB::table('plugins')->insert(['created_by' => $user->id, 'status_id' => 3]);
    $this->get($url)->assertViewHas('plugins', 0);
    $this->travel(1)->day();
    $this->get($url)->assertOk()->assertSee($library)->assertViewHas('plugins', 1);
});

it('shares only opted-in daily activity and counts consecutive completed days across year boundaries', function () {
    $this->travelTo('2027-01-02 12:00:00');
    $user = User::factory()->create(['has_last_login_sharing' => true]);
    $url = route('users.profile', $user);
    $log = [
        'created_by' => $user->id, 'action' => EntityLog::ACTION_UPDATE,
        'parent_type' => Entity::class, 'parent_id' => 1,
    ];
    foreach ([60, 8, 7, 6, 2, 1, 1, 0] as $days) {
        DB::table('entity_logs')->insert($log + ['created_at' => now()->subDays($days)]);
    }
    DB::table('entity_logs')->insert(['action' => EntityLog::ACTION_CREATE_POST, 'created_at' => now()->subDay()] + $log);
    DB::table('entity_logs')->insert(['action' => EntityLog::ACTION_DELETE, 'created_at' => now()->subDays(3)] + $log);
    DB::table('entity_logs')->insert(['impersonated_by' => 1, 'created_at' => now()->subDays(4)] + $log);

    $this->get($url)->assertOk()->assertViewHas('activity', null)
        ->assertDontSeeText(__('users/profile.activity.title'));
    $user->saveProfile(['show_activity' => true])->save();

    $response = $this->get($url)->assertOk()->assertSeeText(__('users/profile.activity.title'));
    $activity = $response->viewData('activity');
    expect($activity)->toMatchArray(['active' => 5, 'current' => 2, 'longest' => 3, 'end' => '2027-01-01'])
        ->and(array_merge(...$activity['weeks'])['2027-01-01'])->toBe(3);

    DB::table('entity_logs')->insert(['created_at' => now()->subDays(3)] + $log);
    $this->get($url)->assertViewHas('activity', $activity);
    $this->travel(12)->hours();
    expect($this->get($url)->viewData('activity'))->toMatchArray(['active' => 7, 'current' => 4, 'longest' => 4]);

    $user->saveProfile(['show_activity' => false])->save();
    $this->get($url)->assertOk()->assertDontSeeText(__('users/profile.activity.title'));
});

it('keeps activity separate by author and resets a streak after a missed day', function () {
    config(['entities.logs_delete' => 365]);
    $author = User::factory()->create(['profile' => ['show_activity' => true]]);
    $other = User::factory()->create(['profile' => ['show_activity' => true]]);
    DB::table('entity_logs')->insert([
        'created_by' => $author->id, 'action' => EntityLog::ACTION_CREATE,
        'parent_type' => Entity::class, 'parent_id' => 1, 'created_at' => today()->subDays(2),
    ]);

    $response = $this->get(route('users.profile', $author))->assertOk();
    expect($response->viewData('activity'))->toMatchArray([
        'start' => today()->subWeeks(26)->toDateString(),
        'active' => 1, 'current' => 0, 'longest' => 1,
    ]);
    $this->get(route('users.profile', $other))->assertOk()
        ->assertDontSeeText(__('users/profile.activity.title'))
        ->assertDontSee('data-profile-activity');
});

it('paginates public worlds in descending order of visible entry count', function () {
    $this->asUser()->withCampaign([
        'name' => 'Small world', 'visible_entity_count' => 1, 'visibility_id' => CampaignVisibility::public,
    ]);
    $user = auth()->user();
    $others = Campaign::factory()->count(12)->create(['visibility_id' => CampaignVisibility::public]);
    $user->campaigns()->attach($others->modelKeys());
    app('auth')->forgetGuards();

    $url = route('users.profile', $user);
    $first = $this->get($url)->assertOk()->assertDontSeeText('Small world')->viewData('campaigns');
    expect($first->total())->toBe(13);
    $second = $this->get($url . '?page=2')->assertOk()->assertSeeText('Small world')->viewData('campaigns');
    expect($first->getCollection()->merge($second->getCollection()))->toHaveCount(13);
});

it('removes a world from the profile when it loses visibility or the user leaves', function () {
    $this->asUser()->withCampaign(['name' => 'Vanishing city', 'visibility_id' => CampaignVisibility::public]);
    $user = auth()->user();
    $url = route('users.profile', $user);
    $this->get($url)->assertOk()->assertSeeText('Vanishing city');

    foreach ([
        ['visibility_id' => CampaignVisibility::unlisted],
        ['visibility_id' => CampaignVisibility::private],
        ['visibility_id' => CampaignVisibility::public, 'is_hidden' => true],
    ] as $changes) {
        Campaign::query()->whereKey(1)->update($changes);
        $this->get($url)->assertOk()
            ->assertDontSeeText('Vanishing city');
    }

    Campaign::query()->whereKey(1)->update(['is_hidden' => false]);
    $user->campaigns()->detach(1);
    $this->get($url)->assertOk()->assertDontSeeText('Vanishing city');
});
