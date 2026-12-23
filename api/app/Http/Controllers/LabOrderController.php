<?php

namespace App\Http\Controllers;

use App\Models\LabOrder;
use App\Models\LabTest;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LabOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = LabOrder::with(['patient', 'doctor.user', 'items.labTest']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('order_code', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($pq) => $pq->where('first_name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $labOrders = $query->latest()->paginate($this->perPage(request()));

        return response()->json(compact('labOrders'));
    }

    public function create()
    {
        $visits = Visit::with(['patient', 'doctor.user'])->latest()->get();
        $labTests = LabTest::where('is_active', true)->get();
        $orderCode = LabOrder::generateOrderCode();

        return response()->json(compact('visits', 'labTests', 'orderCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'visit_id' => 'required|exists:visits,id',
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'order_code' => 'required|unique:lab_orders,order_code',
            'order_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'tests' => 'required|array|min:1',
            'tests.*' => 'exists:lab_tests,id',
        ]);
        $this->checkEncounter($validated);

        DB::beginTransaction();

        try {
            $labOrder = LabOrder::create([
                'visit_id' => $validated['visit_id'],
                'patient_id' => $validated['patient_id'],
                'doctor_id' => $validated['doctor_id'],
                'order_code' => $validated['order_code'],
                'order_date' => $validated['order_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['tests'] as $testId) {
                $labTest = LabTest::find($testId);
                $labOrder->items()->create([
                    'lab_test_id' => $testId,
                    'price' => $labTest->price,
                ]);
            }

            DB::commit();

            return response()->json(['message' => __('Lab order created successfully.')]);
        } catch (\Exception $e) {
            DB::rollBack();
            throw ValidationException::withMessages(['error' => 'Failed to create lab order.']);
        }
    }

    public function show(LabOrder $labOrder)
    {
        $labOrder->load(['patient', 'doctor.user', 'items.labTest', 'visit']);

        return response()->json(compact('labOrder'));
    }

    public function result(LabOrder $labOrder)
    {
        $labOrder->load(['items.labTest', 'patient', 'doctor.user']);

        return response()->json(compact('labOrder'));
    }

    public function storeResult(Request $request, LabOrder $labOrder)
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => ['required', 'distinct', Rule::exists('lab_order_items', 'id')->where('lab_order_id', $labOrder->id)],
            'items.*.result_value' => 'required|string|max:1000',
            'items.*.result_note' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();

        try {
            foreach ($validated['items'] as $itemData) {
                $labOrder->items()->findOrFail($itemData['id'])->update([
                    'result_value' => $itemData['result_value'] ?? null,
                    'result_note' => $itemData['result_note'] ?? null,
                    'status' => 'completed',
                ]);
            }

            $allCompleted = $labOrder->items()->where('status', 'pending')->count() === 0;
            if ($allCompleted) {
                $labOrder->update([
                    'status' => 'completed',
                    'result_date' => now()->toDateString(),
                ]);
            } else {
                $labOrder->update(['status' => 'in_progress']);
            }

            DB::commit();

            return response()->json(['message' => __('Lab results saved successfully.')]);
        } catch (\Exception $e) {
            DB::rollBack();
            throw ValidationException::withMessages(['error' => 'Failed to save results.']);
        }
    }

    public function printResult(LabOrder $labOrder)
    {
        $labOrder->load(['items.labTest', 'patient', 'doctor.user', 'visit']);

        return response()->json(compact('labOrder'));
    }

    public function destroy(LabOrder $labOrder)
    {
        $labOrder->delete();

        return response()->json(['message' => __('Lab order deleted successfully.')]);
    }
}
