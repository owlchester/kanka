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
            session()->forget('url.intended');
            // 2FA redirects are handled by the OTP middleware
            if (config('google2fa.enabled')) {
                session(['2fa_redirect' => $redirectTo]);
            }

            return redirect()->to($redirectTo);
        }

        if (Domain::isCustom()) {
            session()->forget('url.intended');

            return redirect()->to('/');
        }

        $intended = session()->pull('url.intended');
        if (is_string($intended) && $this->isSafeIntendedUrl($intended)) {
            if (config('google2fa.enabled')) {
                session(['2fa_redirect' => $intended]);
            }

            return redirect()->to($intended);
        }

        return redirect()->route('home');
    }

    protected function isSafeIntendedUrl(string $url): bool
    {
        if ($url === '' || str_contains($url, '\\')) {
            return false;
        }

        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//');
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $currentHost = strtolower((string) request()->getHost());

        return in_array($scheme, ['http', 'https'], true)
            && $host !== ''
            && $host === $currentHost;
    }
}
