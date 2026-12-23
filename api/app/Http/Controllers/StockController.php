<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $query = StockMovement::with(['medicine', 'performer']);

        if ($medicineId = $request->input('medicine_id')) {
            $query->where('medicine_id', $medicineId);
        }

        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $movements = $query->latest()->paginate($this->perPage(request()))->appends($request->query());
        $medicines = Medicine::orderBy('medicine_name')->get();

        return response()->json(compact('movements', 'medicines'));
    }

    public function create()
    {
        $medicines = Medicine::orderBy('medicine_name')->get();

        return response()->json(compact('medicines'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'medicine_id' => 'required|exists:medicines,id',
            'type' => 'required|in:in,out,adjustment,return,expired,damaged',
            'quantity' => 'required|integer|min:1',
            'batch_number' => 'nullable|string|max:100',
            'manufacturing_date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'unit_cost' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $medicine = Medicine::findOrFail($validated['medicine_id']);

        switch ($validated['type']) {
            case 'in':
            case 'return':
                $medicine->increment('stock_qty', $validated['quantity']);
                break;

            case 'out':
            case 'expired':
            case 'damaged':
                if ($medicine->stock_qty < $validated['quantity']) {
                    throw ValidationException::withMessages([
                        'quantity' => "Insufficient stock. Available: {$medicine->stock_qty}",
                    ]);
                }
                $medicine->decrement('stock_qty', $validated['quantity']);
                break;

            case 'adjustment':
                $medicine->update(['stock_qty' => $validated['quantity']]);
                break;
        }

        StockMovement::create([
            ...$validated,
            'performed_by' => auth()->id(),
        ]);

        return response()->json(['message' => __('Stock movement recorded successfully.')]);
    }

    public function showStockReport()
    {
        $medicines = Medicine::orderBy('medicine_name')->get();

        $totalMedicines = $medicines->count();
        $lowStockCount = $medicines->where('is_low_stock', true)->count();
        $outOfStockCount = $medicines->where('stock_qty', 0)->count();
        $nearExpiryCount = $medicines->filter(function ($m) {
            if (! $m->expiry_date) {
                return false;
            }

            return $m->expiry_date->betweenIncluded(today(), today()->addDays(30));
        })->count();

        return response()->json(compact(
            'medicines',
            'totalMedicines',
            'lowStockCount',
            'outOfStockCount',
            'nearExpiryCount'
        ));
    }
}
