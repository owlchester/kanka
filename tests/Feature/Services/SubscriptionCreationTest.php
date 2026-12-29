<?php

use App\Enums\PricingPeriod;
use App\Exceptions\TranslatableException;
use App\Http\Controllers\Settings\SubscriptionController;
use App\Models\Tier;
use App\Models\TierPrice;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Laravel\Cashier\Exceptions\IncompletePayment;
use Laravel\Cashier\Payment;
use Laravel\Cashier\Subscription;

beforeEach(function (): void {
    config(['services.stripe.lock_store' => 'array', 'services.stripe.enabled' => true]);
    Queue::fake();
    $this->user = User::factory()->create(['stripe_id' => 'cus_duplicate_test']);
    $this->tier = Tier::factory()->create();
    $this->price = TierPrice::factory()->create(['tier_id' => $this->tier->id, 'currency' => $this->user->currency()]);
});

it('rejects an overlapping checkout before making payment changes', function (): void {
    $lock = Cache::store('array')->lock('subscription:user:' . $this->user->id, 600);
    expect($lock->get())->toBeTrue();

    try {
        $this->actingAs($this->user)
            ->post(route('settings.subscription.subscribe', $this->tier), ['payment_id' => 'pm_test'])
            ->assertRedirect(route('settings.subscription'))
            ->assertSessionHas('error_raw', __('subscription.errors.pending'));
    } finally {
        $lock->release();
    }
});

it('reloads subscriptions and treats an already completed checkout as a no-op', function (): void {
    $this->user->load('subscriptions');
    Subscription::create([
        'user_id' => $this->user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_existing',
        'stripe_status' => 'active',
        'stripe_price' => $this->price->stripe_id,
        'quantity' => 1,
    ]);

    (new SubscriptionService)->user($this->user)->tier($this->tier)
        ->period(PricingPeriod::Monthly)->subscribe('pm_test')->finish();

    expect(Subscription::count())->toBe(1);
    Queue::assertNothingPushed();
    expect(Cache::store('array')->lock('subscription:user:' . $this->user->id, 600)->get(fn () => true))->toBeTrue();
});

it('redirects completed checkout retries without recording another purchase', function (): void {
    $this->user->subscriptions()->create([
        'type' => 'kanka',
        'stripe_id' => 'sub_existing',
        'stripe_status' => 'active',
        'stripe_price' => $this->price->stripe_id,
        'quantity' => 1,
    ]);

    $this->actingAs($this->user)
        ->post(route('settings.subscription.subscribe', $this->tier), ['payment_id' => 'pm_test'])
        ->assertRedirect(route('settings.subscription'))
        ->assertSessionMissing(SubscriptionController::SUCCESS_SESSION_KEY)
        ->assertSessionMissing('sub_tracking')
        ->assertSessionMissing('sub_id');

    Queue::assertNothingPushed();
});

it('does not create a replacement for a non-terminal subscription and releases the lock on failure', function (string $status): void {
    Subscription::create([
        'user_id' => $this->user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_existing',
        'stripe_status' => $status,
        'stripe_price' => 'price_other',
        'quantity' => 1,
    ]);

    expect(fn () => (new SubscriptionService)->user($this->user)->tier($this->tier)
        ->period(PricingPeriod::Monthly)->subscribe('pm_test'))
        ->toThrow(TranslatableException::class);

    expect(Subscription::count())->toBe(1);
    expect(Cache::store('array')->lock('subscription:user:' . $this->user->id, 600)->get(fn () => true))->toBeTrue();
})->with(['incomplete', 'past_due', 'unpaid', 'paused']);

