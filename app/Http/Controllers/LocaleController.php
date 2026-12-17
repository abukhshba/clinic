<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    /**
     * Switch the interface language. Signed-in users keep it on their account; guests keep it for the session.
     */
    public function __invoke(Request $request, Locale $locale): RedirectResponse
    {
        $request->user()?->update(['locale' => $locale]);
        $request->session()->put(SetLocale::SESSION_KEY, $locale->value);

        return back();
    }
}
