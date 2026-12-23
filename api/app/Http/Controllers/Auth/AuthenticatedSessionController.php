<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\UxSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): JsonResponse
    {
        return response()->json(['csrf' => csrf_token()]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $landing = 'dashboard';
        if ($user = $request->user()) {
            $settings = $user->ux_settings ? json_decode($user->ux_settings, true) : [];
            $landing = UxSettings::get($settings, 'landing_page', 'dashboard');
        }

        $routes = [
            'dashboard' => 'dashboard',
            'patients' => 'patients.index',
            'appointments' => 'appointments.index',
            'billing' => 'invoices.index',
        ];

        return redirect()->intended(route($routes[$landing] ?? 'dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
