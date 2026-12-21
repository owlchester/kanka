<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\SocialLogin;
use App\Services\Auth\SsoClientService;
use App\Services\UserAuthenticatedService;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */
    use AuthenticatesUsers;

    public UserAuthenticatedService $userAuthService;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(UserAuthenticatedService $userAuthService)
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('login.redirect')->except('logout');

        $this->userAuthService = $userAuthService;
    }

    public function showLoginForm(Request $request): View|RedirectResponse
    {
        if (app(SsoClientService::class)->isEnabled()) {
            return app(SsoController::class)->redirect($request);
        }

        return view('auth.login');
    }

    protected function authenticated(Request $request, $user)
    {
        $response = $this->userAuthService->authenticated($user);

        return $response;
    }

    protected function redirectTo(Request $request): string
    {
        return route('home');
    }

    /**
     * Make sure a social login can't log in with a password
     */
    protected function validateLogin(Request $request)
    {
        $request->validate([
            $this->username() => [
                'required',
                'string',
                new SocialLogin,
            ],
            'password' => 'required|string',
        ]);
    }
}
