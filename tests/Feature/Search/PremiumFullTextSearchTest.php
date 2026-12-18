<?php

use App\Http\Middleware\ReplicationSwitcher;
use App\Jobs\Search\IndexCampaignSearchJob;
use App\Jobs\Search\MakeSearchable;
use App\Jobs\Search\RemoveCampaignSearchJob;
use App\Jobs\Search\RemoveFromSearch;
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
use App\Services\Search\SearchIndex;
use App\Services\Search\ShardedMeilisearchEngine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use Laravel\Scout\Searchable;
use Meilisearch\Client;
use Meilisearch\Contracts\SearchQuery;
use Meilisearch\Endpoints\Indexes;

beforeEach(function () {
    $this->withoutMiddleware(ReplicationSwitcher::class);
    config([
        'scout.search_maintenance' => false,
        'entities.fulltext_premium_only' => true,
    ]);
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

it('removes Scout Searchable from Attribute and disables facetSearch across all shard configs', function () {
    expect(in_array(Searchable::class, class_uses_recursive(Attribute::class), true))->toBeFalse()
        ->and(SearchIndex::all())->toHaveCount(8);

    foreach (SearchIndex::all() as $shardIndex) {
        expect(config("scout.meilisearch.index-settings.{$shardIndex}.facetSearch"))->toBeFalse()
            ->and(config("scout.meilisearch.index-settings.{$shardIndex}.filterableAttributes"))->toBe(['campaign_id']);
    }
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

it('shards index names by campaign id modulo 8 across SearchIndex and models', function () {
    expect(SearchIndex::forCampaign(0))->toBe('entities_0')
        ->and(SearchIndex::forCampaign(1))->toBe('entities_1')
        ->and(SearchIndex::forCampaign(8))->toBe('entities_0')
        ->and(SearchIndex::forCampaign(19))->toBe('entities_3');

    $this->asUser()->withCampaign(['boost_count' => 4]);
    $campaign = Campaign::findOrFail(1);
    $campaign->id = 11; // 11 % 8 = 3

    $entity = new Entity(['campaign_id' => 11]);
    $entity->setRelation('campaign', $campaign);

    $post = new Post(['entity_id' => 1]);
    $post->setRelation('entity', $entity);

    $quest = new Quest(['campaign_id' => 11]);
    $quest->setRelation('entity', $entity);
    $questElement = new QuestElement(['quest_id' => 1]);
    $questElement->setRelation('quest', $quest);

    $timeline = new Timeline(['campaign_id' => 11]);
    $timeline->setRelation('entity', $entity);
    $timelineElement = new TimelineElement(['timeline_id' => 1]);
    $timelineElement->setRelation('timeline', $timeline);

    expect($entity->searchableAs())->toBe('entities_3')
        ->and($post->searchableAs())->toBe('entities_3')
        ->and($questElement->searchableAs())->toBe('entities_3')
        ->and($timelineElement->searchableAs())->toBe('entities_3');
});

it('routes mixed-campaign updates in ShardedMeilisearchEngine to their respective shards', function () {
    $this->asUser()->withCampaign(['boost_count' => 4])->withCampaigns(['boost_count' => 4]);

    $entity1 = Character::factory()->create(['campaign_id' => 1])->entity;
    $entity2 = Character::factory()->create(['campaign_id' => 2])->entity;

    $index1 = Mockery::mock(Indexes::class);
    $index1->shouldReceive('addDocuments')
        ->once()
        ->withArgs(fn (array $docs) => count($docs) === 1 && $docs[0]['campaign_id'] === 1);

    $index2 = Mockery::mock(Indexes::class);
    $index2->shouldReceive('addDocuments')
        ->once()
        ->withArgs(fn (array $docs) => count($docs) === 1 && $docs[0]['campaign_id'] === 2);

    $client = Mockery::mock(Client::class);
    $client->shouldReceive('index')->once()->with('entities_1')->andReturn($index1);
    $client->shouldReceive('index')->once()->with('entities_2')->andReturn($index2);

    $engine = new ShardedMeilisearchEngine($client);
    $engine->update(new Collection([$entity1, $entity2]));
});

it('preserves shard index names across RemoveFromSearch serialization and deletes per shard', function () {
    $this->asUser()->withCampaign(['boost_count' => 4])->withCampaigns(['boost_count' => 4]);

    $entity1 = Character::factory()->create(['campaign_id' => 1])->entity;
    $entity2 = Character::factory()->create(['campaign_id' => 2])->entity;

    $job = unserialize(serialize(new RemoveFromSearch(new Collection([$entity1, $entity2]))));

    config(['scout.driver' => 'meilisearch']);

    $index1 = Mockery::mock(Indexes::class);
    $index1->shouldReceive('deleteDocuments')
        ->once()
        ->with([$entity1->getScoutKey()]);

    $index2 = Mockery::mock(Indexes::class);
    $index2->shouldReceive('deleteDocuments')
        ->once()
        ->with([$entity2->getScoutKey()]);

    $client = Mockery::mock(Client::class);
    $client->shouldReceive('index')->once()->with('entities_1')->andReturn($index1);
    $client->shouldReceive('index')->once()->with('entities_2')->andReturn($index2);
    $this->app->instance(Client::class, $client);

    $job->handle();
});

it('queries the campaign shard index in EntitySearchService::searchWithSnippets', function () {
    $this->asUser()->withCampaign(['boost_count' => 4]);
    $campaign = Campaign::findOrFail(1);
    $expectedShard = SearchIndex::forCampaign($campaign->id);

    $capturedUids = [];
    $service = new class($capturedUids) extends EntitySearchService
    {
        public function __construct(private array &$capturedUids) {}

        protected function runMultiSearch(array $queries): array
        {
            foreach ($queries as $query) {
                if ($query instanceof SearchQuery) {
                    $this->capturedUids[] = $query->toArray()['indexUid'];
                }
            }

            return ['results' => [['hits' => []]]];
        }
    };

    $service->campaign($campaign)->searchWithSnippets('needle');

    expect($capturedUids)->toBe([$expectedShard]);
});

it('allows non-premium campaigns to use full-text search when fulltext_premium_only is false', function () {
    config(['entities.fulltext_premium_only' => false]);

    $this->asUser()->withCampaign(['boost_count' => 0]);
    $campaign = Campaign::findOrFail(1);

    expect(config('entities.fulltext_premium_only'))->toBeFalse()
        ->and($campaign->canUseFullTextSearch())->toBeTrue();

    $this->getJson(route('search.recent', ['campaign' => $campaign]))
        ->assertSuccessful()
        ->assertJsonPath('texts.fulltext_premium_required', false);

    $stubService = new class extends EntitySearchService
    {
        public function search(?string $term = null, ?string $term2 = null): array
        {
            $this->pages = 1;

            return [];
        }

        protected function runMultiSearch(array $queries): array
        {
            return ['results' => [['hits' => []]]];
        }
    };
    $this->app->instance(EntitySearchService::class, $stubService);

    $this->getJson(route('search.command', ['campaign' => $campaign, 'q' => 'needle', 'mode' => 'fulltext']))
        ->assertSuccessful()
        ->assertJsonMissingPath('premium_required');

    $this->get(route('search.fulltext', ['campaign' => $campaign, 'term' => 'needle']))
        ->assertSuccessful()
        ->assertDontSee(__('search/fulltext.premium'));

    $user = auth()->user();
    Passport::actingAs($user, ['*']);
    $this->getJson('/api/1.0/campaigns/' . $campaign->id . '/fulltext-search?term=needle')
        ->assertSuccessful();
});

it('indexes all campaigns and skips boost transition search jobs when fulltext_premium_only is false', function () {
    config(['entities.fulltext_premium_only' => false]);
    Queue::fake();

    $this->asUser(true)->withCampaign(['boost_count' => 0])->withCampaigns(['boost_count' => 4]);
    $user = User::first();
    $user->forceFill(['booster_count' => 10])->save();
    $freeCampaign = Campaign::findOrFail(1);
    $premiumCampaign = Campaign::findOrFail(2);

    $freeEntity = Character::factory()->create(['campaign_id' => $freeCampaign->id])->entity;
    $premiumEntity = Character::factory()->create(['campaign_id' => $premiumCampaign->id])->entity;

    expect($freeEntity->shouldBeSearchable())->toBeTrue();

    config(['scout.queue' => true]);
    Entity::makeAllSearchable();

    Queue::assertPushed(MakeSearchable::class, function (MakeSearchable $job) use ($freeEntity, $premiumEntity) {
        $ids = $job->models->pluck('id')->all();

        return in_array($freeEntity->id, $ids, true)
            && in_array($premiumEntity->id, $ids, true);
    });

    app(BoostService::class)
        ->campaign($freeCampaign)
        ->user($user)
        ->premium();

    $firstBoost = CampaignBoost::where('campaign_id', $freeCampaign->id)->firstOrFail();

    app(BoostService::class)
        ->campaign($freeCampaign->fresh())
        ->user($user)
        ->unboost($firstBoost);

    Queue::assertNotPushed(IndexCampaignSearchJob::class);
    Queue::assertNotPushed(RemoveCampaignSearchJob::class);

    $cleanupMock = $this->mock(SearchCleanupService::class);
    $cleanupMock->shouldNotReceive('cleanup');
    (new RemoveCampaignSearchJob($freeCampaign->id))->handle($cleanupMock);
});

it('sanitizes and truncates entry text in toSearchableArray across indexed models', function () {
    $this->asUser()->withCampaign(['boost_count' => 4]);
    $campaign = Campaign::findOrFail(1);

    $character = Character::factory()->create(['campaign_id' => $campaign->id]);
    $entity = $character->entity;
    $entity->entry = '<p>hello</p><p>world</p>';
    expect($entity->toSearchableArray()['entry'])->toBe('hello world');

    $entity->entry = null;
    expect($entity->toSearchableArray()['entry'])->toBe('');

    $post = Post::factory()->create(['entity_id' => $entity->id, 'entry' => '<p>hello</p><p>world</p>']);
    expect($post->toSearchableArray()['entry'])->toBe('hello world');

    $post->entry = null;
    expect($post->toSearchableArray()['entry'])->toBe('');

    $quest = Quest::factory()->create(['campaign_id' => $campaign->id]);
    $questElement = QuestElement::factory()->create(['quest_id' => $quest->id, 'entry' => '<p>hello</p><p>world</p>']);
    expect($questElement->toSearchableArray()['entry'])->toBe('hello world');

    $questElement->entry = null;
    expect($questElement->toSearchableArray()['entry'])->toBe('');

    $timeline = Timeline::factory()->create(['campaign_id' => $campaign->id]);
    $era = TimelineEra::factory()->create(['timeline_id' => $timeline->id]);
    $timelineElement = TimelineElement::factory()->create([
        'timeline_id' => $timeline->id,
        'era_id' => $era->id,
        'entry' => '<p>hello</p><p>world</p>',
    ]);
    expect($timelineElement->toSearchableArray()['entry'])->toBe('hello world');

    $timelineElement->entry = null;
    expect($timelineElement->toSearchableArray()['entry'])->toBe('');
});
