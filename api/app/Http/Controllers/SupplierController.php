<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::latest()->paginate($this->perPage(request()));

        return response()->json(compact('suppliers'));
    }

    public function create()
    {
        return response()->json((object) []);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_code' => 'required|string|max:50|unique:suppliers',
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        Supplier::create($validated);

        return response()->json(['message' => __('Supplier created successfully.')]);
    }

    public function show(Supplier $supplier)
    {
        $supplier->load('purchaseOrders');

        return response()->json(compact('supplier'));
    }

    public function edit(Supplier $supplier)
    {
        return response()->json(compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'supplier_code' => 'required|string|max:50|unique:suppliers,supplier_code,'.$supplier->id,
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        $supplier->update($validated);

        return response()->json(['message' => __('Supplier updated successfully.')]);
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->purchaseOrders()->exists()) {
            return response()->json(['message' => __('Cannot delete supplier with purchase orders.')], 422);
        }
        $supplier->delete();

        return response()->json(['message' => __('Supplier deleted successfully.')]);
    }
}
