<?php

namespace App\Http\Controllers\Settings;

use App\Enums\PricingPeriod;
use App\Enums\UserAction;
use App\Exceptions\TranslatableException;
use App\Facades\UserLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UserSubscribeStore;
use App\Jobs\Users\AbandonedCart;
use App\Models\Campaign;
use App\Models\Tier;
use App\Models\User;
use App\Services\Subscription\PauseService;
use App\Services\Subscription\YearlyNudgeService;
use App\Services\SubscriptionService;
use App\Services\SubscriptionUpgradeService;
use App\Services\Users\CurrencyService;
use App\Services\Users\EmailValidationService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Laravel\Cashier\Exceptions\IncompletePayment;
use Stripe\SetupIntent;

class SubscriptionController extends Controller
{
    public const CAMPAIGN_SESSION_KEY = 'subscription_campaign_id';

    public const SUCCESS_SESSION_KEY = 'subscription_success';

    protected SubscriptionService $subscription;

    protected SubscriptionUpgradeService $subscriptionUpgrade;

    protected EmailValidationService $emailValidation;

    protected CurrencyService $currencyService;

    /**
     * SubscriptionController constructor.
     */
    public function __construct(
        SubscriptionService $service,
        SubscriptionUpgradeService $subscriptionUpgradeService,
        EmailValidationService $validationService,
        CurrencyService $currencyService
    ) {
        $this->middleware(['auth', 'identity', 'subscriptions']);
        $this->subscription = $service;
        $this->subscriptionUpgrade = $subscriptionUpgradeService;
        $this->emailValidation = $validationService;
        $this->currencyService = $currencyService;
    }

    public function index()
    {
        /** @var User $user */
        $user = auth()->user();
        $contextCampaign = $this->rememberCampaignContext(request(), clearWhenMissing: true);
        if ($contextCampaign === null && $user->last_campaign_id) {
            $contextCampaign = Campaign::acl($user->last_campaign_id)->withCount('members')->first();
        }
        if ($contextCampaign?->boosted()) {
            $contextCampaign = null;
        }
        $stripeApiToken = config('cashier.key');
        $this->currencyService->user($user)->setDefaultCurrency();
        $status = $this->subscription->user($user)->status();
        $current = $this->subscription->currentPlan();
        $currency = $user->currencySymbol();
        $tiers = Tier::with('prices')->ordered()->get();
        $hasManual = $user->hasManualSubscription();
        $pausedUntil = app(PauseService::class)->user($user)->pausedUntil();
        $yearlyNudge = app(YearlyNudgeService::class)->user($user)->offer();
        $tempTiers = [];
        $downgrades = [];
        $upgrades = [];
        if (isset($current)) {
            foreach ($tiers as $tier) {
                if ($tier->id == $current->tier->id) {
                    $downgrades = $tempTiers;
                } else {
                    $tempTiers[] = $tier->id;
                }
            }
            $upgrades = array_diff($tempTiers, $downgrades);
        }

        return view('settings.subscription.index', compact(
            'stripeApiToken',
            'status',
            'user',
            'currency',
            'current',
            'tiers',
            'hasManual',
            'upgrades',
            'downgrades',
            'contextCampaign',
            'pausedUntil',
            'yearlyNudge',
        ));
    }

