<?php

use App\Http\Middleware\ReplicationSwitcher;
use App\Jobs\Search\IndexCampaignSearchJob;
use App\Jobs\Search\MakeSearchable;
use App\Jobs\Search\RemoveCampaignSearchJob;
use App\Jobs\SubscriptionEndJob;
use App\Models\Attribute;
use App\Models\Campaign;
use App\Models\CampaignBoost;
use App\Models\Character;
use App\Models\Entity;
use App\Models\Pledge;
use App\Models\Post;
use App\Models\Quest;
use App\Models\QuestElement;
use App\Models\Role;
use App\Models\Timeline;
use App\Models\TimelineElement;
use App\Models\TimelineEra;
use App\Models\User;
use App\Services\Campaign\BoostService;
use App\Services\Campaign\SearchCleanupService;
use App\Services\Search\AdminPageService;
use App\Services\Search\EntitySearchService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use Laravel\Scout\Searchable;

beforeEach(function () {
    $this->withoutMiddleware(ReplicationSwitcher::class);
    config(['scout.search_maintenance' => false]);
});

afterEach(function () {
    $scopes = Entity::getAllGlobalScopes();
    unset($scopes[Entity::class]['premium-test-ordering']);
    Entity::setAllGlobalScopes($scopes);
});

it('reports premium requirement and upsell texts in recent payload for non-premium campaigns', function () {
    $this->asUser()->withCampaign(['boost_count' => 0]);
    $campaign = Campaign::findOrFail(1);

    $this->getJson(route('search.recent', ['campaign' => $campaign]))
        ->assertSuccessful()
        ->assertJsonPath('texts.fulltext_premium_required', true)
        ->assertJsonPath('texts.fulltext_premium_title', __('callouts.premium.title'))
        ->assertJsonPath('texts.fulltext_premium_message', __('search/fulltext.premium'))
        ->assertJsonPath('texts.fulltext_premium_cta_label', __('callouts.actions.subscription'))
        ->assertJsonPath('texts.fulltext_premium_cta_url', route('settings.subscription', ['f' => 'cta', 's' => 'command-center', 'w' => $campaign->id]));
});

it('reports fulltext_premium_required as false in recent payload for premium campaigns', function () {
    $this->asUser()->withCampaign(['boost_count' => 4]);
    $campaign = Campaign::findOrFail(1);

    $this->getJson(route('search.recent', ['campaign' => $campaign]))
        ->assertSuccessful()
        ->assertJsonPath('texts.fulltext_premium_required', false)
        ->assertJsonPath('texts.fulltext_premium_cta_url', null);
});

it('gates command center full-text search to premium campaigns while keeping name search working', function (string $query) {
    $this->asUser()->withCampaign(['boost_count' => 0]);
    $campaign = Campaign::findOrFail(1);
    Entity::addGlobalScope('premium-test-ordering', fn (Builder $q) => $q->reorder());
    $character = Character::factory()->create([
        'campaign_id' => $campaign->id,
        'name' => 'Gated Target',
    ]);
    $this->mock(AdminPageService::class, function ($mock) {
        $mock->shouldReceive('campaign')->andReturnSelf();
        $mock->shouldReceive('match')->andReturn([]);
    });

    $this->getJson(route('search.command', ['campaign' => $campaign, 'q' => $query, 'mode' => 'fulltext']))
        ->assertForbidden()
        ->assertJsonPath('premium_required', true)
        ->assertJsonPath('message', __('search/fulltext.premium'))
        ->assertJsonPath('results', [])
        ->assertJsonPath('pages', []);

    $this->getJson(route('search.command', ['campaign' => $campaign, 'q' => 'Gated', 'mode' => 'name']))
        ->assertSuccessful()
        ->assertJsonFragment(['id' => $character->entity->id, 'name' => 'Gated Target']);
})->with([
    'short query' => ['g'],
    'normal query' => ['needle'],
]);

it('shows premium upsell on standalone full-text search page for non-premium campaigns without querying search engine', function () {
    $this->asUser()->withCampaign(['boost_count' => 0]);
    $campaign = Campaign::findOrFail(1);

    $this->mock(EntitySearchService::class, function ($mock) {
        $mock->shouldNotReceive('search');
    });

    $this->get(route('search.fulltext', ['campaign' => $campaign, 'term' => 'needle']))
        ->assertSuccessful()
        ->assertSee(__('search/fulltext.premium'));
});

