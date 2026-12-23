<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\ProgressNote;
use App\Models\Visit;
use Illuminate\Http\Request;

class ProgressNoteController extends Controller
{
    public function index(Request $request)
    {
        $query = ProgressNote::with(['patient', 'doctor.user', 'visit']);

        if ($patientId = $request->input('patient_id')) {
            $query->where('patient_id', $patientId);
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        $notes = $query->latest()->paginate($this->perPage(request()));
        $patients = Patient::latest()->get();

        return response()->json(compact('notes', 'patients'));
    }

    public function create()
    {
        $patients = Patient::latest()->get();
        $doctors = Doctor::with('user')->where('is_active', true)->get();
        $visits = Visit::with('patient')->latest()->get();

        return response()->json(compact('patients', 'doctors', 'visits'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'visit_id' => 'required|exists:visits,id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'note' => 'required|string',
            'type' => 'required|in:progress,nursing,discharge,consultation',
        ]);
        $this->checkEncounter($validated);

        ProgressNote::create($validated);

        return response()->json(['message' => __('Progress note created successfully.')]);
    }

    public function show(ProgressNote $progressNote)
    {
        $progressNote->load(['patient', 'doctor.user', 'visit']);

        return response()->json(compact('progressNote'));
    }

    public function edit(ProgressNote $progressNote)
    {
        $patients = Patient::latest()->get();
        $doctors = Doctor::with('user')->where('is_active', true)->get();
        $visits = Visit::with('patient')->latest()->get();

        return response()->json(compact('progressNote', 'patients', 'doctors', 'visits'));
    }

    public function update(Request $request, ProgressNote $progressNote)
    {
        $validated = $request->validate([
            'visit_id' => 'required|exists:visits,id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'note' => 'required|string',
            'type' => 'required|in:progress,nursing,discharge,consultation',
        ]);
        $this->checkEncounter($validated);

        $progressNote->update($validated);

        return response()->json(['message' => __('Progress note updated successfully.')]);
    }

    public function destroy(ProgressNote $progressNote)
    {
        $progressNote->delete();

        return response()->json(['message' => __('Progress note deleted successfully.')]);
    }
}
