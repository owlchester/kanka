<?php

use App\Enums\PricingPeriod;
use App\Models\Pledge;
use App\Models\Role;
use App\Models\Tier;
use App\Models\TierPrice;
use App\Models\User;
use App\Services\Subscription\CouponService;
use App\Services\SubscriptionService;
use App\Services\SubscriptionUpgradeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Laravel\Cashier\Subscription;

afterEach(function (): void {
    Carbon::setTestNow();
});

it('shows the cyber monday banner to non-subscribers during the 48-hour window', function (string $timestamp, bool $visible): void {
    config(['services.stripe.enabled' => true]);
    Carbon::setTestNow(Carbon::parse($timestamp, 'UTC'));

    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->get(route('settings.subscription'))
        ->assertOk();

    if ($visible) {
        $response->assertSee('CYBER26')
            ->assertSee('25%');
    } else {
        $response->assertDontSee('CYBER26');
    }
})->with([
    'just before start' => ['2026-11-29 23:59:59', false],
    'at start' => ['2026-11-30 00:00:00', true],
    'just before end' => ['2026-12-01 23:59:59', true],
    'at end' => ['2026-12-02 00:00:00', false],
]);

it('hides the cyber monday banner for active subscribers and trial users', function (): void {
    config(['services.stripe.enabled' => true]);
    Carbon::setTestNow(Carbon::parse('2026-11-30 12:00:00', 'UTC'));

    $role = Role::where('name', Pledge::ROLE)->first() ?? Role::forceCreate(['name' => Pledge::ROLE, 'display_name' => 'Subscriber']);
    $subscriber = User::factory()->create();
    $subscriber->roles()->attach($role->id);

    $this->actingAs($subscriber)
        ->get(route('settings.subscription'))
        ->assertOk()
        ->assertDontSee('CYBER26');

    $trialUser = User::factory()->create(['trial_ends_at' => now()->addDays(7)]);

    $this->actingAs($trialUser)
        ->get(route('settings.subscription'))
        ->assertOk()
        ->assertDontSee('CYBER26');
});

it('determines coupon eligibility based on current plan and target period', function (): void {
    $wyvern = Tier::factory()->create(['code' => 'wyvern', 'name' => 'Wyvern']);
    $monthlyPrice = TierPrice::factory()->for($wyvern)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Monthly,
        'stripe_id' => 'price_wyvern_monthly',
    ]);
    $yearlyPrice = TierPrice::factory()->for($wyvern)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Yearly,
        'stripe_id' => 'price_wyvern_yearly',
    ]);

    // Non-subscriber
    $nonSubscriber = User::factory()->create(['settings' => ['currency' => 'usd']]);
    $service = new SubscriptionService;

    expect($service->user($nonSubscriber)->tier($wyvern)->yearly()->canUseCoupon())->toBeTrue()
        ->and($service->user($nonSubscriber)->tier($wyvern)->monthly()->canUseCoupon())->toBeFalse();

    // Monthly subscriber
    $monthlyUser = User::factory()->create(['settings' => ['currency' => 'usd'], 'pledge' => 'Wyvern']);
    Subscription::forceCreate([
        'user_id' => $monthlyUser->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_monthly',
        'stripe_status' => 'active',
        'stripe_price' => $monthlyPrice->stripe_id,
        'quantity' => 1,
    ]);

    expect($service->user($monthlyUser)->tier($wyvern)->yearly()->canUseCoupon())->toBeTrue()
        ->and($service->user($monthlyUser)->tier($wyvern)->monthly()->canUseCoupon())->toBeFalse();

    // Yearly subscriber
    $yearlyUser = User::factory()->create(['settings' => ['currency' => 'usd'], 'pledge' => 'Wyvern']);
    Subscription::forceCreate([
        'user_id' => $yearlyUser->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_yearly',
        'stripe_status' => 'active',
        'stripe_price' => $yearlyPrice->stripe_id,
        'quantity' => 1,
    ]);

    expect($service->user($yearlyUser)->tier($wyvern)->yearly()->canUseCoupon())->toBeFalse()
        ->and($service->user($yearlyUser)->tier($wyvern)->monthly()->canUseCoupon())->toBeFalse();
});

