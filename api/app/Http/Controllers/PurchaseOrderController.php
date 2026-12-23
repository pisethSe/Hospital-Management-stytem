<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = PurchaseOrder::with(['supplier', 'creator']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($supplierId = $request->input('supplier_id')) {
            $query->where('supplier_id', $supplierId);
        }
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('order_date', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('order_date', '<=', $dateTo);
        }

        $orders = $query->latest()->paginate($this->perPage(request()))->appends($request->query());
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return response()->json(compact('orders', 'suppliers'));
    }

    public function create()
    {
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $medicines = Medicine::orderBy('medicine_name')->get();
        $lastOrder = PurchaseOrder::latest()->first();
        $nextCode = 'PO-'.str_pad(($lastOrder ? intval(substr($lastOrder->order_code, 3)) + 1 : 1), 5, '0', STR_PAD_LEFT);

        return response()->json(compact('suppliers', 'medicines', 'nextCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_code' => 'required|string|max:50|unique:purchase_orders',
            'supplier_id' => 'required|exists:suppliers,id',
            'order_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $totalAmount = 0;
        $orderItems = [];

        foreach ($validated['items'] as $item) {
            $total = $item['quantity'] * $item['unit_price'];
            $totalAmount += $total;
            $orderItems[] = [
                'medicine_id' => $item['medicine_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'total' => $total,
            ];
        }

        $order = PurchaseOrder::create([
            'order_code' => $validated['order_code'],
            'supplier_id' => $validated['supplier_id'],
            'order_date' => $validated['order_date'],
            'status' => 'ordered',
            'total_amount' => $totalAmount,
            'net_amount' => $totalAmount,
            'notes' => $validated['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        foreach ($orderItems as $item) {
            $order->items()->create($item);
        }

        return response()->json(['message' => __('Purchase order created successfully.')]);
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['supplier', 'creator', 'items.medicine']);

        return response()->json(compact('purchaseOrder'));
    }

    public function edit(PurchaseOrder $purchaseOrder)
    {
        if (! in_array($purchaseOrder->status, ['ordered'])) {
            return response()->json(['message' => __('Only pending or partial orders can be edited.')], 422);
        }

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $medicines = Medicine::orderBy('medicine_name')->get();
        $purchaseOrder->load('items');

        return response()->json(compact('purchaseOrder', 'suppliers', 'medicines'));
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder)
    {
        if (! in_array($purchaseOrder->status, ['ordered'])) {
            return response()->json(['message' => __('Cannot edit this order.')], 422);
        }

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'order_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.medicine_id' => 'required|exists:medicines,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $totalAmount = 0;
        $orderItems = [];

        foreach ($validated['items'] as $item) {
            $total = $item['quantity'] * $item['unit_price'];
            $totalAmount += $total;
            $orderItems[] = [
                'medicine_id' => $item['medicine_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'total' => $total,
            ];
        }

        $purchaseOrder->update([
            'supplier_id' => $validated['supplier_id'],
            'order_date' => $validated['order_date'],
            'total_amount' => $totalAmount,
            'net_amount' => $totalAmount,
            'notes' => $validated['notes'] ?? null,
        ]);

        $purchaseOrder->items()->delete();
        foreach ($orderItems as $item) {
            $purchaseOrder->items()->create($item);
        }

        return response()->json(['message' => __('Purchase order updated successfully.')]);
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder)
    {
        if (! in_array($purchaseOrder->status, ['ordered', 'partial'])) {
            return response()->json(['message' => __('Order cannot be received.')], 422);
        }

        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.received_qty' => 'required|integer|min:0',
        ]);

        $anyReceived = false;

        foreach ($validated['items'] as $itemId => $data) {
            $orderItem = $purchaseOrder->items()->findOrFail($itemId);
            $receivedQty = (int) $data['received_qty'];

            if ($receivedQty + $orderItem->received_qty > $orderItem->quantity) {
                throw ValidationException::withMessages(['items' => 'Quantity exceeds the remaining order.']);
            }
            if ($receivedQty > 0) {
                $orderItem->update(['received_qty' => $orderItem->received_qty + $receivedQty]);

                StockMovement::create([
                    'medicine_id' => $orderItem->medicine_id,
                    'type' => 'in',
                    'quantity' => $receivedQty,
                    'batch_number' => $request->input('batch_number'),
                    'unit_cost' => $orderItem->unit_price,
                    'reference_type' => 'purchase_order',
                    'reference_id' => $purchaseOrder->id,
                    'performed_by' => auth()->id(),
                    'notes' => "Received from PO: {$purchaseOrder->order_code}",
                ]);

                $medicine = Medicine::find($orderItem->medicine_id);
                if ($medicine) {
                    $medicine->increment('stock_qty', $receivedQty);
                }

                $anyReceived = true;
            }
        }

        $allReceived = ! $purchaseOrder->items()->whereColumn('received_qty', '<', 'quantity')->exists();
        if (! $anyReceived) {
            return response()->json(['message' => __('Receive at least one item.')], 422);
        }

        $purchaseOrder->update([
            'received_date' => Carbon::today(),
            'status' => $allReceived ? 'received' : 'partial',
        ]);

        return response()->json(['message' => __('Stock received successfully.')]);
    }

    public function cancel(PurchaseOrder $purchaseOrder)
    {
        if (! in_array($purchaseOrder->status, ['ordered'])) {
            return response()->json(['message' => __('Order cannot be cancelled.')], 422);
        }

        $purchaseOrder->update(['status' => 'cancelled']);

        return response()->json(['message' => __('Purchase order cancelled.')]);
    }

    public function destroy(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== 'cancelled') {
            return response()->json(['message' => __('Only cancelled orders can be deleted.')], 422);
        }

        $purchaseOrder->items()->delete();
        $purchaseOrder->delete();

        return response()->json(['message' => __('Purchase order deleted.')]);
    }
}
