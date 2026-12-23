<?php

use App\Enums\PricingPeriod;
use App\Models\Tier;
use App\Models\TierPrice;
use App\Models\User;
use App\Services\CountryService;
use App\Services\Users\CurrencyService;
use Laravel\Cashier\Subscription;

it('defaults users in additional European markets to EUR', function (string $country) {
    $user = User::factory()->create(['settings' => []]);
    $countryService = Mockery::mock(CountryService::class);
    $countryService->shouldReceive('getCountry')->once()->andReturn($country);

    (new CurrencyService($countryService))->user($user)->setDefaultCurrency();

    expect($user->fresh()->currency())->toBe('eur');
})->with([
    'Andorra' => 'AD',
    'Bulgaria' => 'BG',
    'Switzerland' => 'CH',
    'Czechia' => 'CZ',
    'Hungary' => 'HU',
    'Iceland' => 'IS',
    'Liechtenstein' => 'LI',
    'Monaco' => 'MC',
    'Montenegro' => 'ME',
    'Norway' => 'NO',
    'Poland' => 'PL',
    'Romania' => 'RO',
    'San Marino' => 'SM',
    'Sweden' => 'SE',
    'Kosovo' => 'XK',
    'Vatican City' => 'VA',
]);

it('keeps USD as the implicit default outside supported regions', function () {
    $user = User::factory()->create(['settings' => []]);
    $countryService = Mockery::mock(CountryService::class);
    $countryService->shouldReceive('getCountry')->once()->andReturn('US');

    (new CurrencyService($countryService))->user($user)->setDefaultCurrency();

    expect($user->fresh()->currency())->toBe('usd');
});

it('preserves a saved currency preference', function () {
    $user = User::factory()->create(['settings' => ['currency' => 'usd']]);
    $countryService = Mockery::mock(CountryService::class);
    $countryService->shouldNotReceive('getCountry');

    (new CurrencyService($countryService))->user($user)->setDefaultCurrency();

    expect($user->fresh()->currency())->toBe('usd');
});

it('syncs a subscribed user currency with their active subscription even if another currency was saved', function () {
    $tier = Tier::factory()->create();
    $tierPrice = TierPrice::factory()->for($tier)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Yearly,
        'stripe_id' => 'price_sub_usd_yearly',
    ]);

    $user = User::factory()->create(['settings' => ['currency' => 'eur']]);
    Subscription::forceCreate([
        'user_id' => $user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_usd_123',
        'stripe_status' => 'active',
        'stripe_price' => $tierPrice->stripe_id,
        'quantity' => 1,
    ]);

    $countryService = Mockery::mock(CountryService::class);
    $countryService->shouldNotReceive('getCountry');

    (new CurrencyService($countryService))->user($user)->setDefaultCurrency();

    expect($user->fresh()->currency())->toBe('usd');
});

it('preserves a subscribed user currency when it already matches their active subscription', function () {
    $tier = Tier::factory()->create();
    $tierPrice = TierPrice::factory()->for($tier)->create([
        'currency' => 'usd',
        'period' => PricingPeriod::Yearly,
        'stripe_id' => 'price_sub_usd_yearly_match',
    ]);

    $user = User::factory()->create(['settings' => ['currency' => 'usd']]);
    Subscription::forceCreate([
        'user_id' => $user->id,
        'type' => 'kanka',
        'stripe_id' => 'sub_usd_456',
        'stripe_status' => 'active',
        'stripe_price' => $tierPrice->stripe_id,
        'quantity' => 1,
    ]);

    $countryService = Mockery::mock(CountryService::class);
    $countryService->shouldNotReceive('getCountry');

    (new CurrencyService($countryService))->user($user)->setDefaultCurrency();

    expect($user->fresh()->currency())->toBe('usd');
});
