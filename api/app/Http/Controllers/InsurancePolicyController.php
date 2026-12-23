<?php

namespace App\Http\Controllers;

use App\Models\InsurancePolicy;
use App\Models\InsuranceProvider;
use App\Models\Patient;
use Illuminate\Http\Request;

class InsurancePolicyController extends Controller
{
    public function index(Request $request)
    {
        $query = InsurancePolicy::with(['patient', 'insuranceProvider']);

        if ($request->filled('patient_id')) {
            $query->where('patient_id', $request->input('patient_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('policy_number', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($pq) => $pq->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%"))
                    ->orWhereHas('insuranceProvider', fn ($iq) => $iq->where('name', 'like', "%{$search}%"));
            });
        }

        $policies = $query->latest()->paginate($this->perPage(request()));
        $patients = Patient::latest()->get();
        $providers = InsuranceProvider::where('is_active', true)->latest()->get();

        return response()->json(compact('policies', 'patients', 'providers'));
    }

    public function create()
    {
        $patients = Patient::latest()->get();
        $providers = InsuranceProvider::where('is_active', true)->latest()->get();
        $policyNumber = InsurancePolicy::generatePolicyNumber();

        return response()->json(compact('patients', 'providers', 'policyNumber'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'insurance_provider_id' => 'required|exists:insurance_providers,id',
            'policy_number' => 'required|unique:insurance_policies,policy_number',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'coverage_limit' => 'required|numeric|min:0',
            'co_payment_percentage' => 'required|numeric|min:0|max:100',
            'status' => 'required|in:active,cancelled,expired',
        ]);

        InsurancePolicy::create($validated);

        return response()->json(['message' => __('Insurance policy created successfully.')]);
    }

    public function show(InsurancePolicy $insurancePolicy)
    {
        $insurancePolicy->load(['patient', 'insuranceProvider', 'claims.invoice']);

        return response()->json(compact('insurancePolicy'));
    }

    public function edit(InsurancePolicy $insurancePolicy)
    {
        $patients = Patient::latest()->get();
        $providers = InsuranceProvider::where('is_active', true)->latest()->get();

        return response()->json(compact('insurancePolicy', 'patients', 'providers'));
    }

    public function update(Request $request, InsurancePolicy $insurancePolicy)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'insurance_provider_id' => 'required|exists:insurance_providers,id',
            'policy_number' => 'required|unique:insurance_policies,policy_number,'.$insurancePolicy->id,
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'coverage_limit' => 'required|numeric|min:0',
            'co_payment_percentage' => 'required|numeric|min:0|max:100',
            'status' => 'required|in:active,cancelled,expired',
        ]);

        $insurancePolicy->update($validated);

        return response()->json(['message' => __('Insurance policy updated successfully.')]);
    }

    public function destroy(InsurancePolicy $insurancePolicy)
    {
        $insurancePolicy->delete();

        return response()->json(['message' => __('Insurance policy deleted successfully.')]);
    }
}
