<?php

namespace App\Http\Controllers;

use App\Models\LabTest;
use Illuminate\Http\Request;

class LabTestController extends Controller
{
    public function index(Request $request)
    {
        $query = LabTest::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('test_code', 'like', "%{$search}%")
                    ->orWhere('test_name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $labTests = $query->latest()->paginate($this->perPage(request()));

        return response()->json(compact('labTests'));
    }

    public function create()
    {
        $testCode = LabTest::generateTestCode();

        return response()->json(compact('testCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'test_code' => 'required|unique:lab_tests,test_code',
            'test_name' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'price' => 'required|numeric|min:0',
            'normal_range' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:500',
        ]);

        LabTest::create($validated);

        return response()->json(['message' => __('Lab test created successfully.')]);
    }

    public function show(LabTest $labTest)
    {
        return response()->json(compact('labTest'));
    }

    public function edit(LabTest $labTest)
    {
        return response()->json(compact('labTest'));
    }

    public function update(Request $request, LabTest $labTest)
    {
        $validated = $request->validate([
            'test_name' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'price' => 'required|numeric|min:0',
            'normal_range' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:50',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        $labTest->update($validated);

        return response()->json(['message' => __('Lab test updated successfully.')]);
    }

    public function destroy(LabTest $labTest)
    {
        $labTest->delete();

        return response()->json(['message' => __('Lab test deleted successfully.')]);
    }
}
