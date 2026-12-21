<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\AccountEmail;
use App\Rules\AccountName;
use App\Rules\Recaptcha;
use App\Services\Auth\SsoClientService;
use App\Services\Users\RegistrationService;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */
    use RegistersUsers;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(protected RegistrationService $registrationService)
    {
        $this->middleware('guest');
        $this->middleware('login.redirect');
    }

    public function showRegistrationForm(Request $request): View|RedirectResponse
    {
        if (app(SsoClientService::class)->isEnabled()) {
            return app(SsoController::class)->redirectToRegister($request);
        }

        return view('auth.register');
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        $rules = [
            'name' => ['required', 'string', 'max:255', 'min:2', new AccountName],
            'email' => ['required', 'string', 'email:rfc,dns', 'max:255', 'unique:users', new AccountEmail],
            'password' => ['required', 'string', 'min:8'],
        ];
        if (config('auth.recaptcha.enabled')) {
            $rules['g-recaptcha-response'] = ['required', 'string', new Recaptcha];
        }

        return Validator::make($data, $rules);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @return User
     */
    protected function create(array $data)
    {
        return $this->registrationService->register(
            [
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ],
            subscribeNewsletter: ! empty($data['newsletter']),
        );
    }

    protected function redirectTo(): string
    {
        return session()->pull('login_redirect', route('home'));
    }
}
