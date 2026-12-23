<?php

use App\Http\Requests\SubscriptionCancel;
use App\Jobs\Emails\SubscriptionCancelEmailJob;
use App\Jobs\SubscriptionEndJob;
use App\Models\Pledge;
use App\Models\Role;
use App\Models\SubscriptionCancellation;
use App\Models\User;
use App\Services\Subscription\CancellationService;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Laravel\Cashier\Subscription;

beforeEach(function (): void {
    if (! Schema::hasTable('subscription_cancellations')) {
        Schema::create('subscription_cancellations', function ($table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->string('reason')->nullable();
            $table->string('secondary')->nullable();
            $table->text('custom')->nullable();
            $table->string('tier');
            $table->string('new_tier')->nullable();
            $table->unsignedInteger('duration');
            $table->timestamps();
        });
    }
});

function createActiveSubscriber(): array
{
    $role = Role::where('name', Pledge::ROLE)->first() ?? Role::forceCreate(['name' => Pledge::ROLE, 'display_name' => 'Subscriber']);

    $user = User::factory()->create([
        'pledge' => Pledge::OWLBEAR,
    ]);
    $user->roles()->attach($role->id);

    $subscription = Subscription::forceCreate([
        'user_id' => $user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_' . uniqid(),
        'stripe_status' => 'active',
        'stripe_price' => 'price_owl_y_' . uniqid(),
        'quantity' => 1,
        'paused_until' => Carbon::now()->addMonth(),
        'created_at' => Carbon::now()->subMonths(2),
        'updated_at' => Carbon::now()->subMonths(2),
    ]);

    return [$user, $subscription];
}

it('preserves the subscription and rethrows when stripe cancellation fails outside local environment', function () {
    Bus::fake();

    [$user, $subscription] = createActiveSubscriber();

    $service = Mockery::mock(CancellationService::class)->makePartial()->shouldAllowMockingProtectedMethods();
    $service->shouldReceive('cancelSubscription')
        ->once()
        ->andThrow(new RuntimeException('Stripe API error'));

    expect(fn () => $service->user($user)->request(new SubscriptionCancel)->cancel())
        ->toThrow(RuntimeException::class, 'Stripe API error');

    expect($subscription->fresh())->not->toBeNull();
    expect($subscription->fresh()->getAttribute('paused_until'))->not->toBeNull();
    expect($user->fresh()->subscribed('kanka'))->toBeTrue();
    expect(SubscriptionCancellation::count())->toBe(0);

    Bus::assertNotDispatched(SubscriptionCancelEmailJob::class);
    Bus::assertNotDispatched(SubscriptionEndJob::class);
});

it('cancels the subscription, clears paused_until, records cancellation, and schedules end job', function () {
    Bus::fake();

    [$user, $subscription] = createActiveSubscriber();
    $endsAt = Carbon::now()->addMonths(10)->startOfSecond();

    $service = Mockery::mock(CancellationService::class)->makePartial()->shouldAllowMockingProtectedMethods();
    $service->shouldReceive('cancelSubscription')
        ->once()
        ->andReturnUsing(function (Subscription $sub) use ($endsAt) {
            $sub->ends_at = $endsAt;
            $sub->save();
        });

    $request = SubscriptionCancel::create('/settings/subscription/cancel', 'POST', [
        'reason' => 'too_expensive',
    ]);

    $service->user($user)->request($request)->cancel();

    expect($subscription->fresh()->getAttribute('paused_until'))->toBeNull();
    expect(SubscriptionCancellation::where('user_id', $user->id)->where('reason', 'too_expensive')->exists())->toBeTrue();

    Bus::assertDispatched(SubscriptionCancelEmailJob::class);
    Bus::assertDispatched(SubscriptionEndJob::class, function (SubscriptionEndJob $job) use ($user, $endsAt) {
        return $job->userId === $user->id
            && $job->delay instanceof Carbon
            && $job->delay->timestamp === $endsAt->timestamp;
    });
});

it('deletes the local subscription on failure when running in local environment', function () {
    Bus::fake();

    $this->app->detectEnvironment(fn () => 'local');

    [$user, $subscription] = createActiveSubscriber();

    $service = Mockery::mock(CancellationService::class)->makePartial()->shouldAllowMockingProtectedMethods();
    $service->shouldReceive('cancelSubscription')
        ->once()
        ->andThrow(new RuntimeException('No such subscription in Stripe'));

    $service->user($user)->request(new SubscriptionCancel)->cancel();

    expect($subscription->fresh())->toBeNull();
});

it('is a no-op when the subscription is already cancelled on grace period', function () {
    Bus::fake();

    [$user, $subscription] = createActiveSubscriber();
    $subscription->ends_at = Carbon::now()->addDays(10);
    $subscription->save();

    $service = Mockery::mock(CancellationService::class)->makePartial()->shouldAllowMockingProtectedMethods();
    $service->shouldNotReceive('cancelSubscription');

    $service->user($user)->request(new SubscriptionCancel)->cancel();

    expect(SubscriptionCancellation::count())->toBe(0);
    Bus::assertNotDispatched(SubscriptionCancelEmailJob::class);
    Bus::assertNotDispatched(SubscriptionEndJob::class);
});

it('only cancels once when called twice in a row on an active subscription', function () {
    Bus::fake();

    [$user, $subscription] = createActiveSubscriber();
    $endsAt = Carbon::now()->addMonths(10)->startOfSecond();

    $service = Mockery::mock(CancellationService::class)->makePartial()->shouldAllowMockingProtectedMethods();
    $service->shouldReceive('cancelSubscription')
        ->once()
        ->andReturnUsing(function (Subscription $sub) use ($endsAt) {
            $sub->ends_at = $endsAt;
            $sub->save();
        });

    $request = SubscriptionCancel::create('/settings/subscription/cancel', 'POST', [
        'reason' => 'too_expensive',
    ]);

    $service->user($user)->request($request)->cancel();
    $service->user($user)->request($request)->cancel();

    expect(SubscriptionCancellation::where('user_id', $user->id)->count())->toBe(1);
    Bus::assertDispatchedTimes(SubscriptionCancelEmailJob::class, 1);
    Bus::assertDispatchedTimes(SubscriptionEndJob::class, 1);
});

it('exits cleanly without cancelling when the cache lock times out', function () {
    Bus::fake();

    [$user] = createActiveSubscriber();

    $lock = Mockery::mock(Lock::class);
    $lock->shouldReceive('block')
        ->once()
        ->with(15, Mockery::type('callable'))
        ->andThrow(new LockTimeoutException);

    Cache::shouldReceive('lock')
        ->once()
        ->with('subscription:cancel:' . $user->id, 30)
        ->andReturn($lock);

    $service = Mockery::mock(CancellationService::class)->makePartial()->shouldAllowMockingProtectedMethods();
    $service->shouldNotReceive('cancelSubscription');

    $service->user($user)->request(new SubscriptionCancel)->cancel();

    expect(SubscriptionCancellation::count())->toBe(0);
    Bus::assertNotDispatched(SubscriptionCancelEmailJob::class);
    Bus::assertNotDispatched(SubscriptionEndJob::class);
});
