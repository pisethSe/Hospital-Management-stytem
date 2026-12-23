<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Appointment;
use App\Models\Bed;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\QueueTicket;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $today = today();
        $days = $request->integer('days') === 14 ? 14 : 7;
        $start = $today->copy()->subDays($days - 1);
        $daily = Appointment::whereDate('appointment_date', '>=', $start)
            ->whereDate('appointment_date', '<=', $today)->where('status', '!=', 'cancelled')
            ->selectRaw('date(appointment_date) as day, count(*) as total')
            ->groupBy('day')->pluck('total', 'day');
        $series = collect(range(0, $days - 1))->map(function ($offset) use ($start, $daily) {
            $date = $start->copy()->addDays($offset)->toDateString();

            return ['date' => $date, 'total' => $daily[$date] ?? 0];
        });

        $appointments = Appointment::whereDate('appointment_date', $today);
        $queue = QueueTicket::whereDate('queue_date', $today);
        $staff = $request->user();
        $desk = $staff->hasRole('admin', 'receptionist', 'doctor');
        $billing = $staff->hasRole('admin', 'cashier', 'receptionist');

        return response()->json([
            'series' => $series,
            'totalPatients' => Patient::count(),
            'totalDoctors' => Doctor::where('is_active', true)->count(),
            'appointmentsToday' => (clone $appointments)->where('status', '!=', 'cancelled')->count(),
            'confirmed' => (clone $appointments)->where('status', 'confirmed')->count(),
            'admittedPatients' => Admission::whereIn('status', ['admitted', 'active', 'under_treatment'])->count(),
            'availableBeds' => Bed::where('is_active', true)->where('status', 'available')->count(),
            'waiting' => (clone $queue)->where('status', 'waiting')->count(),
            'inService' => (clone $queue)->whereIn('status', ['called', 'in_service'])->count(),
            'queue' => $staff->hasRole('admin', 'receptionist', 'doctor', 'nurse') ? $queue->with(['patient:id,patient_code,first_name,last_name', 'doctor.user:id,name'])
                ->whereIn('status', ['waiting', 'called', 'in_service'])->orderByDesc('priority')->orderBy('queue_number')->take(5)->get() : [],
            'unpaidInvoices' => $billing ? Invoice::whereIn('status', ['unpaid', 'partial'])->count() : null,
            'totalRevenueToday' => $billing ? Payment::whereDate('payment_date', $today)->sum('amount') : null,
            'monthlyRevenue' => $billing ? Payment::whereBetween('payment_date', [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()])->sum('amount') : null,
            'lowStockMedicines' => Medicine::whereColumn('stock_qty', '<=', 'reorder_level')->count(),
            'recentAppointments' => $desk ? $appointments->with(['patient:id,patient_code,first_name,last_name', 'doctor.user:id,name', 'doctor.department'])
                ->orderBy('appointment_time')->get() : [],
            'recentPatients' => $desk ? Patient::latest('id')->take(5)->get(['id', 'first_name', 'last_name', 'patient_code', 'phone']) : [],
        ]);
    }
}
