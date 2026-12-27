<?php

namespace App\Http\Middleware;

use App\Facades\Domain;
use Closure;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Session\CacheBasedSessionHandler;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\Store;

class ConditionalStartSession extends StartSession
{
    public const STATELESS_ATTRIBUTE = 'stateless_guest';

    protected ?Session $activeSession = null;

    protected ?Request $activeRequest = null;

    public function getSession(Request $request)
    {
        return tap($this->manager->driver(), function ($session) use ($request) {
            $session->setName($this->manager->getSessionConfig()['cookie']);
            $session->setId($request->cookies->get($session->getName()));
        });
    }

    /**
     * Handle the given request within session state.
     *
     * @param  Session  $session
     * @return mixed
     */
    protected function handleStatefulRequest(Request $request, $session, Closure $next)
    {
        $this->activeSession = $session;
        $this->activeRequest = $request;

        try {
            return parent::handleStatefulRequest($request, $session, $next);
        } finally {
            $this->activeSession = null;
            $this->activeRequest = null;
        }
    }

    protected function getSessionLifetimeInSeconds()
    {
        if (Domain::isCustom()) {
            if ($this->isRememberedCustomDomainSession($this->activeSession)) {
                return $this->customDomainRememberLifetimeMinutes() * 60;
            }

            return $this->baseSessionLifetimeMinutes() * 60;
        }

        return parent::getSessionLifetimeInSeconds();
    }

    protected function saveSession($request)
    {
        $session = $this->activeSession;
        $isCustomDomain = Domain::isCustom();
        $isRememberedCustomDomain = $this->isRememberedCustomDomainSession($session);

        parent::saveSession($request);

        if (! $isCustomDomain || $request->isPrecognitive() || ! $session instanceof Store) {
            return;
        }

        $handler = $session->getHandler();
        if (! $handler instanceof CacheBasedSessionHandler) {
            return;
        }

        $ttlMinutes = $isRememberedCustomDomain
            ? $this->customDomainRememberLifetimeMinutes()
            : $this->baseSessionLifetimeMinutes();

        $payload = $handler->read($session->getId());
        if ($payload !== '') {
            $handler->getCache()->put(
                $session->getId(),
                $payload,
                $ttlMinutes * 60,
            );
        }
    }

    protected function isRememberedCustomDomainSession(?Session $session): bool
    {
        return Domain::isCustom()
            && $session !== null
            && $session->get(EnforceCustomDomain::SESSION_REMEMBER_KEY) === true;
    }

    protected function baseSessionLifetimeMinutes(): int
    {
        if ($this->activeRequest !== null && $this->activeRequest->attributes->has(ResolveCustomDomain::BASE_SESSION_LIFETIME_ATTRIBUTE)) {
            return (int) $this->activeRequest->attributes->get(ResolveCustomDomain::BASE_SESSION_LIFETIME_ATTRIBUTE);
        }

        return (int) ($this->manager->getSessionConfig()['lifetime'] ?? 120);
    }

    protected function customDomainRememberLifetimeMinutes(): int
    {
        return max(
            $this->baseSessionLifetimeMinutes(),
            (int) config('domains.custom.remember_lifetime', 60 * 24 * 30),
        );
    }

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

        if (! Domain::isCustom()) {
            foreach ($request->cookies->keys() as $cookieName) {
                if (str_starts_with($cookieName, 'remember_web_')) {
                    return true;
                }
            }
        }

        if ($request->is(
            'login',
            'login/*',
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