    public function change(Request $request, Tier $tier)
    {
        /** @var User $user */
        $user = $request->user();
        $this->rememberCampaignContext($request);
        if ($user->hasPayPal()) {
            return view('settings.subscription.change_blocked')
                ->with('user', $user);
        }

        if ($tier->isFree()) {
            dd('Cancel instead');
        }
        $period = $request->get('period') === 'yearly' ? PricingPeriod::Yearly : PricingPeriod::Monthly;

        // If the user has a cancelled sub still ending
        if ($user->subscribed('kanka') && $user->subscription('kanka')->onGracePeriod()) {
            if ($tier->isCurrent($user)) {
                return view('settings.subscription.renew')
                    ->with('user', $user);
            }

            return view('settings.subscription.change_blocked')
                ->with('user', $user);
        }

        $this->currencyService->user($user)->setDefaultCurrency();

        $amount = $this->subscription
            ->user($request->user())
            ->tier($tier)
            ->period($period)
            ->amount();
        $card = $user->hasPaymentMethod() ? Arr::first($user->paymentMethods()) : null;
        if (empty($user->stripe_id)) {
            $user->createAsStripeCustomer();
        }
        $intent = $user->createSetupIntent(['automatic_payment_methods' => ['enabled' => true]]);
        $isDowngrading = $this->subscription->downgrading();
        $isYearly = $period->isYearly();
        $hasPromo = true; // \Carbon\Carbon::create(2023, 11, 28)->isFuture();
        $canUseCoupon = $this->subscription->canUseCoupon();
        $upgrade = $this->subscriptionUpgrade
            ->user($user)
            ->tier($tier)
            ->period($period)
            ->upgradePrice();
        $currency = $user->currencySymbol();

        if ($user->isFrauding()) {
            $this->emailValidation->user($user)->requiresEmail();
        }

        if ($user->hasNewsletter()) {
            $delay = app()->isProduction() ? 30 : 1;
            AbandonedCart::dispatch(auth()->user(), $tier)->delay(now()->addMinutes($delay));
        }

        $nextBillingDate = Carbon::now();
        if ($period === PricingPeriod::Yearly) {
            $nextBillingDate->addYear();
        } else {
            $nextBillingDate->addMonth();
        }

        return view('settings.subscription.change', compact(
            'tier',
            'period',
            'amount',
            'card',
            'intent',
            'currency',
            'user',
            'upgrade',
            'isDowngrading',
            'hasPromo',
            'canUseCoupon',
            'isYearly',
            'nextBillingDate'
        ));
    }