it('gates the full-text search API endpoint to premium campaigns while preserving authentication', function () {
    $this->asUser()->withCampaign(['boost_count' => 0]);
    $campaign = Campaign::findOrFail(1);
    $url = '/api/1.0/campaigns/' . $campaign->id . '/fulltext-search?term=needle';

    $user = auth()->user();
    auth()->forgetGuards();
    $this->getJson($url)->assertUnauthorized();

    Passport::actingAs($user, ['*']);
    $this->getJson($url)
        ->assertForbidden()
        ->assertJsonPath('message', __('search/fulltext.premium'));
});

it('removes Scout Searchable from Attribute and disables facetSearch in scout config', function () {
    expect(in_array(Searchable::class, class_uses_recursive(Attribute::class), true))->toBeFalse()
        ->and(config('scout.meilisearch.index-settings.entities.facetSearch'))->toBeFalse();
});

it('only marks Entity, Post, QuestElement, and TimelineElement searchable for premium campaigns', function () {
    $this->asUser()->withCampaign(['boost_count' => 0]);
    $nonPremiumCampaign = Campaign::findOrFail(1);

    $character = Character::factory()->create(['campaign_id' => $nonPremiumCampaign->id]);
    $entity = $character->entity;
    $post = Post::factory()->create(['entity_id' => $entity->id]);
    $quest = Quest::factory()->create(['campaign_id' => $nonPremiumCampaign->id]);
    $questElement = QuestElement::factory()->create(['quest_id' => $quest->id]);
    $timeline = Timeline::factory()->create(['campaign_id' => $nonPremiumCampaign->id]);
    $era = TimelineEra::factory()->create(['timeline_id' => $timeline->id]);
    $timelineElement = TimelineElement::factory()->create([
        'timeline_id' => $timeline->id,
        'era_id' => $era->id,
    ]);

    expect($entity->shouldBeSearchable())->toBeFalse()
        ->and($post->shouldBeSearchable())->toBeFalse()
        ->and($questElement->shouldBeSearchable())->toBeFalse()
        ->and($timelineElement->shouldBeSearchable())->toBeFalse();

    $nonPremiumCampaign->forceFill(['boost_count' => 4])->saveQuietly();
    $entity->unsetRelation('campaign');
    $post->unsetRelation('entity');
    $questElement->unsetRelation('quest');
    $timelineElement->unsetRelation('timeline');

    expect($entity->shouldBeSearchable())->toBeTrue()
        ->and($post->shouldBeSearchable())->toBeTrue()
        ->and($questElement->shouldBeSearchable())->toBeTrue()
        ->and($timelineElement->shouldBeSearchable())->toBeTrue();
});

it('queues IndexCampaignSearchJob when a campaign becomes premium and RemoveCampaignSearchJob when it loses premium', function () {
    Queue::fake();

    $this->asUser(true)->withCampaign(['boost_count' => 0]);
    $user = User::first();
    $user->forceFill(['booster_count' => 10])->save();
    $campaign = Campaign::findOrFail(1);

    app(BoostService::class)
        ->campaign($campaign)
        ->user($user)
        ->premium();

    Queue::assertPushed(IndexCampaignSearchJob::class, fn (IndexCampaignSearchJob $job) => $job->campaignId === $campaign->id);
    Queue::assertNotPushed(RemoveCampaignSearchJob::class);

    $firstBoost = CampaignBoost::where('campaign_id', $campaign->id)->firstOrFail();

    app(BoostService::class)
        ->campaign($campaign->fresh())
        ->user($user)
        ->unboost($firstBoost);

    Queue::assertPushed(RemoveCampaignSearchJob::class, fn (RemoveCampaignSearchJob $job) => $job->campaignId === $campaign->id);
});

it('queues IndexCampaignSearchJob when boost upgrades a campaign to premium and does not queue on non-premium transitions', function () {
    Queue::fake();

    $this->asUser(true)->withCampaign(['boost_count' => 0]);
    $user = User::first();
    $user->forceFill(['booster_count' => 10])->save();
    $campaign = Campaign::findOrFail(1);

    // 1 boost (boosted, not premium) -> should not dispatch IndexCampaignSearchJob
    app(BoostService::class)
        ->campaign($campaign)
        ->user($user)
        ->action('boost')
        ->boost();

    Queue::assertNotPushed(IndexCampaignSearchJob::class);

    // Add a second boost (still not premium: boost_count = 2)
    CampaignBoost::create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
    ]);
    $campaign->forceFill(['boost_count' => 2])->saveQuietly();

    // Upgrading to superboost adds 2 boosts -> crosses >= 4 (premium)
    app(BoostService::class)
        ->campaign($campaign->fresh())
        ->user($user)
        ->action('superboost')
        ->upgrade()
        ->boost();

    Queue::assertPushed(IndexCampaignSearchJob::class, fn (IndexCampaignSearchJob $job) => $job->campaignId === $campaign->id);

    // Unboosting removes the user's boosts -> drops below 4 (loses premium)
    $firstBoost = CampaignBoost::where('campaign_id', $campaign->id)->where('user_id', $user->id)->firstOrFail();
    app(BoostService::class)
        ->campaign($campaign->fresh())
        ->user($user)
        ->unboost($firstBoost);

    Queue::assertPushed(RemoveCampaignSearchJob::class, fn (RemoveCampaignSearchJob $job) => $job->campaignId === $campaign->id);
});

