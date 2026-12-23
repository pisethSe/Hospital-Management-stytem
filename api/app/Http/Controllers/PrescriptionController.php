<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\Prescription;
use App\Models\StockMovement;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrescriptionController extends Controller
{
    public function index(Request $request)
    {
        $query = Prescription::with(['patient', 'doctor.user', 'items.medicine']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('prescription_code', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($pq) => $pq->where('first_name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $prescriptions = $query->latest()->paginate($this->perPage(request()));

        return response()->json(compact('prescriptions'));
    }

    public function create()
    {
        $visits = Visit::with(['patient', 'doctor.user'])->latest()->get();
        $medicines = Medicine::where('is_active', true)->where('stock_qty', '>', 0)->get();
        $prescriptionCode = Prescription::generatePrescriptionCode();

        return response()->json(compact('visits', 'medicines', 'prescriptionCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'visit_id' => 'required|exists:visits,id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'prescription_code' => 'required|unique:prescriptions,prescription_code',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.dosage' => 'required|string|max:100',
            'items.*.frequency' => 'required|string|max:100',
            'items.*.duration' => 'required|string|max:100',
            'items.*.quantity' => 'required|integer|min:1',
        ]);
        $this->checkEncounter($validated);

        DB::beginTransaction();

        try {
            $prescription = Prescription::create([
                'visit_id' => $validated['visit_id'],
                'patient_id' => $validated['patient_id'],
                'doctor_id' => $validated['doctor_id'],
                'prescription_code' => $validated['prescription_code'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $medicine = Medicine::find($item['medicine_id']);
                $prescription->items()->create([
                    'medicine_id' => $item['medicine_id'],
                    'dosage' => $item['dosage'],
                    'frequency' => $item['frequency'],
                    'duration' => $item['duration'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $medicine->unit_price,
                    'instructions' => $item['instructions'] ?? null,
                ]);
            }

            DB::commit();

            return response()->json(['message' => __('Prescription created successfully.')]);
        } catch (\Exception $e) {
            DB::rollBack();
            throw ValidationException::withMessages(['error' => 'Failed to create prescription.']);
        }
    }

    public function show(Prescription $prescription)
    {
        $prescription->load(['patient', 'doctor.user', 'items.medicine', 'visit']);

        return response()->json(compact('prescription'));
    }

    public function dispense(Prescription $prescription)
    {
        DB::beginTransaction();

        try {
            foreach ($prescription->items as $item) {
                if (! $item->is_dispensed) {
                    $medicine = Medicine::find($item->medicine_id);

                    if ($medicine->stock_qty < $item->quantity) {
                        DB::rollBack();

                        return response()->json(['message' => "Insufficient stock for {$medicine->medicine_name}. Available: {$medicine->stock_qty}"], 422);
                    }

                    $medicine->decrement('stock_qty', $item->quantity);
                    StockMovement::create([
                        'medicine_id' => $medicine->id, 'type' => 'out', 'quantity' => $item->quantity,
                        'reference_type' => 'prescription', 'reference_id' => $prescription->id,
                        'performed_by' => auth()->id(), 'notes' => $prescription->prescription_code,
                    ]);
                    $item->update(['is_dispensed' => true]);
                }
            }

            $allDispensed = $prescription->items()->where('is_dispensed', false)->count() === 0;
            $someDispensed = $prescription->items()->where('is_dispensed', true)->count() > 0;

            if ($allDispensed) {
                $prescription->update(['status' => 'dispensed']);
            } elseif ($someDispensed) {
                $prescription->update(['status' => 'partial']);
            }

            DB::commit();

            return response()->json(['message' => __('Prescription dispensed successfully.')]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['message' => __('Failed to dispense prescription.')], 422);
        }
    }

    public function destroy(Prescription $prescription)
    {
        $prescription->delete();

        return response()->json(['message' => __('Prescription deleted successfully.')]);
    }
}
