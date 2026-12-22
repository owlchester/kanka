<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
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

        if ($payload['is_new_user']) {
            $this->registrationService->completeSsoRegistration($user);
            event(new Registered($user));
        }

        Auth::login($user, $payload['remember']);
        $request->session()->regenerate();
        $request->session()->put('sso_authenticated', true);
        $request->session()->put('sso_2fa_verified', $payload['two_factor_verified']);

        return $this->userAuthService->authenticated($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flush();

        if ($this->ssoClient->isEnabled()) {
            return redirect()->away($this->ssoClient->buildLogoutUrl(url('/')));
        }

        return redirect()->route('login');
    }
}
