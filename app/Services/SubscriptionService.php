<?php

namespace App\Services;

use App\Enums\PricingPeriod;
use App\Enums\UserAction;
use App\Enums\UserFlags;
use App\Exceptions\TranslatableException;
use App\Exceptions\UnknownTierPriceException;
use App\Facades\UserLogger;
use App\Jobs\DiscordRoleJob;
use App\Jobs\Emails\MailSettingsChangeJob;
use App\Jobs\Emails\SubscriptionCreatedEmailJob;
use App\Jobs\Emails\SubscriptionDowngradedEmailJob;
use App\Jobs\Emails\Subscriptions\Converted;
use App\Jobs\Emails\Subscriptions\WelcomeSubscriptionEmailJob;
use App\Models\Pledge;
use App\Models\Role;
use App\Models\SubscriptionCancellation;
use App\Models\Tier;
use App\Models\TierPrice;
use App\Services\Campaign\CustomDomainService;
use App\Services\Roadmap\FeatureChampionService;
use App\Services\Subscription\YearlyNudgeService;
use App\Traits\UserAware;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Number;
use Laravel\Cashier\Exceptions\IncompletePayment;
use Laravel\Cashier\PaymentMethod;
use Laravel\Cashier\Subscription;
use LogicException;
use Stripe\Card;

class SubscriptionService
{
    use UserAware;

    public const STATUS_UNSUBSCRIBED = 0;

    public const STATUS_SUBSCRIBED = 1;

    public const STATUS_GRACE = 2;

    public const STATUS_CANCELLED = 3;

    protected Tier $tier;

    protected TierPrice $tierPrice;

    /** @var string|null */
    protected $plan = null;

    protected PricingPeriod $period;

    /** @var bool set to true if the request comes from a webhook */
    protected bool $webhook = false;

    /** @var bool if the user has cancelled */
    protected bool $cancelled = false;

    protected bool $duplicate = false;

    /** @var ?string applied coupon */
    protected ?string $coupon = null;

    /** Value of the subscription */
    protected float $subscriptionValue = 0;

    /** @var array|Request The request object */
    protected $request;

    public function tier(Tier $tier): self
    {
        $this->tier = $tier;

        return $this;
    }

    public function period(PricingPeriod $period): self
    {
        $this->period = $period;

        return $this;
    }

    public function yearly(): self
    {
        $this->period = PricingPeriod::Yearly;

        return $this;
    }

    public function monthly(): self
    {
        $this->period = PricingPeriod::Monthly;

        return $this;
    }

    public function webhook(): self
    {
        $this->webhook = true;

        return $this;
    }

    public function request(array $request): self
    {
        $this->request = $request;

        return $this;
    }

    public function coupon(?string $coupon = null): self
    {
        $this->coupon = ($this->period === PricingPeriod::Yearly && ! empty($coupon))
            ? $coupon
            : null;

        return $this;
    }

    public function canUseCoupon(): bool
    {
        if (! $this->isYearly()) {
            return false;
        }

        if (! $this->user->subscribed('kanka')) {
            return true;
        }

        $currentPlan = $this->currentPlan();

        return $currentPlan !== null && ! $currentPlan->isYearly();
    }

    /**
     * When the stripe API calls us, we get a plan_id that needs to be transformed into a tier and tierprice
     */
    public function plan(string $plan): self
    {
        /** @var ?TierPrice $price */
        $price = TierPrice::stripe($plan)->first();
        if ($price === null) {
            throw UnknownTierPriceException::forStripePrice($plan);
        }
        $this->tier = $price->tier;
        $this->period = $price->period;

        return $this;
    }

    /**
     * Change plans
     */
    public function change(): self
    {
        return $this->withSubscriptionLock(fn () => $this->changeSubscription());
    }

    protected function changeSubscription(): self
    {
        if ($this->user->hasPayPal()) {
            throw (new TranslatableException('subscription.errors.legacy_paypal'))->setOptions([
                'date' => $this->user->subscription('kanka')->ends_at->isoFormat('MMMM D, Y'),
            ]);
        }

        return $this->performSubscribe(Arr::get($this->request, 'payment_id'), updatePaymentMethod: true);
    }

    protected function updatePaymentMethod(string $paymentMethodID): void
    {
        $this->user->addPaymentMethod($paymentMethodID);
        $this->user->updateDefaultPaymentMethod($paymentMethodID);

        // Save the expiration date on the user for alerts about expiring cards
        $payment = $this->user->defaultPaymentMethod();
        if ($payment instanceof PaymentMethod) {
            /** @var Card|null $card */
            $card = $payment->asStripePaymentMethod()->card;

            // Check that someone isn't using a VPN — only applicable for card payments
            if ($card && app()->isProduction() && $this->user->currency() === 'brl' && $card->country !== 'BR') {
                throw (new TranslatableException('subscription.errors.invalid_card_country.brl'))->setOptions(['email' => '<a href="mailto:' . config('app.email') . '" class="text-link">' . config('app.email') . '</a>']);
            }
        }
    }

