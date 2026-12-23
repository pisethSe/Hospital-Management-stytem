<?php

namespace App\Http\Controllers;

use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class SessionController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $modules = [];
        if ($user) {
            // Derive navigation from the same role checks that protect each resource.
            foreach (Route::getRoutes() as $route) {
                if (! str_ends_with($route->getName() ?? '', '.index')) {
                    continue;
                }
                foreach ($route->middleware() as $entry) {
                    if (str_starts_with($entry, 'role:') && ! in_array($user->role, explode(',', substr($entry, 5)))) {
                        continue 2;
                    }
                }
                $modules[] = $route->uri();
            }
        }

        return response()->json([
            'user' => $user?->only('id', 'name', 'email', 'role', 'phone'),
            'preferences' => json_decode($user?->ux_settings ?? '{}'),
            'unread' => $user ? NotificationLog::where('user_id', $user->id)->where('is_read', false)->count() : 0,
            'modules' => $modules,
            'csrf' => csrf_token(),
            'today' => today()->toDateString(),
            'setup' => app()->environment(['local', 'testing']) && ! User::exists(),
            'demo' => app()->environment('local') && User::where('email', 'admin@hms.test')->exists(),
        ]);
    }
}
