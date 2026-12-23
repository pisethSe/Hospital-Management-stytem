<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $query = Doctor::with(['user', 'department']);

        if ($search = $request->input('search')) {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            })->orWhere('doctor_code', 'like', "%{$search}%")
                ->orWhere('specialization', 'like', "%{$search}%");
        }

        $doctors = $query->latest()->paginate($this->perPage(request()));

        return response()->json(compact('doctors'));
    }

    public function create()
    {
        $departments = Department::where('is_active', true)->get();
        $doctorCode = 'DOC'.str_pad(Doctor::count() + 1, 4, '0', STR_PAD_LEFT);

        return response()->json(compact('departments', 'doctorCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'password' => 'required|string|min:8|confirmed',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'department_id' => 'nullable|exists:departments,id',
            'doctor_code' => 'required|unique:doctors,doctor_code',
            'specialization' => 'nullable|string|max:255',
            'qualification' => 'nullable|string|max:255',
            'consultation_fee' => 'required|numeric|min:0',
            'schedule' => 'nullable|string|max:500',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'doctor',
            'phone' => $validated['phone'] ?? null,
        ]);

        $validated['user_id'] = $user->id;
        unset($validated['password']);
        unset($validated['name'], $validated['email'], $validated['phone']);

        Doctor::create($validated);

        return response()->json(['message' => __('Doctor added successfully.')]);
    }

    public function show(Doctor $doctor)
    {
        $doctor->load(['user', 'department', 'visits' => function ($q) {
            $q->with('patient')->latest()->take(10);
        }]);

        return response()->json(compact('doctor'));
    }

    public function edit(Doctor $doctor)
    {
        $departments = Department::where('is_active', true)->get();

        $doctor->load('user');

        return response()->json(compact('doctor', 'departments'));
    }

    public function update(Request $request, Doctor $doctor)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => "required|email|unique:users,email,{$doctor->user_id}",
            'phone' => 'nullable|string|max:20',
            'department_id' => 'nullable|exists:departments,id',
            'specialization' => 'nullable|string|max:255',
            'qualification' => 'nullable|string|max:255',
            'consultation_fee' => 'required|numeric|min:0',
            'schedule' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        $doctor->user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ]);

        unset($validated['name'], $validated['email'], $validated['phone']);
        $doctor->update($validated);

        return response()->json(['message' => __('Doctor updated successfully.')]);
    }

    public function destroy(Doctor $doctor)
    {
        if ($doctor->appointments()->exists() || $doctor->visits()->exists() || Admission::where('doctor_id', $doctor->id)->exists()) {
            return response()->json(['message' => 'Deactivate this doctor to preserve linked records.'], 422);
        }
        $doctor->user->delete();
        $doctor->delete();

        return response()->json(['message' => __('Doctor deleted successfully.')]);
    }
}