    /**
     * @throws IncompletePayment
     */
    public function subscribe(string $paymentID): self
    {
        return $this->withSubscriptionLock(fn () => $this->performSubscribe($paymentID));
    }

    protected function withSubscriptionLock(callable $callback): self
    {
        $store = Cache::store(config('services.stripe.lock_store'))->getStore();
        if (! $store instanceof LockProvider) {
            throw new LogicException('The subscription cache store must support atomic locks.');
        }

        $result = $store->lock('subscription:user:' . $this->user->id, 600)
            ->get(function () use ($callback): self {
                $this->user->refresh();

                return $callback();
            });

        if ($result === false) {
            throw new TranslatableException('subscription.errors.pending');
        }

        return $result;
    }

    protected function performSubscribe(string $paymentID, bool $updatePaymentMethod = false): self
    {
        $this->duplicate = false;
        $existing = Subscription::where('user_id', $this->user->id)
            ->where('type', 'kanka')
            ->whereNotIn('stripe_status', ['canceled', 'incomplete_expired'])
            ->latest('id')->first();

        if ($existing && (! in_array($existing->stripe_status, ['active', 'trialing']) || ! $existing->valid())) {
            throw new TranslatableException('subscription.errors.pending');
        }

        if ($existing && $existing->stripe_price === $this->tierPrice()->stripe_id) {
            $this->duplicate = true;

            return $this;
        }

        if ($updatePaymentMethod) {
            $this->updatePaymentMethod($paymentID);
        }

        // New subscriber
        if (! $this->user->subscribed('kanka')) {
            $this->user->newSubscription('kanka', $this->tierPrice()->stripe_id)
                ->withCoupon($this->coupon ?? null)
                ->create($paymentID);

            UserLogger::user($this->user)->log(UserAction::subNew);

            return $this;
        }

        $swapOptions = ($this->coupon !== null && $this->canUseCoupon())
            ? ['coupon' => $this->coupon]
            : [];

        // If going down from elemental to owlbear, keep it as is until the current billing period
        if ($this->downgrading()) {
            $this->user->subscription('kanka')->swap($this->tierPrice()->stripe_id, $swapOptions);
            UserLogger::user($this->user)->log(UserAction::subDowngrade);
        } else {
            $subscription = $this->user->subscription('kanka');
            $subscription->pendingIfPaymentFails()->swapAndInvoice($this->tierPrice()->stripe_id, $swapOptions);

            // Cashier's handlePaymentFailure() only runs for past_due/incomplete statuses,
            // which don't occur with pending_if_incomplete because Stripe keeps the subscription
            // active on the previous price until the upgrade invoice is paid.
            if ($subscription->stripe_price !== $this->tierPrice()->stripe_id) {
                $subscription->latestPayment()?->validate();

                throw new TranslatableException('subscription.errors.pending');
            }

            UserLogger::user($this->user)->log(UserAction::subUpgrade);
        }

        return $this;
    }

    public function alreadyCompleted(): bool
    {
        return $this->duplicate;
    }

    public function renew(): void
    {
        $this->user->subscription('kanka')->resume();
    }

    /**
     * Set up the user's pledge, role, discord
     */
    public function finish(): self
    {

        // If the user is cancelling through the interface, don't do anything else
        if ($this->cancelled || $this->duplicate) {
            return $this;
        }

        // If downgrading, send admins an email, and let stripe deal with the rest. A user update hook will be thrown
        // when the user really changes. Probably?
        if (! $this->webhook && $this->downgrading()) {
            $this->recordDowngrade();

            SubscriptionDowngradedEmailJob::dispatch(
                $this->user,
                Arr::get($this->request, 'reason'),
                Arr::get($this->request, 'reason_custom'),
                $this->tier,
                $this->user->pledge
            );
            UserLogger::user($this->user)->log(UserAction::subDowngrade);

            return $this;
        }

        // Determine if the pledge was changed or not
        $new = ! $this->upgrading();

        // Add the necessary roles and pledge data
        $this->user->pledge = $this->tier->name;
        $this->user->update(['pledge' => $this->tier->name]);
        app(YearlyNudgeService::class)->user($this->user)->forgetCache();

        if ($this->tier->name !== Pledge::ELEMENTAL) {
            app(FeatureChampionService::class)->user($this->user)->releaseActive();
        }

        if ($this->tier->name !== Pledge::ELEMENTAL && ! $this->user->hasRole('admin')) {
            app(CustomDomainService::class)->user($this->user)->handleUserLostEligibility();
        } else {
            app(CustomDomainService::class)->user($this->user)->handleUserRestoredEligibility();
        }

        // We're so far, good. Let's add the user to the subscriber group
        $role = Role::where('name', '=', Pledge::ROLE)->first();
        if ($role && ! $this->user->hasRole(Pledge::ROLE)) {
            $this->user->roles()->attach($role->id);
        }

        // Anything that can fail, send to the queue
        DiscordRoleJob::dispatch($this->user)->delay(now()->addSeconds($new ? 0 : 30));
        MailSettingsChangeJob::dispatch($this->user);

        // If Stripe is confirming that a sub is renewed, we don't want to do anything more
        if ($this->renewal()) {
            return $this;
        }

        // Don't send emails when called from the webhook
        if (! $this->webhook) {
            if ($this->userConvertedFromFreeTrial()) {
                Converted::dispatch($this->user);
            } else {
                SubscriptionCreatedEmailJob::dispatch($this->user, $this->period, $new);
                WelcomeSubscriptionEmailJob::dispatch($this->user, $this->tier);
            }

            // Save the new sub value
            if (isset($this->tier)) {
                $this->subscriptionValue = $this->tierPrice()->cost;
            }
        }

        return $this;
    }

