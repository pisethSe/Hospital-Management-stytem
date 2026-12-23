<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\RedirectResponse;

class WorkspaceResponse
{
    public function handle(Request $request, Closure $next)
    {
        // Keep multi-model writes (admissions, receipts and payments) together.
        if ($request->isMethodSafe() || $request->is('login', 'logout', 'forgot-password', 'reset-password', 'confirm-password')) {
            $response = $next($request);
        } else {
            DB::beginTransaction();
            try {
                $response = $next($request);
                if ($response->getStatusCode() >= 400) {
                    DB::rollBack();
                } else {
                    DB::commit();
                }
            } catch (\Throwable $exception) {
                DB::rollBack();
                throw $exception;
            }
        }

        // Laravel's session and password controllers normally redirect after a POST.
        if ($request->expectsJson() && $response instanceof RedirectResponse) {
            $errors = session()->pull('errors')?->getBag('default')->messages();
            $response = response()->json([
                'csrf' => csrf_token(),
                'errors' => $errors,
                'message' => $errors ? collect($errors)->flatten()->first() : session()->pull('status'),
            ], $errors ? 422 : 200);
        }
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
