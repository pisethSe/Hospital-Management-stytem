<?php

namespace App\Http\Controllers;

use App\Models\InsuranceProvider;
use Illuminate\Http\Request;

class InsuranceProviderController extends Controller
{
    public function index(Request $request)
    {
        $query = InsuranceProvider::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $providers = $query->latest()->paginate($this->perPage(request()));

        return response()->json(compact('providers'));
    }

    public function create()
    {
        $code = InsuranceProvider::generateProviderCode();

        return response()->json(compact('code'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:insurance_providers,name',
            'code' => 'required|unique:insurance_providers,code',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'coverage_percentage' => 'required|numeric|min:0|max:100',
            'terms' => 'nullable|string|max:2000',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        InsuranceProvider::create($validated);

        return response()->json(['message' => __('Insurance provider created successfully.')]);
    }

    public function show(InsuranceProvider $insuranceProvider)
    {
        $insuranceProvider->load('policies.patient');

        return response()->json(compact('insuranceProvider'));
    }

    public function edit(InsuranceProvider $insuranceProvider)
    {
        return response()->json(compact('insuranceProvider'));
    }

    public function update(Request $request, InsuranceProvider $insuranceProvider)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:insurance_providers,name,'.$insuranceProvider->id,
            'code' => 'required|unique:insurance_providers,code,'.$insuranceProvider->id,
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'coverage_percentage' => 'required|numeric|min:0|max:100',
            'terms' => 'nullable|string|max:2000',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $insuranceProvider->update($validated);

        return response()->json(['message' => __('Insurance provider updated successfully.')]);
    }

    public function destroy(InsuranceProvider $insuranceProvider)
    {
        $insuranceProvider->delete();

        return response()->json(['message' => __('Insurance provider deleted successfully.')]);
    }
}