    public function renew(Request $request)
    {
        if ($request->ajax()) {
            return response()->json([]);
        }
        try {
            $this->subscription
                ->user($request->user())
                ->renew();
            UserLogger::user($request->user())->log(UserAction::subRenew);

            $routeOptions = [];

            return redirect()
                ->route('settings.subscription', $routeOptions)
                ->withSuccess(__('subscriptions.renew.success'));
        } catch (IncompletePayment $exception) {
            session()->put('subscription_callback', $request->get('payment_id'));

            return redirect()->route(
                'cashier.payment',
                // @phpstan-ignore-next-line
                [$exception->payment->id, 'redirect' => route('settings.subscription.callback')]
            );
        } catch (TranslatableException $e) {
            return redirect()
                ->route('settings.subscription')
                ->with('error_raw', $e->getTranslatedMessage());
        } catch (Exception $e) {
            // Error? json
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Subscribe
     */
    public function subscribe(UserSubscribeStore $request, Tier $tier)
    {
        if ($request->user()->hasPayPal()) {
            return redirect()
                ->route('settings.subscription')
                ->with('error_raw', __('subscription.errors.legacy_paypal', [
                    'date' => $request->user()->subscription('kanka')->ends_at->isoFormat('MMMM D, Y'),
                ]));
        }

        if ($request->user()->isFrauding()) {
            return redirect()
                ->route('settings.subscription')
                ->withError(__('settings.subscription.errors.failed', ['email' => config('app.email')]));
        }
        if ($request->ajax()) {
            return response()->json(['success' => true]);
        }
        try {
            $period = $request->get('period') === 'yearly' ? PricingPeriod::Yearly : PricingPeriod::Monthly;
            $sub = $this->subscription->user($request->user())
                ->tier($tier)
                ->period($period)
                ->coupon($request->get('coupon'))
                ->request($request->all())
                ->change();

            return $this->completeCheckout($sub, $request);
        } catch (IncompletePayment $exception) {
            $this->markSubscriptionSuccess(! $this->subscription->downgrading());
            session()->put('subscription_callback', $request->get('payment_id'));

            return redirect()->route(
                'cashier.payment',
                // @phpstan-ignore-next-line
                [$exception->payment->id, 'redirect' => route('settings.subscription.callback')]
            );
        } catch (TranslatableException $e) {
            return redirect()
                ->route('settings.subscription')
                ->with('error_raw', $e->getTranslatedMessage());
        } catch (Exception $e) {
            // If they are trying to sub in another currency, let's help them understand that issue
            $error = $e->getMessage();
            if (Str::contains($error, 'expected currency')) {
                preg_match_all('/`(\w{3})`/', $error, $currencies);

                return redirect()
                    ->route('settings.subscription')
                    ->with('error_raw', __('subscription.errors.invalid_currency', [
                        'old' => mb_strtoupper($currencies[1][0]),
                        'new' => mb_strtoupper($currencies[1][1]),
                        'email' => '<a href="mailto:' . config('app.email') . '" class="text-link">' . config('app.email') . '</a>',
                    ]));
            }

            // Error? json
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function paymentReturn(Request $request, Tier $tier): RedirectResponse
    {
        if ($request->user()->hasPayPal()) {
            return redirect()
                ->route('settings.subscription')
                ->with('error_raw', __('subscription.errors.legacy_paypal', [
                    'date' => $request->user()->subscription('kanka')->ends_at->isoFormat('MMMM D, Y'),
                ]));
        }

        $setupIntentId = $request->get('setup_intent');

        if (empty($setupIntentId)) {
            return redirect()
                ->route('settings.subscription')
                ->withError(__('settings.subscription.errors.failed', ['email' => config('app.email')]));
        }

        try {
            /** @var SetupIntent $setupIntent */
            $setupIntent = $request->user()->stripe()->setupIntents->retrieve($setupIntentId);

            if ($setupIntent->status !== 'succeeded') {
                return redirect()
                    ->route('settings.subscription')
                    ->withError(__('settings.subscription.errors.callback'));
            }

            $paymentMethodId = is_string($setupIntent->payment_method)
                ? $setupIntent->payment_method
                : $setupIntent->payment_method->id;

            $period = $request->get('period') === 'yearly' ? PricingPeriod::Yearly : PricingPeriod::Monthly;

            $sub = $this->subscription->user($request->user())
                ->tier($tier)
                ->period($period)
                ->coupon($request->get('coupon'))
                ->request([
                    'payment_id' => $paymentMethodId,
                    'reason' => $request->get('reason'),
                    'reason_custom' => $request->get('reason_custom'),
                ])
                ->change();

            return $this->completeCheckout($sub, $request);

        } catch (IncompletePayment $exception) {
            $this->markSubscriptionSuccess(! $this->subscription->downgrading());
            session()->put('subscription_callback', $paymentMethodId ?? null);

            return redirect()->route(
                'cashier.payment',
                // @phpstan-ignore-next-line
                [$exception->payment->id, 'redirect' => route('settings.subscription.callback')]
            );
        } catch (TranslatableException $e) {
            return redirect()
                ->route('settings.subscription')
                ->with('error_raw', $e->getTranslatedMessage());
        } catch (Exception $e) {
            return redirect()
                ->route('settings.subscription')
                ->withError(__('settings.subscription.errors.failed', ['email' => config('app.email')]));
        }
    }

    /**
     * Stripe secure 3d callback page handler
     */
    public function callback(Request $request)
    {
        // Not expecting a callback
        if (! session()->has('subscription_callback')) {
            return redirect()
                ->route('settings.subscription');
        }

        // This contains our original request
        session()->remove('subscription_callback');

        if ($request->get('success')) {
            if (session()->has(self::SUCCESS_SESSION_KEY)) {
                return redirect()->route('settings.subscription.finish');
            }

            return redirect()
                ->route('settings.subscription')
                ->withSuccess(__('settings.subscription.success.callback'));
        }

        return redirect()
            ->route('settings.subscription')
            ->withError(__('settings.subscription.errors.callback'));
    }

    private function completeCheckout(SubscriptionService $sub, Request $request): RedirectResponse
    {
        if ($sub->alreadyCompleted()) {
            return redirect()->route('settings.subscription');
        }

        // Emails are owned by the webhook except for immediate downgrade notifications.
        if (! $sub->downgrading()) {
            $sub->webhook();
        }
        $sub->finish();
        $this->markSubscriptionSuccess(! $sub->downgrading());

        return redirect()->route('settings.subscription.finish')
            ->with('sub_tracking', 'subscribed')
            ->with('sub_value', $sub->subscriptionValue())
            ->with('sub_coupon', $request->get('coupon'))
            ->with('sub_id', $sub->tierPrice()->id);
    }

    private function rememberCampaignContext(Request $request, bool $clearWhenMissing = false): ?Campaign
    {
        if ($clearWhenMissing) {
            session()->forget(self::SUCCESS_SESSION_KEY);
        }

        if ($request->has('w')) {
            $campaign = Campaign::acl($request->integer('w'))->withCount('members')->firstOrFail();
            session()->put(self::CAMPAIGN_SESSION_KEY, $request->integer('w'));

            return $campaign;
        } elseif ($clearWhenMissing) {
            session()->forget(self::CAMPAIGN_SESSION_KEY);
        }

        return null;
    }

    private function markSubscriptionSuccess(bool $eligible): void
    {
        if ($eligible) {
            session()->put(self::SUCCESS_SESSION_KEY, true);

            return;
        }

        session()->forget([
            self::SUCCESS_SESSION_KEY,
            self::CAMPAIGN_SESSION_KEY,
        ]);
    }
}