it('shows the coupon input in the checkout modal for monthly-to-yearly switchers and hides it for yearly subscribers', function (bool $isMonthlySub): void {
    config(['services.stripe.enabled' => true]);

    $wyvern = Tier::factory()->create(['code' => 'wyvern', 'name' => 'Wyvern']);
    $elemental = Tier::factory()->create(['code' => 'elemental', 'name' => 'Elemental']);

    $wyvernMonthly = TierPrice::factory()->for($wyvern)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Monthly,
        'cost' => 9.99,
        'stripe_id' => 'price_wyvern_m',
    ]);
    $wyvernYearly = TierPrice::factory()->for($wyvern)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Yearly,
        'cost' => 99.99,
        'stripe_id' => 'price_wyvern_y',
    ]);
    TierPrice::factory()->for($elemental)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Yearly,
        'cost' => 199.99,
        'stripe_id' => 'price_elemental_y',
    ]);

    $user = User::factory()->create([
        'stripe_id' => 'cus_modal_test',
        'settings' => ['currency' => 'usd'],
        'pledge' => 'Wyvern',
    ]);
    Subscription::forceCreate([
        'user_id' => $user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_modal_test',
        'stripe_status' => 'active',
        'stripe_price' => $isMonthlySub ? $wyvernMonthly->stripe_id : $wyvernYearly->stripe_id,
        'quantity' => 1,
    ]);

    $userMock = Mockery::mock($user)->makePartial();
    $userMock->shouldReceive('hasPaymentMethod')->andReturnFalse();
    $userMock->shouldReceive('createSetupIntent')->andReturn((object) ['client_secret' => 'seti_secret']);

    $upgradeMock = $this->mock(SubscriptionUpgradeService::class);
    $upgradeMock->shouldReceive('user')->andReturnSelf();
    $upgradeMock->shouldReceive('tier')->andReturnSelf();
    $upgradeMock->shouldReceive('period')->andReturnSelf();
    $upgradeMock->shouldReceive('upgradePrice')->andReturn(99.99);

    $response = $this->actingAs($userMock)
        ->get(route('settings.subscription.change', ['tier' => $elemental, 'period' => 'yearly']))
        ->assertOk();

    if ($isMonthlySub) {
        $response->assertSee('id="coupon-check"', false);
    } else {
        $response->assertDontSee('id="coupon-check"', false);
    }
})->with([
    'monthly subscriber' => true,
    'yearly subscriber' => false,
]);

it('passes the coupon to swapAndInvoice for monthly-to-yearly switches and omits it for yearly subscribers', function (bool $isMonthlySub): void {
    config(['services.stripe.lock_store' => 'array']);
    Queue::fake();
    Cache::store('array')->flush();

    $wyvern = Tier::factory()->create(['code' => 'wyvern', 'name' => 'Wyvern']);
    $elemental = Tier::factory()->create(['code' => 'elemental', 'name' => 'Elemental']);

    $wyvernMonthly = TierPrice::factory()->for($wyvern)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Monthly,
        'stripe_id' => 'price_wyvern_m',
    ]);
    $wyvernYearly = TierPrice::factory()->for($wyvern)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Yearly,
        'stripe_id' => 'price_wyvern_y',
    ]);
    $elementalYearly = TierPrice::factory()->for($elemental)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Yearly,
        'stripe_id' => 'price_elemental_y',
    ]);

    $user = User::factory()->create([
        'stripe_id' => 'cus_swap_test',
        'settings' => ['currency' => 'usd'],
        'pledge' => 'Wyvern',
    ]);
    $sub = Subscription::forceCreate([
        'user_id' => $user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_swap_test',
        'stripe_status' => 'active',
        'stripe_price' => $isMonthlySub ? $wyvernMonthly->stripe_id : $wyvernYearly->stripe_id,
        'quantity' => 1,
    ]);

    $subMock = Mockery::mock($sub)->makePartial();
    $expectedOptions = $isMonthlySub ? ['coupon' => 'coupon_cyber26'] : [];
    $subMock->shouldReceive('swapAndInvoice')
        ->once()
        ->with($elementalYearly->stripe_id, $expectedOptions)
        ->andReturnSelf();

    $userMock = Mockery::mock($user)->makePartial();
    $userMock->shouldReceive('refresh')->andReturnSelf();
    $userMock->shouldReceive('subscribed')->with('kanka')->andReturnTrue();
    $userMock->shouldReceive('subscription')->with('kanka')->andReturn($subMock);

    (new SubscriptionService)
        ->user($userMock)
        ->tier($elemental)
        ->period(PricingPeriod::Yearly)
        ->coupon('coupon_cyber26')
        ->subscribe('pm_test');
})->with([
    'monthly subscriber' => true,
    'yearly subscriber' => false,
]);

it('rejects coupon validation for existing yearly subscribers without calling Stripe', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-30 12:00:00', 'UTC'));

    $wyvern = Tier::factory()->create(['code' => 'wyvern', 'name' => 'Wyvern']);
    $yearlyPrice = TierPrice::factory()->for($wyvern)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Yearly,
        'stripe_id' => 'price_wyvern_yearly_check',
    ]);

    $user = User::factory()->create(['settings' => ['currency' => 'usd'], 'pledge' => 'Wyvern']);
    Subscription::forceCreate([
        'user_id' => $user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_yearly_check',
        'stripe_status' => 'active',
        'stripe_price' => $yearlyPrice->stripe_id,
        'quantity' => 1,
    ]);

    $result = (new CouponService)
        ->user($user)
        ->tier($wyvern)
        ->code('CYBER26')
        ->check();

    expect($result['valid'])->toBeFalse()
        ->and($result['error'])->toBe(__('subscriptions/promos.errors.only-new'));
});

it('rejects CYBER26 with a SOON warning before the deal starts', function (string $code): void {
    Carbon::setTestNow(Carbon::parse('2026-11-29 23:59:59', 'UTC'));

    $wyvern = Tier::factory()->create(['code' => 'wyvern', 'name' => 'Wyvern']);
    $user = User::factory()->create(['settings' => ['currency' => 'usd']]);

    $result = (new CouponService)
        ->user($user)
        ->tier($wyvern)
        ->code($code)
        ->check();

    expect($result['valid'])->toBeFalse()
        ->and($result['error'])->toBe('SOON 👀');
})->with(['CYBER26', 'cyber26']);
