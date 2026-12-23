<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class IsActiveMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && ! auth()->user()->is_active) {
            auth()->logout();
            abort(401, 'Your account has been deactivated.');
        }

        return $next($request);
    }
}
