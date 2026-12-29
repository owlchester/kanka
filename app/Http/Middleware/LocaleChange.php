<?php

namespace App\Http\Middleware;

use App\Facades\Identity as IdentityFacade;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

class LocaleChange
{
    /**
     * List of languages that are no longer available
     *
     * @var array<int, string>
     */
    protected const DISABLED_LANGS = ['he', 'hr', 'hu', 'ca', 'gl'];

    public function handle(Request $request, Closure $next)
    {
        // Never bother with any of these requests
        if (
            $request->is(
                'subscription-api/*',
                'oauth/*'
            )
        ) {
            return $next($request);
        }

        // If it's not a get request, don't touch it either
        if (! $request->isMethod('get')) {
            $locale = $this->currentLocale();
            LaravelLocalization::setLocale($locale);

            return $next($request);
        }

        // If we are impersonating someone, you guessed it, don't touch it either
        if (IdentityFacade::isImpersonating()) {
            return $next($request);
        }

        $locale = $this->currentLocale();
        LaravelLocalization::setLocale($locale);

        return $next($request);
    }

    public static function isValidLocale(string $locale): bool
    {
        $locales = LaravelLocalization::getSupportedLocales();
        if (! array_key_exists($locale, $locales)) {
            return false;
        }

        return ! in_array($locale, self::DISABLED_LANGS, true);
    }

    protected function currentLocale(): string
    {
        if (auth()->check()) {
            return auth()->user()->locale;
        }

        // Unlogged users can change language, we keep it in a cookie
        $locale = Cookie::get('kanka_locale');

        return is_string($locale) && $locale !== '' && self::isValidLocale($locale) ? $locale : 'en-US';
    }
}
