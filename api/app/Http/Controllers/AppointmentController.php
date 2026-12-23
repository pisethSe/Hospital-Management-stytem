<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Appointment::with(['patient', 'doctor.user', 'doctor.department']);

        if ($date = $request->input('date')) {
            $query->whereDate('appointment_date', $date);
        } else {
            $query->whereDate('appointment_date', Carbon::today());
        }

        if ($doctorId = $request->input('doctor_id')) {
            $query->where('doctor_id', $doctorId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $appointments = $query->orderBy('appointment_time')->orderBy('id')->paginate($this->perPage($request));
        $doctors = Doctor::with('user')->where('is_active', true)->get();

        return response()->json(compact('appointments', 'doctors'));
    }

    public function create()
    {
        $patients = Patient::latest()->get();
        $doctors = Doctor::with('user')->where('is_active', true)->get();

        return response()->json(compact('patients', 'doctors'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time' => 'required|date_format:H:i',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        $this->checkSlot($validated);
        Appointment::create($validated);

        return response()->json(['message' => __('Appointment booked successfully.')]);
    }

    public function show(Appointment $appointment)
    {
        $appointment->load(['patient', 'doctor.user', 'doctor.department', 'visit']);

        return response()->json(compact('appointment'));
    }

    public function edit(Appointment $appointment)
    {
        $patients = Patient::latest()->get();
        $doctors = Doctor::with('user')->where('is_active', true)->get();

        return response()->json(compact('appointment', 'patients', 'doctors'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'appointment_date' => 'required|date',
            'appointment_time' => 'required|date_format:H:i',
            'status' => 'required|in:pending,confirmed,completed,cancelled',
            'reason' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($appointment->visit && ($appointment->patient_id != $validated['patient_id'] || $appointment->doctor_id != $validated['doctor_id'])) {
            return response()->json(['message' => 'Patient and doctor must match the linked visit.'], 422);
        }
        $this->checkSlot($validated, $appointment);
        $appointment->update($validated);

        return response()->json(['message' => __('Appointment updated successfully.')]);
    }

    private function checkSlot(array $data, ?Appointment $except = null): void
    {
        if (($data['status'] ?? 'pending') === 'cancelled') {
            return;
        }
        $taken = Appointment::where('doctor_id', $data['doctor_id'])
            ->whereDate('appointment_date', $data['appointment_date'])
            ->whereRaw('substr(appointment_time, 1, 5) = ?', [$data['appointment_time']])
            ->where('status', '!=', 'cancelled')
            ->when($except, fn ($query) => $query->whereKeyNot($except->id))->exists();
        if ($taken) {
            throw ValidationException::withMessages(['appointment_time' => 'This doctor is already booked at that time.']);
        }
    }

    public function destroy(Appointment $appointment)
    {
        $appointment->delete();

        return response()->json(['message' => __('Appointment deleted successfully.')]);
    }
}
