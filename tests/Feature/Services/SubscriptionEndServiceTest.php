<?php

use App\Jobs\SubscriptionEndJob;
use App\Models\Pledge;
use App\Models\User;
use App\Services\Subscription\SubscriptionEndService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Cashier\Subscription;

beforeEach(function (): void {
    Queue::fake();
});

it('ends subscriptions that have been past_due longer than the grace period', function (): void {
    $user = User::factory()->create(['pledge' => Pledge::OWLBEAR]);
    $subscription = Subscription::create([
        'user_id' => $user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_stale_past_due',
        'stripe_status' => 'past_due',
        'stripe_price' => 'price_owlbear_yearly',
        'quantity' => 1,
    ]);
    DB::table('subscriptions')
        ->where('id', $subscription->id)
        ->update(['updated_at' => now()->subDays(SubscriptionEndService::PAST_DUE_GRACE_DAYS + 1)]);

    $count = app(SubscriptionEndService::class)->run();

    expect($count)->toBe(1);
    Queue::assertPushed(SubscriptionEndJob::class, fn (SubscriptionEndJob $job): bool => $job->userId === $user->id);
});

it('keeps subscriptions that became past_due within the grace period', function (): void {
    $user = User::factory()->create(['pledge' => Pledge::OWLBEAR]);
    $subscription = Subscription::create([
        'user_id' => $user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_recent_past_due',
        'stripe_status' => 'past_due',
        'stripe_price' => 'price_owlbear_monthly',
        'quantity' => 1,
    ]);
    DB::table('subscriptions')
        ->where('id', $subscription->id)
        ->update(['updated_at' => now()->subDays(SubscriptionEndService::PAST_DUE_GRACE_DAYS - 5)]);

    $count = app(SubscriptionEndService::class)->run();

    expect($count)->toBe(0);
    Queue::assertNotPushed(SubscriptionEndJob::class);
});

it('ends unpaid and canceled subscriptions without a future grace period', function (string $status): void {
    $user = User::factory()->create(['pledge' => Pledge::OWLBEAR]);
    Subscription::create([
        'user_id' => $user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_' . $status,
        'stripe_status' => $status,
        'stripe_price' => 'price_owlbear_monthly',
        'quantity' => 1,
    ]);

    $count = app(SubscriptionEndService::class)->run();

    expect($count)->toBe(1);
    Queue::assertPushed(SubscriptionEndJob::class, fn (SubscriptionEndJob $job): bool => $job->userId === $user->id);
})->with(['unpaid', 'canceled']);

it('keeps active and trialing subscriptions', function (string $status): void {
    $user = User::factory()->create(['pledge' => Pledge::OWLBEAR]);
    Subscription::create([
        'user_id' => $user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_' . $status,
        'stripe_status' => $status,
        'stripe_price' => 'price_owlbear_monthly',
        'quantity' => 1,
    ]);

    $count = app(SubscriptionEndService::class)->run();

    expect($count)->toBe(0);
    Queue::assertNotPushed(SubscriptionEndJob::class);
})->with(['active', 'trialing']);
