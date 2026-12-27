<?php

namespace App\Services\Users;

use App\Enums\ReferralEventType;
use App\Jobs\Emails\MailSettingsChangeJob;
use App\Jobs\Emails\WelcomeEmailJob;
use App\Models\User;
use App\Models\UserAttribution;
use App\Services\Referrals\JoinService;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

class RegistrationService
{
    public function __construct(
        protected JoinService $referralService,
    ) {}

    /**
     * Register a new user from a web/OAuth request.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function register(array $attributes, bool $subscribeNewsletter = false): User
    {
        $settings = $attributes['settings'] ?? [];
        $tracking = session()->pull('tracking');
        $invited = session()->has('invite_token');

        if ($subscribeNewsletter) {
            $settings['mail_release'] = 1;
        }

        $user = User::create([
            ...$attributes,
            'locale' => LaravelLocalization::getCurrentLocale(),
            'referred_by' => $this->referralService->referrer(),
            'settings' => $settings,
        ]);

        $this->recordAttribution($user, $tracking, $invited);

        $this->referralService->event($user, ReferralEventType::register);

        if (! app()->environment('testing')) {
            WelcomeEmailJob::dispatch($user->id)
                ->delay(now()->addMinutes(1));
        }

        session()->put('user_registered', true);

        if ($subscribeNewsletter) {
            MailSettingsChangeJob::dispatch($user, true);
        }

        return $user;
    }

    /**
     * Complete post-registration onboarding hooks for users created via SSO.
     */
    public function completeSsoRegistration(User $user): void
    {
        $tracking = session()->pull('tracking');
        $invited = session()->has('invite_token');

        $this->recordAttribution($user, $tracking, $invited);

        if ($user->referred_by === null) {
            $referrer = $this->referralService->referrer();
            if ($referrer !== null) {
                $user->forceFill(['referred_by' => $referrer])->save();
            }
        }

        $this->referralService->event($user, ReferralEventType::register);

        if (! app()->environment('testing')) {
            WelcomeEmailJob::dispatch($user->id)
                ->delay(now()->addMinutes(1));
        }

        session()->put('user_registered', true);

        if (! empty($user->settings['mail_release'])) {
            MailSettingsChangeJob::dispatch($user, true);
        }
    }

    protected function recordAttribution(User $user, mixed $tracking, bool $invited): void
    {
        if (empty($tracking) && ! $invited) {
            return;
        }

        $user->attribution()->updateOrCreate(
            ['user_id' => $user->id],
            UserAttribution::attributesFromTracking($tracking, $invited),
        );
    }
}
