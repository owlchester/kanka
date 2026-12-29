<?php

namespace App\Services\Auth;

use App\Facades\Domain;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class DeviceService
{
    public const COOKIE_NAME = 'kanka_trusted_device';

    public const APP_NAME = 'kanka';

    public const COOKIE_DAYS = 30;

    /**
     * Per-request memoized devices keyed by "{userId}:{token}".
     *
     * @var array<string, UserDevice|null>
     */
    protected array $resolvedDevices = [];

    protected ?UserDevice $lastDevice = null;

    public function __construct(
        protected Request $request,
        protected IpResolver $ipResolver,
    ) {}

    /**
     * Find the current device from the cookie, or create a new one.
     * Queues the device cookie on the response.
     */
    public function findOrCreate(User $user): UserDevice
    {
        $token = $this->request->cookie(self::COOKIE_NAME);

        if ($token) {
            $device = UserDevice::query()->where('token', $token)
                ->where('user_id', $user->id)
                ->first();

            if ($device) {
                $device->update([
                    'app' => $device->app ?? self::APP_NAME,
                    'session_id' => Session::getId(),
                    'ip_address' => $this->ipResolver->resolve(),
                    'last_active_at' => now(),
                ]);

                $this->queueCookie($token);
                $this->forgetDeviceCache($user->id, $token);

                return $this->lastDevice = $device;
            }
        }

        $token = Str::random(64);
        $device = UserDevice::create([
            'user_id' => $user->id,
            'app' => self::APP_NAME,
            'token' => $token,
            'session_id' => Session::getId(),
            'ip_address' => $this->ipResolver->resolve(),
            'user_agent' => $this->request->userAgent(),
            'last_active_at' => now(),
        ]);

        $this->queueCookie($token);
        $this->forgetDeviceCache($user->id, $token);

        return $this->lastDevice = $device;
    }

    /**
     * Update the session_id recorded on the device created/updated earlier in this request
     * (e.g. after session()->regenerate() rotates the ID following Auth::login()).
     */
    public function syncSessionId(string $sessionId): void
    {
        if ($this->lastDevice === null || $sessionId === '' || $this->lastDevice->session_id === $sessionId) {
            return;
        }

        $this->lastDevice->updateQuietly(['session_id' => $sessionId]);
        $this->forgetDeviceCache($this->lastDevice->user_id, $this->lastDevice->token);
    }

    /**
     * Delete any device record associated with a specific session ID for the given user.
     */
    public function forgetBySessionId(User $user, string $sessionId): void
    {
        if ($sessionId === '') {
            return;
        }

        $devices = UserDevice::query()
            ->where('user_id', $user->id)
            ->where('session_id', $sessionId)
            ->get();

        foreach ($devices as $device) {
            $this->forgetDeviceCache($device->user_id, $device->token);
            $device->delete();
        }
    }

    private function queueCookie(string $token): void
    {
        if (Domain::isCustom()) {
            return;
        }

        Cookie::queue(
            self::COOKIE_NAME,
            $token,
            60 * 24 * self::COOKIE_DAYS,
            '/',
            config('trusted_device.cookie_domain'),
            config('session.secure'),
            true,
            false,
            'lax'
        );
    }

    /**
     * Find the device matching the current request's cookie for a given user.
     */
    public function findForUser(User $user): ?UserDevice
    {
        $token = request()->cookie(self::COOKIE_NAME);
        if (! $token) {
            return null;
        }

        $memoKey = $user->id . ':' . $token;
        if (array_key_exists($memoKey, $this->resolvedDevices)) {
            return $this->resolvedDevices[$memoKey];
        }

        $cacheKey = $this->cacheKey($user->id, $token);
        if (! app()->environment('testing')) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                $device = (new UserDevice)->newFromBuilder($cached);

                return $this->resolvedDevices[$memoKey] = $device;
            }
        }

        $device = UserDevice::query()->where('token', $token)
            ->where('user_id', $user->id)
            ->first();

        if ($device !== null && ! app()->environment('testing')) {
            Cache::put($cacheKey, $device->getAttributes(), 300);
        }

        return $this->resolvedDevices[$memoKey] = $device;
    }

    /**
     * Update session_id and last_active_at, rate-limited to once per hour.
     */
    public function touchActivity(UserDevice $device): void
    {
        if ($device->last_active_at->lt(now()->subHour())) {
            $device->update([
                'session_id' => Session::getId(),
                'ip_address' => $this->ipResolver->resolve(),
                'last_active_at' => now(),
            ]);
            $this->forgetDeviceCache($device->user_id, $device->token);
        } elseif ($device->session_id !== Session::getId()) {
            $device->updateQuietly(['session_id' => Session::getId()]);
            $this->forgetDeviceCache($device->user_id, $device->token);
        }
    }

    public function markTwoFactorVerified(UserDevice $device): void
    {
        $device->update(['two_factor_verified_at' => now()]);
        $this->forgetDeviceCache($device->user_id, $device->token);
    }

    /**
     * Revoke a device: delete the DB record and destroy its Redis session immediately.
     */
    public function revoke(UserDevice $device): void
    {
        if ($device->session_id) {
            Session::getHandler()->destroy($device->session_id);
        }

        $this->forgetDeviceCache($device->user_id, $device->token);
        $device->delete();
    }

    private function cacheKey(int $userId, string $token): string
    {
        return 'user_device:' . $userId . ':' . hash('sha256', $token);
    }

    private function forgetDeviceCache(int $userId, ?string $token): void
    {
        if (! $token) {
            return;
        }

        unset($this->resolvedDevices[$userId . ':' . $token]);
        Cache::forget($this->cacheKey($userId, $token));
    }

    /**
     * Revoke all devices for a user except the one matching the current cookie.
     */
    public function revokeOthers(User $user): void
    {
        $currentToken = request()->cookie(self::COOKIE_NAME);

        $others = UserDevice::query()->where('user_id', $user->id)
            ->when($currentToken, fn ($q) => $q->where('token', '!=', $currentToken))
            ->get();

        foreach ($others as $device) {
            $this->revoke($device);
        }
    }
}
