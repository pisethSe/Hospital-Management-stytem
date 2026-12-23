<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PatientAllergy;
use Illuminate\Http\Request;

class PatientAllergyController extends Controller
{
    public function index(Request $request)
    {
        $query = PatientAllergy::with('patient');

        if ($patientId = $request->input('patient_id')) {
            $query->where('patient_id', $patientId);
        }

        if ($severity = $request->input('severity')) {
            $query->where('severity', $severity);
        }

        $allergies = $query->latest()->paginate($this->perPage(request()));
        $patients = Patient::latest()->get();

        return response()->json(compact('allergies', 'patients'));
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
            'allergen' => 'required|string|max:255',
            'reaction' => 'nullable|string|max:255',
            'severity' => 'required|in:mild,moderate,severe',
            'notes' => 'nullable|string',
        ]);

        PatientAllergy::create($validated);

        return response()->json(['message' => __('Patient allergy recorded successfully.')]);
    }

    public function edit(PatientAllergy $patientAllergy)
    {
        $patients = Patient::latest()->get();

        return response()->json(compact('patientAllergy', 'patients'));
    }

    public function update(Request $request, PatientAllergy $patientAllergy)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'allergen' => 'required|string|max:255',
            'reaction' => 'nullable|string|max:255',
            'severity' => 'required|in:mild,moderate,severe',
            'notes' => 'nullable|string',
        ]);

        $patientAllergy->update($validated);

        return response()->json(['message' => __('Patient allergy updated successfully.')]);
    }

    public function destroy(PatientAllergy $patientAllergy)
    {
        $patientAllergy->delete();

        return response()->json(['message' => __('Patient allergy removed successfully.')]);
    }
}
