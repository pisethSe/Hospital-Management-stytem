<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PatientChronicDisease;
use Illuminate\Http\Request;

class PatientChronicDiseaseController extends Controller
{
    public function index(Request $request)
    {
        $query = PatientChronicDisease::with('patient');

        if ($patientId = $request->input('patient_id')) {
            $query->where('patient_id', $patientId);
        }

        $diseases = $query->latest()->paginate($this->perPage(request()));
        $patients = Patient::latest()->get();

        return response()->json(compact('diseases', 'patients'));
    }

    public function create()
    {
        $patients = Patient::latest()->get();

        return response()->json(compact('patients'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'disease_name' => 'required|string|max:255',
            'diagnosed_date' => 'nullable|date',
            'current_medications' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        PatientChronicDisease::create($validated);

        return response()->json(['message' => __('Chronic disease recorded successfully.')]);
    }

    public function edit(PatientChronicDisease $patientChronicDisease)
    {
        $patients = Patient::latest()->get();

        return response()->json(compact('patientChronicDisease', 'patients'));
    }

    public function update(Request $request, PatientChronicDisease $patientChronicDisease)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'disease_name' => 'required|string|max:255',
            'diagnosed_date' => 'nullable|date',
            'current_medications' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $patientChronicDisease->update($validated);

        return response()->json(['message' => __('Chronic disease updated successfully.')]);
    }

    public function destroy(PatientChronicDisease $patientChronicDisease)
    {
        $patientChronicDisease->delete();

        return response()->json(['message' => __('Chronic disease removed successfully.')]);
    }
}
