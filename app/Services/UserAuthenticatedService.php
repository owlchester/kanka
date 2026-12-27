<?php

namespace App\Services;

use App\Facades\Domain;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class UserAuthenticatedService
{
    /**
     * @return RedirectResponse
     */
    public function authenticated(User $user)
    {
        // If the user is login in from a 403 page, go there now first
        $redirectTo = session()->get('login_redirect');
        if (! empty($redirectTo)) {
            session()->remove('login_redirect');
            // 2FA redirects are handled by the OTP middleware
            if (config('google2fa.enabled')) {
                session(['2fa_redirect' => $redirectTo]);
            }

            return redirect()->to($redirectTo);
        }

        if (Domain::isCustom()) {
            return redirect()->to('/');
        }

        return redirect()->route('home');
    }
}
