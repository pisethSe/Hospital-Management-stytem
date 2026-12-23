<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // 1. Session locale (set by language switch button) takes priority
        if (session()->has('locale')) {
            App::setLocale(session('locale'));

            return $next($request);
        }

        // 2. Fall back to UX settings language for logged-in users
        if (auth()->check()) {
            $user = auth()->user();
            $settings = $user->ux_settings ? json_decode($user->ux_settings, true) : [];
            $lang = $settings['language'] ?? null;
            if ($lang && in_array($lang, ['en', 'km'])) {
                App::setLocale($lang);
                session(['locale' => $lang]);

                return $next($request);
            }
        }

        // 3. Default
        App::setLocale(config('app.locale'));

        return $next($request);
    }
}
