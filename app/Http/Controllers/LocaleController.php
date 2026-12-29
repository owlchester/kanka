<?php

namespace App\Http\Controllers;

use App\Enums\UserAction;
use App\Facades\Identity as IdentityFacade;
use App\Facades\UserLogger;
use App\Http\Middleware\LocaleChange;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class LocaleController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        if (IdentityFacade::isImpersonating()) {
            return redirect()->back();
        }

        $locale = $request->input('lang');
        if (! is_string($locale) || ! LocaleChange::isValidLocale($locale)) {
            return redirect()->back();
        }

        if (auth()->check()) {
            /** @var User $user */
            $user = auth()->user();
            UserLogger::user($user)->log(UserAction::lang, ['from' => $user->locale, 'to' => $locale]);
            $user->locale = $locale;
            $user->saveQuietly();

            return redirect()->back();
        }

        return redirect()->back()->withCookie(
            Cookie::make('kanka_locale', $locale)
        );
    }
}
