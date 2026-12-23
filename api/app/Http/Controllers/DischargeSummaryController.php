<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\DischargeSummary;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Http\Request;

class DischargeSummaryController extends Controller
{
    public function index(Request $request)
    {
        $query = DischargeSummary::with(['patient', 'doctor.user', 'admission']);

        if ($patientId = $request->input('patient_id')) {
            $query->where('patient_id', $patientId);
        }

        $summaries = $query->latest()->paginate($this->perPage(request()));
        $patients = Patient::latest()->get();

        return response()->json(compact('summaries', 'patients'));
    }

    public function create()
    {
        $patients = Patient::latest()->get();
        $doctors = Doctor::with('user')->where('is_active', true)->get();
        $admissions = Admission::where('status', 'discharged')
            ->with('patient')
            ->latest()
            ->get();

        return response()->json(compact('patients', 'doctors', 'admissions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'admission_id' => 'required|exists:admissions,id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'final_diagnosis' => 'required|string',
            'treatment_given' => 'nullable|string',
            'condition_at_discharge' => 'nullable|string',
            'discharge_instructions' => 'nullable|string',
            'follow_up_instructions' => 'nullable|string',
            'follow_up_date' => 'nullable|date',
            'medications_on_discharge' => 'nullable|string',
            'progress_notes' => 'nullable|string',
        ]);
        $this->checkEncounter($validated);

        DischargeSummary::create($validated);

        return response()->json(['message' => __('Discharge summary created successfully.')]);
    }

    public function show(DischargeSummary $dischargeSummary)
    {
        $dischargeSummary->load(['patient', 'doctor.user', 'admission']);

        return response()->json(compact('dischargeSummary'));
    }

    public function edit(DischargeSummary $dischargeSummary)
    {
        $patients = Patient::latest()->get();
        $doctors = Doctor::with('user')->where('is_active', true)->get();
        $admissions = Admission::with('patient')->latest()->get();

        return response()->json(compact('dischargeSummary', 'patients', 'doctors', 'admissions'));
    }

    public function update(Request $request, DischargeSummary $dischargeSummary)
    {
        $validated = $request->validate([
            'admission_id' => 'required|exists:admissions,id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'final_diagnosis' => 'required|string',
            'treatment_given' => 'nullable|string',
            'condition_at_discharge' => 'nullable|string',
            'discharge_instructions' => 'nullable|string',
            'follow_up_instructions' => 'nullable|string',
            'follow_up_date' => 'nullable|date',
            'medications_on_discharge' => 'nullable|string',
            'progress_notes' => 'nullable|string',
        ]);
        $this->checkEncounter($validated);

        $dischargeSummary->update($validated);

        return response()->json(['message' => __('Discharge summary updated successfully.')]);
    }

    public function destroy(DischargeSummary $dischargeSummary)
    {
        $dischargeSummary->delete();

        return response()->json(['message' => __('Discharge summary deleted successfully.')]);
    }
}