it('queues RemoveCampaignSearchJob when subscription ends', function () {
    Queue::fake();

    $this->asUser(true)->withCampaign(['boost_count' => 4]);
    $user = User::first();
    $role = new Role;
    $role->id = 5;
    $role->name = Pledge::ROLE;
    $role->display_name = 'Subscriber';
    $role->save();
    $user->roles()->syncWithoutDetaching([$role->id]);
    $campaign = Campaign::findOrFail(1);

    CampaignBoost::create([
        'campaign_id' => $campaign->id,
        'user_id' => $user->id,
    ]);
    $user->subscriptions()->delete();

    (new SubscriptionEndJob($user))->handle();

    Queue::assertPushed(RemoveCampaignSearchJob::class, fn (RemoveCampaignSearchJob $job) => $job->campaignId === $campaign->id);
});

it('indexes a premium campaign in IndexCampaignSearchJob and skips non-premium campaigns', function () {
    $this->asUser()->withCampaign(['boost_count' => 0]);
    $campaign = Campaign::findOrFail(1);

    $character = Character::factory()->create(['campaign_id' => $campaign->id]);
    $post = Post::factory()->create(['entity_id' => $character->entity->id]);
    $quest = Quest::factory()->create(['campaign_id' => $campaign->id]);
    $questElement = QuestElement::factory()->create(['quest_id' => $quest->id]);
    $timeline = Timeline::factory()->create(['campaign_id' => $campaign->id]);
    $era = TimelineEra::factory()->create(['timeline_id' => $timeline->id]);
    $timelineElement = TimelineElement::factory()->create([
        'timeline_id' => $timeline->id,
        'era_id' => $era->id,
    ]);

    config(['scout.queue' => true]);
    Queue::fake([MakeSearchable::class]);

    (new IndexCampaignSearchJob($campaign->id))->handle();
    Queue::assertNothingPushed();

    $campaign->forceFill(['boost_count' => 4])->saveQuietly();
    (new IndexCampaignSearchJob($campaign->id))->handle();

    Queue::assertPushed(MakeSearchable::class, 4);
});

it('removes a non-premium campaign from search in RemoveCampaignSearchJob and skips premium campaigns', function () {
    $this->asUser()->withCampaign(['boost_count' => 4]);
    $campaign = Campaign::findOrFail(1);
    config(['scout.driver' => 'meilisearch']);

    $cleanupMock = $this->mock(SearchCleanupService::class);
    $cleanupMock->shouldNotReceive('cleanup');

    (new RemoveCampaignSearchJob($campaign->id))->handle($cleanupMock);

    $campaign->forceFill(['boost_count' => 0])->saveQuietly();

    $cleanupMock = $this->mock(SearchCleanupService::class, function ($mock) use ($campaign) {
        $mock->shouldReceive('campaign')
            ->once()
            ->withArgs(fn (Campaign $arg) => $arg->id === $campaign->id)
            ->andReturnSelf();
        $mock->shouldReceive('cleanup')->once();
    });

    (new RemoveCampaignSearchJob($campaign->id))->handle($cleanupMock);
});

it('only imports premium campaign entities when running Entity::makeAllSearchable()', function () {
    $this->asUser()->withCampaign(['boost_count' => 0])->withCampaigns(['boost_count' => 4]);

    $freeCampaign = Campaign::findOrFail(1);
    $premiumCampaign = Campaign::findOrFail(2);

    $freeEntity = Character::factory()->create(['campaign_id' => $freeCampaign->id])->entity;
    $premiumEntity = Character::factory()->create(['campaign_id' => $premiumCampaign->id])->entity;

    config(['scout.queue' => true]);
    Queue::fake([MakeSearchable::class]);

    Entity::makeAllSearchable();

    Queue::assertPushed(MakeSearchable::class, function (MakeSearchable $job) use ($premiumEntity, $freeEntity) {
        $ids = $job->models->pluck('id')->all();

        return in_array($premiumEntity->id, $ids, true)
            && ! in_array($freeEntity->id, $ids, true);
    });
});
