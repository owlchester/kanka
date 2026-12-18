<?php

namespace App\Models;

use App\Services\Auth\DeviceService;
use Exception;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FALaravel\Support\Authenticator;

class OTPAuthentication extends Authenticator
{
    protected function canPassWithoutCheckingOTP(): bool
    {
        if ($this->noUserIsAuthenticated() || ! $this->isEnabled() || $this->twoFactorAuthStillValid()) {
            return true;
        }

        $user = $this->getUser();
        $has2fa = Cache::remember(
            PasswordSecurity::twoFactorCacheKey($user->id),
            3600,
            fn (): bool => (bool) $user->passwordSecurity?->google2fa_enable,
        );

        if (! $has2fa) {
            return true;
        }

        return $this->deviceIsVerified();
    }

    public function login(): void
    {
        parent::login();
        $this->markDeviceVerified();
    }

    protected function getGoogle2FaSecretkey(): mixed
    {
        try {
            $secret = $this->getUser()->passwordSecurity->{$this->config('otp_secret_column')};
        } catch (Exception) {
            $secret = $this->getUser()->passwordSecurity;
        }

        if (empty($secret)) {
            return redirect()->action('PasswordSecurityController@generate2faSecretCode');
        }

        return $secret;
    }

    private function deviceIsVerified(): bool
    {
        $device = app(DeviceService::class)->findForUser($this->getUser());

        return $device !== null && $device->isTwoFactorVerified();
    }

    private function markDeviceVerified(): void
    {
        $deviceService = app(DeviceService::class);
        $device = $deviceService->findForUser($this->getUser());

        if ($device !== null) {
            $deviceService->markTwoFactorVerified($device);
        }
    }
}
