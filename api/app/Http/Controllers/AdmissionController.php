<?php

namespace App\Http\Controllers;

use App\Enums\AdmissionStatus;
use App\Enums\BedStatus;
use App\Models\Admission;
use App\Models\Bed;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdmissionController extends Controller
{
    public function index(Request $request)
    {
        $query = Admission::with(['patient', 'doctor.user', 'room', 'bed']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('admission_code', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($pq) => $pq->where('first_name', 'like', "%{$search}%"));
            });
        }

        $admissions = $query->latest()->paginate($this->perPage($request));

        return response()->json(compact('admissions'));
    }

    public function create()
    {
        $patients = Patient::latest()->get();
        $doctors = Doctor::with('user')->where('is_active', true)->get();
        $rooms = Room::where('is_active', true)->get();
        $availableBeds = Bed::where('status', 'available')->with('room')->get();
        $admissionCode = Admission::generateAdmissionCode();

        return response()->json(compact('patients', 'doctors', 'rooms', 'availableBeds', 'admissionCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'room_id' => 'required|exists:rooms,id',
            'bed_id' => 'required|exists:beds,id',
            'admission_code' => 'required|unique:admissions,admission_code',
            'admit_date' => 'required|date',
            'admit_time' => 'nullable',
            'admission_reason' => 'nullable|string|max:1000',
        ]);

        if (Admission::where('patient_id', $validated['patient_id'])->whereIn('status', ['active', 'admitted', 'under_treatment'])->exists()) {
            throw ValidationException::withMessages(['patient_id' => 'The patient already has an active admission.']);
        }
        $bed = Bed::findOrFail($validated['bed_id']);
        if ($bed->room_id != $validated['room_id'] || ! $bed->is_active || $bed->status !== BedStatus::Available->value) {
            throw ValidationException::withMessages(['bed_id' => 'This bed is no longer available.']);
        }

        $bed->update(['status' => 'occupied']);
        Admission::create($validated + ['status' => 'admitted']);
        Patient::whereKey($validated['patient_id'])->update(['status' => 'admitted']);

        return response()->json(['message' => __('Patient admitted successfully.')]);
    }

    public function show(Admission $admission)
    {
        $admission->load(['patient', 'doctor.user', 'room', 'bed']);

        return response()->json(compact('admission'));
    }

    public function discharge(Admission $admission)
    {
        return response()->json(compact('admission'));
    }

    public function processDischarge(Request $request, Admission $admission)
    {
        $validated = $request->validate([
            'discharge_date' => 'required|date|after_or_equal:'.$admission->admit_date->toDateString(),
            'discharge_time' => 'nullable',
            'discharge_notes' => 'nullable|string|max:2000',
        ]);

        abort_if($admission->status === 'discharged', 409, 'Already discharged.');
        $admission->patient->update(['status' => 'discharged']);
        $validated['status'] = 'discharged';
        $admission->update($validated);
        $admission->bed->update(['status' => 'available']);

        return response()->json(['message' => __('Patient discharged successfully.')]);
    }

    public function destroy(Admission $admission)
    {
        if ($admission->status === AdmissionStatus::Admitted->value || $admission->status === AdmissionStatus::UnderTreatment->value) {
            $admission->bed->update(['status' => 'available']);
            $admission->patient->update(['status' => 'active']);
        }
        $admission->delete();

        return response()->json(['message' => __('Admission record deleted.')]);
    }
}
