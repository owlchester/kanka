<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

class ConditionalStartSession extends StartSession
{
    public const STATELESS_ATTRIBUTE = 'stateless_guest';

    /**
     * Handle an incoming request.
     *
     * @param  Request  $request
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (! $this->sessionConfigured()) {
            return $next($request);
        }

        if (! $this->shouldStartStatefulSession($request)) {
            $request->attributes->set(self::STATELESS_ATTRIBUTE, true);

            $originalDriver = $this->manager->getDefaultDriver();
            $this->manager->setDefaultDriver('array');

            try {
                $session = clone $this->manager->driver('array');
                $session->start();
                $request->setLaravelSession($session);

                return $next($request);
            } finally {
                $this->manager->setDefaultDriver($originalDriver);
            }
        }

        return parent::handle($request, $next);
    }

    protected function shouldStartStatefulSession(Request $request): bool
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return true;
        }

        if (auth()->hasUser()) {
            return true;
        }

        if (app()->runningUnitTests() && $this->manager->driver()->isStarted()) {
            return true;
        }

        $sessionCookie = $this->manager->getSessionConfig()['cookie'];
        if ($request->cookies->has($sessionCookie)) {
            return true;
        }

        foreach ($request->cookies->keys() as $cookieName) {
            if (str_starts_with($cookieName, 'remember_web_')) {
                return true;
            }
        }

        if ($request->is(
            'login',
            'login/*',
            'login-as',
            'login-as-user/*',
            'logout',
            'register',
            'password/*',
            'email/*',
            'auth/*',
            'oauth/*',
            'validation/*',
            'invitation/*',
            'new-campaign',
            'assistance',
            'r/*',
            'settings',
            'settings/*',
        )) {
            return true;
        }

        if ($request->hasAny(['utm_campaign', 'utm_id', 'utm_source', 'utm_medium'])) {
            return true;
        }

        return false;
    }
}
