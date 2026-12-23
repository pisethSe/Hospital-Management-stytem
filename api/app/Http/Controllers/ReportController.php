<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\InsuranceClaim;
use App\Models\LabOrder;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Payment;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index()
    {
        return response()->json((object) []);
    }

    public function patientReport(Request $request)
    {
        $query = Patient::query();

        if ($from = $request->input('from')) {
            $query->where('created_at', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->where('created_at', '<=', $to.' 23:59:59');
        }

        $patients = $query->latest()->get();

        return response()->json(compact('patients'));
    }

    public function appointmentReport(Request $request)
    {
        $query = Appointment::with(['patient', 'doctor.user']);

        if ($from = $request->input('from')) {
            $query->where('appointment_date', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->whereDate('appointment_date', '<=', $to);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $appointments = $query->latest()->get();
        $total = $appointments->count();
        $completed = $appointments->where('status', AppointmentStatus::Completed->value)->count();

        return response()->json(compact('appointments', 'total', 'completed'));
    }

    public function revenueReport(Request $request)
    {
        $query = Payment::with(['invoice.patient']);

        if ($from = $request->input('from')) {
            $query->where('payment_date', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->whereDate('payment_date', '<=', $to);
        }
        if ($method = $request->input('payment_method')) {
            $query->where('payment_method', $method);
        }

        $payments = $query->latest()->get();
        $totalRevenue = $payments->sum('amount');

        return response()->json(compact('payments', 'totalRevenue'));
    }

    public function medicineReport(Request $request)
    {
        $query = Medicine::query();

        if ($request->input('low_stock')) {
            $query->whereColumn('stock_qty', '<=', 'reorder_level');
        }

        if ($search = $request->input('search')) {
            $query->where('medicine_name', 'like', "%{$search}%");
        }

        $medicines = $query->latest()->paginate($this->perPage(request()));

        return response()->json(compact('medicines'));
    }

    public function labReport(Request $request)
    {
        $query = LabOrder::with(['patient', 'doctor.user', 'items.labTest']);

        if ($from = $request->input('from')) {
            $query->where('order_date', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->whereDate('order_date', '<=', $to);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $labOrders = $query->latest()->paginate($this->perPage(request()));

        return response()->json(compact('labOrders'));
    }

    public function insuranceReport(Request $request)
    {
        $query = InsuranceClaim::with(['insurancePolicy.patient', 'insurancePolicy.insuranceProvider', 'invoice.patient']);

        if ($from = $request->input('from')) {
            $query->where('created_at', '>=', $from);
        }
        if ($to = $request->input('to')) {
            $query->where('created_at', '<=', $to.' 23:59:59');
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $claims = $query->latest()->get();
        $totalApproved = $claims->sum('approved_amount');
        $totalClaimed = $claims->sum('claimed_amount');
        $totalCoPay = $claims->sum('co_payment_amount');

        return response()->json(compact('claims', 'totalApproved', 'totalClaimed', 'totalCoPay'));
    }
}