it('uses pending_if_incomplete when swapping to yearly and validates incomplete payment if price did not change', function (): void {
    $yearlyPrice = TierPrice::factory()->create([
        'tier_id' => $this->tier->id,
        'currency' => $this->user->currency(),
        'period' => PricingPeriod::Yearly,
        'stripe_id' => 'price_yearly_swap',
    ]);

    Subscription::create([
        'user_id' => $this->user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_monthly_active',
        'stripe_status' => 'active',
        'stripe_price' => $this->price->stripe_id,
        'quantity' => 1,
    ]);

    $payment = Mockery::mock(Payment::class);
    $payment->shouldReceive('validate')->once()->andThrow(
        IncompletePayment::paymentMethodRequired($payment)
    );

    $subscriptionMock = Mockery::mock(Subscription::class)->makePartial();
    $subscriptionMock->stripe_price = $this->price->stripe_id;
    $subscriptionMock->shouldReceive('pendingIfPaymentFails')->once()->andReturnSelf();
    $subscriptionMock->shouldReceive('swapAndInvoice')->once()->with($yearlyPrice->stripe_id, [])->andReturnSelf();
    $subscriptionMock->shouldReceive('latestPayment')->once()->andReturn($payment);

    $userMock = Mockery::mock($this->user)->makePartial();
    $userMock->shouldReceive('refresh')->once()->andReturnSelf();
    $userMock->shouldReceive('subscribed')->with('kanka')->andReturnTrue();
    $userMock->shouldReceive('subscription')->with('kanka')->andReturn($subscriptionMock);

    expect(fn () => (new SubscriptionService)->user($userMock)->tier($this->tier)
        ->period(PricingPeriod::Yearly)->subscribe('pm_test'))
        ->toThrow(IncompletePayment::class);
});

it('throws pending error if a pending_if_incomplete swap leaves the old price without an actionable payment', function (): void {
    $yearlyPrice = TierPrice::factory()->create([
        'tier_id' => $this->tier->id,
        'currency' => $this->user->currency(),
        'period' => PricingPeriod::Yearly,
        'stripe_id' => 'price_yearly_pending',
    ]);

    Subscription::create([
        'user_id' => $this->user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_monthly_pending',
        'stripe_status' => 'active',
        'stripe_price' => $this->price->stripe_id,
        'quantity' => 1,
    ]);

    $subscriptionMock = Mockery::mock(Subscription::class)->makePartial();
    $subscriptionMock->stripe_price = $this->price->stripe_id;
    $subscriptionMock->shouldReceive('pendingIfPaymentFails')->once()->andReturnSelf();
    $subscriptionMock->shouldReceive('swapAndInvoice')->once()->with($yearlyPrice->stripe_id, [])->andReturnSelf();
    $subscriptionMock->shouldReceive('latestPayment')->once()->andReturnNull();

    $userMock = Mockery::mock($this->user)->makePartial();
    $userMock->shouldReceive('refresh')->once()->andReturnSelf();
    $userMock->shouldReceive('subscribed')->with('kanka')->andReturnTrue();
    $userMock->shouldReceive('subscription')->with('kanka')->andReturn($subscriptionMock);

    expect(fn () => (new SubscriptionService)->user($userMock)->tier($this->tier)
        ->period(PricingPeriod::Yearly)->subscribe('pm_test'))
        ->toThrow(TranslatableException::class);
});

it('completes a swap immediately when pending_if_incomplete succeeds and updates stripe_price', function (): void {
    $yearlyPrice = TierPrice::factory()->create([
        'tier_id' => $this->tier->id,
        'currency' => $this->user->currency(),
        'period' => PricingPeriod::Yearly,
        'stripe_id' => 'price_yearly_ok',
    ]);

    Subscription::create([
        'user_id' => $this->user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_monthly_ok',
        'stripe_status' => 'active',
        'stripe_price' => $this->price->stripe_id,
        'quantity' => 1,
    ]);

    $subscriptionMock = Mockery::mock(Subscription::class)->makePartial();
    $subscriptionMock->stripe_price = $this->price->stripe_id;
    $subscriptionMock->shouldReceive('pendingIfPaymentFails')->once()->andReturnSelf();
    $subscriptionMock->shouldReceive('swapAndInvoice')
        ->once()
        ->with($yearlyPrice->stripe_id, [])
        ->andReturnUsing(function () use ($subscriptionMock, $yearlyPrice) {
            $subscriptionMock->stripe_price = $yearlyPrice->stripe_id;

            return $subscriptionMock;
        });
    $subscriptionMock->shouldNotReceive('latestPayment');

    $userMock = Mockery::mock($this->user)->makePartial();
    $userMock->shouldReceive('refresh')->once()->andReturnSelf();
    $userMock->shouldReceive('subscribed')->with('kanka')->andReturnTrue();
    $userMock->shouldReceive('subscription')->with('kanka')->andReturn($subscriptionMock);

    $service = (new SubscriptionService)->user($userMock)->tier($this->tier)
        ->period(PricingPeriod::Yearly)->subscribe('pm_test');

    expect($service->alreadyCompleted())->toBeFalse();
});
