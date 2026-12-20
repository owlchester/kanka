<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\SocialLogin;
use App\Services\Auth\SsoClientService;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */
    use SendsPasswordResetEmails;

    public function showLinkRequestForm(): View|RedirectResponse
    {
        if (app(SsoClientService::class)->isEnabled()) {
            return redirect()->away(app(SsoClientService::class)->buildForgotPasswordUrl());
        }

        return view('auth.passwords.email');
    }

    protected function validateEmail(Request $request)
    {
        $request->validate($this->rules());
    }

    protected function rules(): array
    {
        return [
            'email' => ['required', 'email', new SocialLogin],
        ];
    }
}
