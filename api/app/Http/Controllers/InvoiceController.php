<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\InsuranceClaim;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Invoice::with(['patient', 'visit', 'admission']);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_code', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($pq) => $pq->where('first_name', 'like', "%{$search}%"));
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $invoices = $query->latest()->paginate($this->perPage($request));

        return response()->json(compact('invoices'));
    }

    public function create()
    {
        $patients = Patient::latest()->get();
        $visits = Visit::with(['patient', 'doctor.user'])->latest()->get();
        $admissions = Admission::whereIn('status', ['admitted', 'active', 'under_treatment'])->with(['patient', 'doctor.user'])->get();
        $invoiceCode = Invoice::generateInvoiceCode();

        return response()->json(compact('patients', 'visits', 'admissions', 'invoiceCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'visit_id' => 'nullable|exists:visits,id',
            'admission_id' => 'nullable|exists:admissions,id',
            'invoice_code' => 'required|unique:invoices,invoice_code',
            'invoice_date' => 'required|date',
            'discount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.item_type' => 'required|string|max:50',
            'items.*.description' => 'required|string|max:255',
            'items.*.amount' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        foreach (['visit_id' => Visit::class, 'admission_id' => Admission::class] as $key => $model) {
            if (! empty($validated[$key]) && ! $model::whereKey($validated[$key])->where('patient_id', $validated['patient_id'])->exists()) {
                throw ValidationException::withMessages([$key => 'Select a record belonging to this patient.']);
            }
        }
        DB::beginTransaction();

        try {
            $totalAmount = 0;
            foreach ($validated['items'] as $item) {
                $totalAmount += $item['amount'] * $item['quantity'];
            }

            $discount = $validated['discount'] ?? 0;
            $netAmount = round($totalAmount - $discount, 2);
            if ($netAmount < 0) {
                DB::rollBack();

                return response()->json(['message' => 'Discount exceeds the invoice total.'], 422);
            }

            $invoice = Invoice::create([
                'patient_id' => $validated['patient_id'],
                'visit_id' => $validated['visit_id'] ?? null,
                'admission_id' => $validated['admission_id'] ?? null,
                'invoice_code' => $validated['invoice_code'],
                'invoice_date' => $validated['invoice_date'],
                'total_amount' => $totalAmount,
                'discount' => $discount,
                'net_amount' => $netAmount,
                'paid_amount' => 0,
                'due_amount' => $netAmount,
                'status' => $netAmount == 0 ? 'paid' : 'unpaid',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $invoice->items()->create([
                    'item_type' => $item['item_type'],
                    'description' => $item['description'],
                    'amount' => $item['amount'],
                    'quantity' => $item['quantity'],
                    'total' => $item['amount'] * $item['quantity'],
                ]);
            }

            DB::commit();

            return response()->json(['message' => __('Invoice created successfully.')]);
        } catch (\Exception $e) {
            DB::rollBack();

            throw ValidationException::withMessages(['error' => 'Failed to create invoice.']);
        }
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['patient', 'visit', 'admission', 'items', 'payments']);

        return response()->json(compact('invoice'));
    }

    public function print(Invoice $invoice)
    {
        $invoice->load(['patient', 'visit', 'admission', 'items', 'payments']);

        return response()->json(compact('invoice'));
    }

    public function destroy(Invoice $invoice)
    {
        if ($invoice->payments()->exists() || InsuranceClaim::where('invoice_id', $invoice->id)->exists()) {
            return response()->json(['message' => 'This invoice has payments or claims.'], 422);
        }
        $invoice->delete();

        return response()->json(['message' => __('Invoice deleted successfully.')]);
    }
}
