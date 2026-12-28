<?php

namespace App\Services\Auth;

use App\Facades\Domain;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SsoClientService
{
    public const CUSTOM_DOMAIN_CLIENT = 'custom_domain';

    public function isEnabled(): bool
    {
        return config('auth.driver') === 'sso';
    }

    public function clientKey(): string
    {
        if (Domain::isCustom()) {
            return self::CUSTOM_DOMAIN_CLIENT;
        }

        return (string) config('auth.sso.client', 'kanka');
    }

    public function buildLoginUrl(string $callbackUrl, string $state): string
    {
        return $this->buildAuthUrl('/login', $callbackUrl, $state);
    }

    public function buildRegisterUrl(string $callbackUrl, string $state): string
    {
        return $this->buildAuthUrl('/register', $callbackUrl, $state);
    }

    public function buildForgotPasswordUrl(): string
    {
        $baseUrl = rtrim((string) config('auth.sso.url', ''), '/');
        if ($baseUrl === '') {
            throw new RuntimeException('AUTH_URL must be configured when AUTH_DRIVER=sso.');
        }

        return $baseUrl . '/forgot-password';
    }

    public function buildLogoutUrl(?string $returnTo = null): string
    {
        $baseUrl = rtrim((string) config('auth.sso.url', ''), '/');
        if ($baseUrl === '') {
            return url('/');
        }

        $params = [
            'client' => $this->clientKey(),
        ];

        if ($returnTo !== null && $returnTo !== '') {
            $params['return_to'] = $returnTo;
        }

        return $baseUrl . '/logout?' . http_build_query($params);
    }

    /**
     * @return array{user_id: int, two_factor_verified: bool, is_new_user: bool, remember: bool, authenticated_at: int}|null
     */
    public function exchangeCode(string $code, string $redirectUri): ?array
    {
        $internalUrl = rtrim((string) config('auth.sso.internal_url', ''), '/');
        $secret = (string) config('auth.sso.secret', '');

        if ($internalUrl === '' || $secret === '' || $code === '') {
            return null;
        }

        $response = Http::withToken($secret)
            ->acceptJson()
            ->timeout(5)
            ->post($internalUrl . '/api/sso/exchange', [
                'code' => $code,
                'client' => $this->clientKey(),
                'redirect_uri' => $redirectUri,
            ]);

        if (! $response->successful()) {
            return null;
        }

        $data = $response->json();
        if (! is_array($data) || ! isset($data['user_id'])) {
            return null;
        }

        return [
            'user_id' => (int) $data['user_id'],
            'two_factor_verified' => (bool) ($data['two_factor_verified'] ?? false),
            'is_new_user' => (bool) ($data['is_new_user'] ?? false),
            'remember' => (bool) ($data['remember'] ?? true),
            'authenticated_at' => (int) ($data['authenticated_at'] ?? 0),
        ];
    }

    protected function buildAuthUrl(string $path, string $callbackUrl, string $state): string
    {
        $baseUrl = rtrim((string) config('auth.sso.url', ''), '/');
        if ($baseUrl === '') {
            throw new RuntimeException('AUTH_URL must be configured when AUTH_DRIVER=sso.');
        }

        $query = http_build_query([
            'client' => $this->clientKey(),
            'return_to' => $callbackUrl,
            'state' => $state,
        ]);

        return $baseUrl . $path . '?' . $query;
    }
}
