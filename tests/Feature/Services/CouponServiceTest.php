<?php

use App\Enums\PricingPeriod;
use App\Models\Tier;
use App\Models\TierPrice;
use App\Models\User;
use App\Services\Subscription\CouponService;
use Stripe\Collection;
use Stripe\PromotionCode;
use Stripe\Util\Util;

function makePromoCollection(array $couponData): Collection
{
    /** @var PromotionCode $promo */
    $promo = Util::convertToStripeObject([
        'id' => 'promo_123',
        'object' => 'promotion_code',
        'active' => true,
        'restrictions' => null,
        'coupon' => array_merge([
            'id' => 'coupon_123',
            'object' => 'coupon',
            'percent_off' => null,
            'amount_off' => null,
            'currency' => null,
        ], $couponData),
    ], null);

    /** @var Collection<PromotionCode> $collection */
    $collection = Util::convertToStripeObject([
        'object' => 'list',
        'data' => [$promo],
    ], null);

    return $collection;
}

function mockCouponService(Collection $promos): CouponService
{
    $service = Mockery::mock(CouponService::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    $service->shouldReceive('fetchPromos')->once()->andReturn($promos);

    return $service;
}

it('calculates discount and message for percent_off coupons', function (): void {
    $tier = Tier::factory()->create(['code' => 'wyvern', 'name' => 'Wyvern']);
    TierPrice::factory()->for($tier)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Yearly,
        'cost' => 99.90,
        'is_active' => true,
    ]);

    $user = User::factory()->create();
    $user->updateCurrency('usd');

    $promos = makePromoCollection([
        'percent_off' => 25,
    ]);

    $result = mockCouponService($promos)
        ->user($user)
        ->tier($tier)
        ->code('SAVE25')
        ->check();

    expect($result['valid'])->toBeTrue()
        ->and($result['coupon'])->toBe('coupon_123')
        ->and($result['discount'])->toBe(__('settings.subscription.coupon.percent_off', ['percent' => 25]))
        ->and($result['price'])->toBe('<del>99.90</del> 74.92');
});

it('calculates discount and message for amount_off coupons in the user currency', function (string $currency, string $symbol, float $tierCost, int $amountOffCents, string $expectedFormattedAmount, string $expectedNewPrice): void {
    $tier = Tier::factory()->create(['code' => 'wyvern', 'name' => 'Wyvern']);
    TierPrice::factory()->for($tier)->create([
        'currency' => $currency,
        'period' => PricingPeriod::Yearly,
        'cost' => $tierCost,
        'is_active' => true,
    ]);

    $user = User::factory()->create();
    $user->updateCurrency($currency);

    $promos = makePromoCollection([
        'amount_off' => $amountOffCents,
        'currency' => $currency,
    ]);

    $result = mockCouponService($promos)
        ->user($user)
        ->tier($tier)
        ->code('YBNZQXAA')
        ->check();

    expect($result['valid'])->toBeTrue()
        ->and($result['coupon'])->toBe('coupon_123')
        ->and($result['discount'])->toBe(__('settings.subscription.coupon.amount_off', ['amount' => $symbol . $expectedFormattedAmount]))
        ->and($result['price'])->toBe('<del>' . number_format($tierCost, 2) . '</del> ' . $expectedNewPrice);
})->with([
    'usd' => ['usd', 'US$', 99.90, 2000, '20.00', '79.90'],
    'eur' => ['eur', '€', 99.90, 1550, '15.50', '84.40'],
    'brl' => ['brl', 'R$', 299.90, 5000, '50.00', '249.90'],
]);

it('clamps discounted price at zero when amount_off exceeds the tier price', function (): void {
    $tier = Tier::factory()->create(['code' => 'owlbear', 'name' => 'Owlbear']);
    TierPrice::factory()->for($tier)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Yearly,
        'cost' => 49.90,
        'is_active' => true,
    ]);

    $user = User::factory()->create();
    $user->updateCurrency('usd');

    $promos = makePromoCollection([
        'amount_off' => 10000,
        'currency' => 'usd',
    ]);

    $result = mockCouponService($promos)
        ->user($user)
        ->tier($tier)
        ->code('FREE100')
        ->check();

    expect($result['valid'])->toBeTrue()
        ->and($result['discount'])->toBe(__('settings.subscription.coupon.amount_off', ['amount' => 'US$100.00']))
        ->and($result['price'])->toBe('<del>49.90</del> 0.00');
});

it('uses currency_options when available for amount_off coupons', function (): void {
    $tier = Tier::factory()->create(['code' => 'wyvern', 'name' => 'Wyvern']);
    TierPrice::factory()->for($tier)->create([
        'currency' => 'eur',
        'period' => PricingPeriod::Yearly,
        'cost' => 99.90,
        'is_active' => true,
    ]);

    $user = User::factory()->create();
    $user->updateCurrency('eur');

    $promos = makePromoCollection([
        'amount_off' => 2000,
        'currency' => 'usd',
        'currency_options' => [
            'usd' => ['amount_off' => 2000],
            'eur' => ['amount_off' => 1800],
        ],
    ]);

    $result = mockCouponService($promos)
        ->user($user)
        ->tier($tier)
        ->code('MULTICURR')
        ->check();

    expect($result['valid'])->toBeTrue()
        ->and($result['discount'])->toBe(__('settings.subscription.coupon.amount_off', ['amount' => '€18.00']))
        ->and($result['price'])->toBe('<del>99.90</del> 81.90');
});

it('rejects amount_off coupons that do not match the user billing currency', function (): void {
    $tier = Tier::factory()->create(['code' => 'wyvern', 'name' => 'Wyvern']);
    TierPrice::factory()->for($tier)->create([
        'currency' => 'eur',
        'period' => PricingPeriod::Yearly,
        'cost' => 99.90,
        'is_active' => true,
    ]);

    $user = User::factory()->create();
    $user->updateCurrency('eur');

    $promos = makePromoCollection([
        'amount_off' => 2000,
        'currency' => 'usd',
    ]);

    $result = mockCouponService($promos)
        ->user($user)
        ->tier($tier)
        ->code('USDONLY')
        ->check();

    expect($result['valid'])->toBeFalse()
        ->and($result['error'])->toBe(__('subscriptions/promos.errors.currency'));
});
