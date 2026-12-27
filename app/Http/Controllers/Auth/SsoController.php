<?php

namespace App\Http\Controllers\Auth;

use App\Facades\Domain;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceCustomDomain;
use App\Http\Middleware\ResolveCustomDomain;
use App\Models\User;
use App\Services\Auth\DeviceService;
use App\Services\Auth\SsoClientService;
use App\Services\UserAuthenticatedService;
use App\Services\Users\RegistrationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SsoController extends Controller
{
    public function __construct(
        protected SsoClientService $ssoClient,
        protected UserAuthenticatedService $userAuthService,
        protected RegistrationService $registrationService,
        protected DeviceService $deviceService,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('sso_state', $state);

        return redirect()->away(
            $this->ssoClient->buildLoginUrl(route('sso.callback'), $state),
        );
    }

    public function redirectToRegister(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $request->session()->put('sso_state', $state);

        return redirect()->away(
            $this->ssoClient->buildRegisterUrl(route('sso.callback'), $state),
        );
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('sso_state', '');
        $providedState = (string) $request->query('state', '');

        if ($expectedState === '' || $providedState === '' || ! hash_equals($expectedState, $providedState)) {
            abort(403, 'Invalid SSO state.');
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            abort(403, 'Missing SSO authorization code.');
        }

        $payload = $this->ssoClient->exchangeCode($code, route('sso.callback'));
        if ($payload === null) {
            abort(403, 'Invalid or expired SSO authorization code.');
        }

        /** @var User|null $user */
        $user = User::query()->find($payload['user_id']);
        if ($user === null || $user->isBanned()) {
            abort(403, 'Unable to sign in with this account.');
        }

        $isCustomDomain = Domain::isCustom();

        if (! $isCustomDomain && $payload['is_new_user']) {
            $this->registrationService->completeSsoRegistration($user);
            event(new Registered($user));
        }

        // Never issue global remember_web_* cookies on custom domains.
        Auth::login($user, $isCustomDomain ? false : $payload['remember']);
        $request->session()->regenerate();
        $this->deviceService->syncSessionId($request->session()->getId());
        $request->session()->put('sso_authenticated', true);
        $request->session()->put('sso_2fa_verified', $payload['two_factor_verified']);

        if ($isCustomDomain && ($customDomain = Domain::customDomain()) !== null) {
            $baseLifetime = (int) $request->attributes->get(
                ResolveCustomDomain::BASE_SESSION_LIFETIME_ATTRIBUTE,
                config('session.lifetime', 120),
            );
            $rememberLifetime = max(
                $baseLifetime,
                (int) config('domains.custom.remember_lifetime', 60 * 24 * 30),
            );

            $request->session()->put(EnforceCustomDomain::SESSION_DOMAIN_HOST_KEY, $customDomain->domain);
            $request->session()->put(EnforceCustomDomain::SESSION_DOMAIN_ID_KEY, $customDomain->id);
            $request->session()->put(EnforceCustomDomain::SESSION_REMEMBER_KEY, $payload['remember']);
            $request->session()->put(
                EnforceCustomDomain::SESSION_EXPIRES_AT_KEY,
                now()->addMinutes($payload['remember'] ? $rememberLifetime : $baseLifetime)->getTimestamp(),
            );
            $this->sanitizeCustomDomainRedirect($request);
        }

        return $this->userAuthService->authenticated($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $sessionId = $request->hasSession() ? $request->session()->getId() : '';
        if (Domain::isCustom() && $user instanceof User && $sessionId !== '') {
            $this->deviceService->forgetBySessionId($user, $sessionId);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flush();

        if ($this->ssoClient->isEnabled()) {
            return redirect()->away($this->ssoClient->buildLogoutUrl(url('/')));
        }

        return redirect()->route('login');
    }

    protected function sanitizeCustomDomainRedirect(Request $request): void
    {
        $redirectTo = $request->session()->get('login_redirect');
        if (! is_string($redirectTo) || $redirectTo === '') {
            return;
        }

        if ($redirectTo === '/') {
            return;
        }

        $campaign = Domain::customCampaign();
        if ($campaign === null) {
            $request->session()->forget('login_redirect');

            return;
        }

        $path = (string) parse_url($redirectTo, PHP_URL_PATH);
        $allowedPrefixes = array_filter([
            $campaign->slug !== null && $campaign->slug !== '' ? '/w/' . $campaign->slug : null,
            '/w/' . $campaign->id,
        ]);

        foreach ($allowedPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return;
            }
        }

        $request->session()->forget('login_redirect');
    }
}
