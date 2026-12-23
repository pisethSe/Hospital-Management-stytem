<?php

namespace App\Http\Controllers;

use App\Enums\InsuranceStatus;
use App\Models\InsuranceClaim;
use App\Models\InsurancePolicy;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InsuranceClaimController extends Controller
{
    public function index(Request $request)
    {
        $query = InsuranceClaim::with(['invoice.patient', 'insurancePolicy.insuranceProvider']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('claim_code', 'like', "%{$search}%")
                    ->orWhereHas('invoice', fn ($iq) => $iq->where('invoice_code', 'like', "%{$search}%"))
                    ->orWhereHas('invoice.patient', fn ($pq) => $pq->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%"));
            });
        }

        $claims = $query->latest()->paginate($this->perPage(request()));

        return response()->json(compact('claims'));
    }

    public function create()
    {
        $invoices = Invoice::where('due_amount', '>', 0)->with('patient')->latest()->get();
        $policies = InsurancePolicy::where('status', 'active')->with(['patient', 'insuranceProvider'])->latest()->get();
        $claimCode = InsuranceClaim::generateClaimCode();

        return response()->json(compact('invoices', 'policies', 'claimCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'insurance_policy_id' => 'required|exists:insurance_policies,id',
            'claim_code' => 'required|unique:insurance_claims,claim_code',
            'claim_date' => 'required|date',
            'claimed_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        $invoice = Invoice::findOrFail($validated['invoice_id']);
        $policy = InsurancePolicy::findOrFail($validated['insurance_policy_id']);
        if ($invoice->patient_id !== $policy->patient_id || $policy->status !== 'active') {
            throw ValidationException::withMessages(['insurance_policy_id' => 'Choose an active policy belonging to the invoice patient.']);
        }
        $validated['status'] = InsuranceStatus::PendingClaim->value;
        $validated['approved_amount'] = 0;
        $validated['co_payment_amount'] = 0;

        InsuranceClaim::create($validated);

        return response()->json(['message' => __('Insurance claim submitted successfully.')]);
    }

    public function show(InsuranceClaim $insuranceClaim)
    {
        $insuranceClaim->load(['invoice.items', 'invoice.patient', 'insurancePolicy.insuranceProvider']);

        return response()->json(compact('insuranceClaim'));
    }

    public function approve(Request $request, InsuranceClaim $insuranceClaim)
    {
        if ($insuranceClaim->status !== InsuranceStatus::PendingClaim->value) {
            return response()->json(['message' => 'This claim has already been reviewed.'], 422);
        }
        $validated = $request->validate([
            'approved_amount' => 'required|numeric|min:0|max:'.$insuranceClaim->claimed_amount,
            'co_payment_amount' => 'required|numeric|min:0',
        ]);

        $insuranceClaim->update([
            'status' => InsuranceStatus::Approved->value,
            'approved_amount' => $validated['approved_amount'],
            'co_payment_amount' => $validated['co_payment_amount'],
        ]);

        return response()->json(['message' => __('Claim approved successfully.')]);
    }

    public function reject(Request $request, InsuranceClaim $insuranceClaim)
    {
        if ($insuranceClaim->status !== InsuranceStatus::PendingClaim->value) {
            return response()->json(['message' => 'This claim has already been reviewed.'], 422);
        }
        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        $insuranceClaim->update([
            'status' => InsuranceStatus::Rejected->value,
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return response()->json(['message' => __('Claim rejected.')]);
    }

    public function destroy(InsuranceClaim $insuranceClaim)
    {
        $insuranceClaim->delete();

        return response()->json(['message' => __('Insurance claim deleted successfully.')]);
    }
}
