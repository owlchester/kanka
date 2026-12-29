<?php

namespace App\Services\Subscription;

use App\Enums\PricingPeriod;
use App\Models\Tier;
use App\Models\TierPrice;
use App\Traits\UserAware;
use Exception;
use Illuminate\Support\Number;
use Stripe\Collection;
use Stripe\Coupon;
use Stripe\PromotionCode;
use Stripe\Stripe;

class CouponService
{
    use UserAware;

    protected string $code;

    protected Tier $tier;

    public function code(string $code): self
    {
        $this->code = strip_tags(mb_trim($code, ' '));

        return $this;
    }

    public function tier(Tier $tier): self
    {
        $this->tier = $tier;

        return $this;
    }

    public function check(): array
    {
        if (empty($this->code)) {
            return [
                'valid' => false,
                'error' => 'Empty code',
            ];
        }

        if ($this->user->subscribed('kanka')) {
            $currentPrice = TierPrice::stripe($this->user->subscription('kanka')->stripe_price)->first();
            if ($currentPrice === null || $currentPrice->isYearly()) {
                return $this->error(__('subscriptions/promos.errors.only-new'));
            }
        }

        try {
            $promos = $this->fetchPromos();
            if ($promos->count() !== 1) {
                return $this->error(__('subscriptions/promos.errors.invalid'));
            }

            /** @var PromotionCode $promo */
            $promo = $promos->first();
            if (! $promo->active) {
                return $this->error(__('subscriptions/promos.errors.inactive'));
            }

            // Check restrictions
            if ($promo->restrictions) {
                // Some promos are only for first time subscribers
                // @phpstan-ignore-next-line
                if ($promo->restrictions->first_time_transaction) {
                    if ($this->user->subscriptions->count()) {
                        return $this->error(__('subscriptions/promos.errors.only-new'));
                    }
                }
            }

            $coupon = $promo->coupon;
            $amountOff = $this->amountOffForUser($coupon);

            if ($coupon->percent_off === null && $amountOff === null) {
                if ($coupon->amount_off !== null || isset($coupon->currency_options)) {
                    return $this->error(__('subscriptions/promos.errors.currency'));
                }

                return $this->error(__('subscriptions/promos.errors.invalid'));
            }

            // We have a valid coupon
            return [
                'promo' => $promo,
                'valid' => $promo->active,
                'promotion' => $promo->id,
                'coupon' => $coupon->id,
                'discount' => $this->discountMessage($coupon, $amountOff),
                'price' => $this->price($coupon, $amountOff),
            ];
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    /**
     * @return Collection<PromotionCode>
     */
    protected function fetchPromos(): Collection
    {
        Stripe::setApiKey(config('cashier.secret'));

        // We have to look at all codes with this coupon this way, because the retrieve method
        // expects a stripe_id
        return PromotionCode::all([
            'code' => $this->code,
            'active' => true,
            'expand' => ['data.coupon.currency_options'],
        ]);
    }

    protected function amountOffForUser(Coupon $coupon): ?float
    {
        $userCurrency = strtolower($this->user->currency());

        if (isset($coupon->currency_options, $coupon->currency_options[$userCurrency]->amount_off)) {
            return round($coupon->currency_options[$userCurrency]->amount_off / 100, 2);
        }

        if ($coupon->amount_off !== null && strtolower((string) $coupon->currency) === $userCurrency) {
            return round($coupon->amount_off / 100, 2);
        }

        return null;
    }

    protected function discountMessage(Coupon $coupon, ?float $amountOff): string
    {
        if ($coupon->percent_off !== null) {
            return __('settings.subscription.coupon.percent_off', ['percent' => $coupon->percent_off]);
        }

        return __('settings.subscription.coupon.amount_off', [
            'amount' => $this->user->currencySymbol() . Number::format($amountOff ?? 0, 2),
        ]);
    }

    protected function price(Coupon $coupon, ?float $amountOff): string
    {
        $price = $this->tier->price($this->user->currency(), PricingPeriod::Yearly);

        $discount = $coupon->percent_off !== null
            ? round($price * ($coupon->percent_off / 100), 2)
            : ($amountOff ?? 0);

        $newPrice = max(0, $price - $discount);

        return '<del>' . Number::format($price, 2) . '</del> ' . Number::format($newPrice, 2);
    }

    protected function error(mixed $error): array
    {
        return [
            'valid' => false,
            'error' => $error,
        ];
    }
}
