<?php

namespace App\Services\Subscription;

use App\Enums\PricingPeriod;
use App\Models\Tier;
use App\Models\TierPrice;
use App\Traits\UserAware;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Number;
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

        if (mb_strtoupper($this->code) === 'CYBER26' && now('UTC')->lessThan(Carbon::create(2026, 11, 30, 0, 0, 0, 'UTC'))) {
            return $this->error('SOON 👀');
        }

        if ($this->user->subscribed('kanka')) {
            $currentPrice = TierPrice::stripe($this->user->subscription('kanka')->stripe_price)->first();
            if ($currentPrice === null || $currentPrice->isYearly()) {
                return $this->error(__('subscriptions/promos.errors.only-new'));
            }
        }

        try {
            Stripe::setApiKey(config('cashier.secret'));

            // We have to look at all codes with this coupon this way, because the retrieve method
            // expects a stripe_id
            $promos = PromotionCode::all(['code' => $this->code, 'active' => true]);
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

            // We have a valid coupon
            return [
                'promo' => $promo,
                'valid' => $promo->active,
                'promotion' => $promo->id,
                'coupon' => $promo->coupon->id,
                'discount' => __('settings.subscription.coupon.percent_off', ['percent' => $promo->coupon->percent_off]),
                'price' => $this->price($promo),
            ];
        } catch (Exception $e) {
            return $this->error($e->getMessage());
        }
    }

    protected function price($promo): string
    {
        $price = $this->tier->price($this->user->currency(), PricingPeriod::Yearly);

        $discount = round($price * ($promo->coupon->percent_off / 100), 2);
        $newPrice = $price - $discount;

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
