<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\ProgressNote;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VisitController extends Controller
{
    public function index(Request $request)
    {
        $query = Visit::with(['patient', 'doctor.user', 'appointment']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('visit_code', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($pq) => $pq->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"));
            });
        }

        if ($date = $request->input('date')) {
            $query->whereDate('visit_date', $date);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $visits = $query->latest()->paginate($this->perPage($request));

        return response()->json(compact('visits'));
    }

    public function create()
    {
        $patients = Patient::latest()->get();
        $doctors = Doctor::with('user')->where('is_active', true)->get();
        $visitCode = Visit::generateVisitCode();

        $appointments = Appointment::with('patient')->whereDoesntHave('visit')
            ->whereIn('status', ['pending', 'confirmed'])->orderBy('appointment_date')->get();

        return response()->json(compact('patients', 'doctors', 'visitCode', 'appointments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'appointment_id' => 'nullable|exists:appointments,id',
            'visit_code' => 'required|unique:visits,visit_code',
            'visit_date' => 'required|date',
            'symptoms' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:2000',
        ]);

        if (! empty($validated['appointment_id'])) {
            $match = Appointment::whereKey($validated['appointment_id'])->where('patient_id', $validated['patient_id'])
                ->where('doctor_id', $validated['doctor_id'])->whereDoesntHave('visit')->whereIn('status', ['pending', 'confirmed'])->exists();
            if (! $match) {
                throw ValidationException::withMessages(['appointment_id' => 'Choose an open appointment for this patient and doctor.']);
            }
        }
        Visit::create($validated);

        return response()->json(['message' => __('Visit created successfully.')]);
    }

    public function show(Visit $visit)
    {
        $visit->load(['patient', 'doctor.user', 'appointment', 'medicalRecord', 'prescriptions.items.medicine', 'labOrders.items.labTest']);

        return response()->json(compact('visit'));
    }

    public function edit(Visit $visit)
    {
        $patients = Patient::latest()->get();
        $doctors = Doctor::with('user')->where('is_active', true)->get();

        return response()->json(compact('visit', 'patients', 'doctors'));
    }

    public function update(Request $request, Visit $visit)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'visit_date' => 'required|date',
            'status' => 'required|in:in_progress,completed,cancelled',
            'symptoms' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:2000',
        ]);

        if ($visit->appointment && ($visit->appointment->patient_id != $validated['patient_id'] || $visit->appointment->doctor_id != $validated['doctor_id'])) {
            throw ValidationException::withMessages(['patient_id' => 'Patient and doctor must match the booked appointment.']);
        }
        $visit->update($validated);
        if ($visit->appointment && $validated['status'] === 'completed') {
            $visit->appointment->update(['status' => 'completed']);
        }

        return response()->json(['message' => __('Visit updated successfully.')]);
    }

    public function destroy(Visit $visit)
    {
        if ($visit->medicalRecord()->exists() || $visit->prescriptions()->exists() || $visit->labOrders()->exists() || ProgressNote::where('visit_id', $visit->id)->exists()) {
            return response()->json(['message' => 'This visit has linked clinical records.'], 422);
        }
        $visit->delete();

        return response()->json(['message' => __('Visit deleted successfully.')]);
    }
}
