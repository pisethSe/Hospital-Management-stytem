<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use Illuminate\Http\Request;

class MedicineController extends Controller
{
    public function index(Request $request)
    {
        $query = Medicine::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('medicine_code', 'like', "%{$search}%")
                    ->orWhere('medicine_name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($category = $request->input('category')) {
            $query->where('category', $category);
        }

        if ($request->input('low_stock')) {
            $query->whereColumn('stock_qty', '<=', 'reorder_level');
        }

        $medicines = $query->latest()->paginate($this->perPage(request()));
        $categories = Medicine::distinct()->whereNotNull('category')->pluck('category');

        return response()->json(compact('medicines', 'categories'));
    }

    public function create()
    {
        $medicineCode = Medicine::generateMedicineCode();

        return response()->json(compact('medicineCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'medicine_code' => 'required|unique:medicines,medicine_code',
            'medicine_name' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'manufacturer' => 'nullable|string|max:255',
            'dosage_form' => 'nullable|string|max:100',
            'strength' => 'nullable|string|max:100',
            'unit_price' => 'required|numeric|min:0',
            'stock_qty' => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:0',
            'expiry_date' => 'nullable|date|after:today',
            'description' => 'nullable|string|max:500',
        ]);

        Medicine::create($validated);

        return response()->json(['message' => __('Medicine added successfully.')]);
    }

    public function show(Medicine $medicine)
    {
        return response()->json(compact('medicine'));
    }

    public function edit(Medicine $medicine)
    {
        return response()->json(compact('medicine'));
    }

    public function update(Request $request, Medicine $medicine)
    {
        $validated = $request->validate([
            'medicine_name' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'manufacturer' => 'nullable|string|max:255',
            'dosage_form' => 'nullable|string|max:100',
            'strength' => 'nullable|string|max:100',
            'unit_price' => 'required|numeric|min:0',
            'stock_qty' => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:0',
            'expiry_date' => 'nullable|date',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        $medicine->update($validated);

        return response()->json(['message' => __('Medicine updated successfully.')]);
    }

    public function destroy(Medicine $medicine)
    {
        if ($medicine->prescriptionItems()->exists() || $medicine->stockMovements()->exists()) {
            return response()->json(['message' => 'Deactivate medicines with existing records instead.'], 422);
        }
        $medicine->delete();

        return response()->json(['message' => __('Medicine deleted successfully.')]);
    }
}
