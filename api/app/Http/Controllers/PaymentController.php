<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['invoice.patient', 'invoice']);

        if ($search = $request->input('search')) {
            $query->whereHas('invoice', function ($q) use ($search) {
                $q->where('invoice_code', 'like', "%{$search}%");
            })->orWhere('reference_no', 'like', "%{$search}%");
        }

        if ($method = $request->input('payment_method')) {
            $query->where('payment_method', $method);
        }

        $payments = $query->latest()->paginate($this->perPage($request));

        return response()->json(compact('payments'));
    }

    public function create()
    {
        $invoices = Invoice::whereIn('status', ['unpaid', 'partial'])->with('patient')->get();

        return response()->json(compact('invoices'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,id',
            'amount' => 'required|numeric|decimal:0,2|min:0.01',
            'payment_method' => 'required|in:'.implode(',', array_map(fn ($m) => $m->value, PaymentMethod::cases())),
            'payment_date' => 'required|date',
            'reference_no' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $invoice = Invoice::find($validated['invoice_id']);

        if ($invoice->status === InvoiceStatus::Paid->value) {
            throw ValidationException::withMessages(['invoice_id' => 'This invoice is already paid.']);
        }

        if ($validated['amount'] > $invoice->due_amount) {
            throw ValidationException::withMessages(['amount' => 'Payment amount exceeds due amount of $'.number_format($invoice->due_amount, 2)]);
        }

        Payment::create($validated);
        $invoice->recalculate();

        return response()->json(['message' => __('Payment recorded successfully.')]);
    }

    public function show(Payment $payment)
    {
        $payment->load(['invoice.patient', 'invoice']);

        return response()->json(compact('payment'));
    }

    public function destroy(Payment $payment)
    {
        $invoice = $payment->invoice;
        $payment->delete();
        $invoice->recalculate();

        return response()->json(['message' => __('Payment deleted successfully.')]);
    }
}
