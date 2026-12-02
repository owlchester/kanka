<?php

namespace App\Services\Users;

use App\Models\TierPrice;
use App\Services\CountryService;
use App\Traits\UserAware;
use Illuminate\Support\Arr;

class CurrencyService
{
    use UserAware;

    protected CountryService $countryService;

    public function __construct(CountryService $countryService)
    {
        $this->countryService = $countryService;
    }

    /**
     * Build a list of currencies available to the user
     */
    public function availableCurrencies(): array
    {
        // USD and EUR are always available
        $currencies = [
            'usd' => __('settings.subscription.currencies.usd'),
            'eur' => __('settings.subscription.currencies.eur'),
        ];
        // Brazil
        if ($this->countryService->getCountry() === 'BR' || $this->user->currency() === 'brl') {
            $currencies['brl'] = __('settings.subscription.currencies.brl');
        }

        return $currencies;
    }

    public function setDefaultCurrency(): void
    {
        // If the user has a subscription, keep their currency aligned with it
        if ($this->user->subscribed('kanka')) {
            $id = $this->user->subscription('kanka')->stripe_price;
            $price = TierPrice::stripe($id)->first();
            if ($price) {
                if (! Arr::has($this->user->settings, 'currency') || $this->user->currency() !== $price->currency) {
                    $this->save($price->currency);
                }

                return;
            }
        }

        // If the user has defined their preferred currency, we use that
        if (Arr::has($this->user->settings, 'currency')) {
            return;
        }

        $country = $this->countryService->getCountry();
        $euroDefaults = [
            // Countries using the euro
            'AD', 'AT', 'BE', 'BG', 'HR', 'CY', 'EE', 'FI', 'FR', 'DE', 'GR',
            'IE', 'IT', 'XK', 'LV', 'LT', 'LU', 'MT', 'MC', 'ME', 'NL', 'PT',
            'SM', 'SI', 'SK', 'ES', 'VA',
            // Other EU, EEA, and closely aligned markets
            'CH', 'CZ', 'DK', 'HU', 'IS', 'LI', 'NO', 'PL', 'RO', 'SE',
        ];
        $currency = null;
        if ($country === 'BR') {
            $currency = 'brl';
        } elseif (in_array($country, $euroDefaults, true)) {
            $currency = 'eur';
        }

        // Not one of our cases, let it default to USD
        if (empty($currency)) {
            return;
        }
        $this->save($currency);
    }

    protected function save(string $currency): void
    {
        $settings = $this->user->settings;
        $settings['currency'] = $currency;
        $this->user->settings = $settings;
        $this->user->saveQuietly();
    }
}
