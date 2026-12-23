<?php

namespace App\Http\Controllers;

use App\Models\MedicalRecord;
use App\Models\Visit;
use Illuminate\Http\Request;

class MedicalRecordController extends Controller
{
    public function index(Request $request)
    {
        $query = MedicalRecord::with(['patient', 'doctor.user', 'visit']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('diagnosis', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($pq) => $pq->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"));
            });
        }

        $medicalRecords = $query->latest()->paginate($this->perPage(request()));

        return response()->json(compact('medicalRecords'));
    }

    public function create()
    {
        $visits = Visit::with(['patient', 'doctor.user'])
            ->whereDoesntHave('medicalRecord')
            ->get();

        return response()->json(compact('visits'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'visit_id' => 'required|exists:visits,id|unique:medical_records,visit_id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'diagnosis' => 'required|string|max:1000',
            'treatment_plan' => 'nullable|string|max:2000',
            'findings' => 'nullable|string|max:2000',
            'recommendations' => 'nullable|string|max:2000',
            'temperature' => 'nullable|numeric|min:30|max:50',
            'blood_pressure_systolic' => 'nullable|numeric|min:50|max:300',
            'blood_pressure_diastolic' => 'nullable|numeric|min:30|max:200',
            'pulse_rate' => 'nullable|numeric|min:30|max:250',
            'weight' => 'nullable|numeric|min:0|max:500',
            'height' => 'nullable|numeric|min:0|max:300',
        ]);
        $this->checkEncounter($validated);

        MedicalRecord::create($validated);

        return response()->json(['message' => __('Medical record created successfully.')]);
    }

    public function show(MedicalRecord $medicalRecord)
    {
        $medicalRecord->load(['patient', 'doctor.user', 'visit']);

        return response()->json(compact('medicalRecord'));
    }

    public function edit(MedicalRecord $medicalRecord)
    {
        $visits = Visit::with(['patient', 'doctor.user'])->get();

        return response()->json(compact('medicalRecord', 'visits'));
    }

    public function update(Request $request, MedicalRecord $medicalRecord)
    {
        $validated = $request->validate([
            'diagnosis' => 'required|string|max:1000',
            'treatment_plan' => 'nullable|string|max:2000',
            'findings' => 'nullable|string|max:2000',
            'recommendations' => 'nullable|string|max:2000',
            'temperature' => 'nullable|numeric|min:30|max:50',
            'blood_pressure_systolic' => 'nullable|numeric|min:50|max:300',
            'blood_pressure_diastolic' => 'nullable|numeric|min:30|max:200',
            'pulse_rate' => 'nullable|numeric|min:30|max:250',
            'weight' => 'nullable|numeric|min:0|max:500',
            'height' => 'nullable|numeric|min:0|max:300',
        ]);

        $medicalRecord->update($validated);

        return response()->json(['message' => __('Medical record updated successfully.')]);
    }

    public function destroy(MedicalRecord $medicalRecord)
    {
        $medicalRecord->delete();

        return response()->json(['message' => __('Medical record deleted successfully.')]);
    }
}
