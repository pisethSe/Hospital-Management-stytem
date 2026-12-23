<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $query = Patient::withCount(['visits', 'appointments']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('patient_code', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhereRaw("first_name || ' ' || last_name like ?", ["%{$search}%"])
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $patients = $query->latest()->orderByDesc('id')->paginate($this->perPage($request));

        return response()->json(compact('patients'));
    }

    public function create()
    {
        $patientCode = Patient::generatePatientCode();

        return response()->json(compact('patientCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_code' => 'required|unique:patients,patient_code',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'nullable|date|before:today',
            'gender' => 'required|in:male,female,other',
            'blood_group' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'zip_code' => 'nullable|string|max:20',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'insurance_provider' => 'nullable|string|max:255',
            'insurance_number' => 'nullable|string|max:100',
            'allergies' => 'nullable|string|max:1000',
            'medical_history' => 'nullable|string|max:1000',
        ]);

        Patient::create($validated);

        return response()->json(['message' => __('Patient registered successfully.')]);
    }

    public function show(Patient $patient)
    {
        $patient->load(['visits' => function ($q) {
            $q->with('doctor.user')->latest();
        }, 'medicalRecords' => function ($q) {
            $q->with('doctor.user')->latest();
        }, 'appointments' => function ($q) {
            $q->with('doctor.user')->orderByDesc('appointment_date')->orderBy('appointment_time');
        }]);

        return response()->json(compact('patient'));
    }

    public function edit(Patient $patient)
    {
        return response()->json(compact('patient'));
    }

    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'nullable|date|before:today',
            'gender' => 'required|in:male,female,other',
            'blood_group' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'zip_code' => 'nullable|string|max:20',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'insurance_provider' => 'nullable|string|max:255',
            'insurance_number' => 'nullable|string|max:100',
            'allergies' => 'nullable|string|max:1000',
            'medical_history' => 'nullable|string|max:1000',
        ]);

        $patient->update($validated);

        return response()->json(['message' => __('Patient updated successfully.')]);
    }

    public function destroy(Patient $patient)
    {
        if ($patient->visits()->exists() || $patient->admissions()->exists() || $patient->invoices()->exists()) {
            return response()->json(['message' => __('Cannot delete patient with existing visits, admissions, or invoices.')], 422);
        }

        $patient->delete();

        return response()->json(['message' => __('Patient deleted successfully.')]);
    }

    public function history(Patient $patient)
    {
        $patient->load([
            'visits' => function ($q) {
                $q->with(['doctor.user', 'medicalRecord'])->latest('visit_date');
            },
            'prescriptions' => function ($q) {
                $q->with(['items.medicine', 'doctor.user'])->latest();
            },
            'labOrders' => function ($q) {
                $q->with(['items.labTest', 'doctor.user'])->latest();
            },
        ]);

        return response()->json(compact('patient'));
    }
}
