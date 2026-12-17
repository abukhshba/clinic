<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Language priority: the signed-in user's saved preference, then the guest's session choice, then the app default (Arabic).
 */
class SetLocale
{
    public const SESSION_KEY = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $locale = $user instanceof User
            ? $user->locale
            : Locale::tryFrom((string) $request->session()->get(self::SESSION_KEY));

        if ($locale) {
            app()->setLocale($locale->value);
        }

        return $next($request);
    }
}
