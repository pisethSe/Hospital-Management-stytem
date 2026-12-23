<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role = $request->input('role')) {
            $query->where('role', $role);
        }

        $users = $query->latest()->paginate($this->perPage(request()));

        return response()->json(compact('users'));
    }

    public function create()
    {
        return response()->json((object) []);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:admin,receptionist,doctor,nurse,pharmacist,lab_staff,cashier',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

        $validated['password'] = Hash::make($validated['password']);

        User::create($validated);

        return response()->json(['message' => __('User created successfully.')]);
    }

    public function show(User $user)
    {
        return response()->json(compact('user'));
    }

    public function edit(User $user)
    {
        return response()->json(compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => "required|email|unique:users,email,{$user->id}",
            'role' => 'required|in:admin,receptionist,doctor,nurse,pharmacist,lab_staff,cashier',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        if ($user->id === auth()->id() && (! $request->boolean('is_active', true) || $validated['role'] !== $user->role)) {
            return response()->json(['message' => 'Your own role and access must stay active.'], 422);
        }
        if ($request->filled('password')) {
            $validated['password'] = Hash::make($request->password);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return response()->json(['message' => __('User updated successfully.')]);
    }

    public function destroy(User $user)
    {
        if ($user->doctor()->exists() || AuditLog::where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Deactivate this account to preserve linked records.'], 422);
        }
        if ($user->id === auth()->id()) {
            return response()->json(['message' => __('You cannot delete your own account.')], 422);
        }

        $user->delete();

        return response()->json(['message' => __('User deleted successfully.')]);
    }
}