    private function recordDowngrade(): void
    {
        $subscription = $this->user->subscription('kanka');

        SubscriptionCancellation::create([
            'user_id' => $this->user->id,
            'reason' => Arr::get($this->request, 'reason'),
            'custom' => Arr::get($this->request, 'reason_custom'),
            'tier' => $this->user->pledge,
            'new_tier' => $this->tier->name,
            'duration' => (int) $subscription->created_at->diffInDays(Carbon::now()),
        ]);
    }

    /**
     * Get the status of the user's subscription
     */
    public function status(): int
    {
        if (! $this->user->subscribed('kanka')) {
            return self::STATUS_UNSUBSCRIBED;
        } elseif ($this->user->subscription('kanka')->onGracePeriod()) {
            return self::STATUS_GRACE;
        } elseif ($this->user->subscription('kanka')->canceled()) {
            return self::STATUS_CANCELLED;
        }

        return self::STATUS_SUBSCRIBED;
    }

    /**
     * Get the tier amount
     */
    public function amount(): string
    {
        $amount = $this->tierPrice()->cost;

        return Number::format($amount, 2);
    }

    /**
     * Get the user's current plan
     */
    public function currentPlan(): ?TierPrice
    {
        if (! $this->user->subscribed('kanka')) {
            return null;
        }
        $price = $this->user->subscription('kanka')->stripe_price;
        /** @var TierPrice $tier */
        $tier = TierPrice::stripe($price)->first();
        if (empty($tier)) {
            return null;
        }

        return $tier;
    }

    /**
     * Cancel the user's subscription to Kanka
     */
    public function canceled(): bool
    {
        return $this->cancelled;
    }

    /**
     * Get the subscription value
     */
    public function subscriptionValue(): float
    {
        return (float) $this->subscriptionValue;
    }

    /**
     * Determine if a user is downgrading
     */
    public function downgrading(): bool
    {
        // Elemental downgrading -> owl or wyv
        if ($this->user->isElemental() && in_array($this->tier->name, [Pledge::OWLBEAR, Pledge::WYVERN])) {
            return true;
        }

        // Wyvern downgrading to owl
        if ($this->user->isWyvern() && $this->toOwlbear()) {
            return true;
        }

        // Cancelling
        return isset($this->tier) && $this->tier->name === Pledge::KOBOLD;
    }

    /**
     * Determine if a user is upgrading their plan to a higher tier
     */
    protected function upgrading(): bool
    {
        if ($this->user->pledge == Pledge::OWLBEAR && in_array($this->tier->name, [Pledge::WYVERN, Pledge::ELEMENTAL])) {
            return true;
        }

        return (bool) ($this->user->pledge == Pledge::WYVERN && $this->tier->name == Pledge::ELEMENTAL);
    }

    /**
     * Determine if the process is renewing the user or not
     */
    protected function renewal(): bool
    {
        // If we're not in a webhook, it's not possible to be an auto-renewal
        if (! $this->webhook) {
            return false;
        }

        // Check if the user's active sub is from before the current date
        /** @var ?Subscription $sub */
        $sub = Subscription::where('user_id', $this->user->id)->where('stripe_status', 'active')->first();
        if ($sub === null) {
            return false;
        }

        return $sub->created_at->lessThan(Carbon::yesterday());
    }

    /**
     * If the target tier is owlbear
     */
    protected function toOwlbear(): bool
    {
        return $this->tier->name == Pledge::OWLBEAR;
    }

    protected function isYearly(): bool
    {
        return $this->period === PricingPeriod::Yearly;
    }

    public function tierPrice(): TierPrice
    {
        if (isset($this->tierPrice)) {
            return $this->tierPrice;
        }

        return $this->tierPrice = TierPrice::active()
            ->where('tier_id', $this->tier->id)
            ->where('currency', $this->user->currency())
            ->where('period', $this->isYearly() ? PricingPeriod::Yearly->value : PricingPeriod::Monthly->value)
            ->sole();
    }

    protected function userConvertedFromFreeTrial(): bool
    {
        return $this->user->flags()
            ->where('flag', UserFlags::startTrial)
            ->whereDate('created_at', '>=', Carbon::now()->subDays(30))
            ->exists();
    }
}
