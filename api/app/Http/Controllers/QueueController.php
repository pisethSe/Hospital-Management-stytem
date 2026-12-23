<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\QueueTicket;
use Carbon\Carbon;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    public function index(Request $request)
    {
        $query = QueueTicket::with(['patient', 'doctor.user'])
            ->whereDate('queue_date', Carbon::today());

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($doctorId = $request->input('doctor_id')) {
            $query->where('doctor_id', $doctorId);
        }

        $tickets = $query->orderBy('priority', 'desc')
            ->orderBy('queue_number', 'asc')
            ->get();

        $waiting = $tickets->where('status', 'waiting');
        $called = $tickets->where('status', 'called');
        $inConsultation = $tickets->where('status', 'in_service');
        $done = $tickets->where('status', 'done');
        $skipped = $tickets->where('status', 'skipped');

        $doctors = Doctor::with('user')->where('is_active', true)->get();

        return response()->json(compact(
            'tickets', 'waiting', 'called', 'inConsultation', 'done', 'skipped', 'doctors'
        ));
    }

    public function create()
    {
        $patients = Patient::latest()->get();
        $doctors = Doctor::with('user')->where('is_active', true)->get();

        return response()->json(compact('patients', 'doctors'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'category' => 'required|in:general,follow_up,emergency,vip',
            'priority' => 'required|integer|min:1|max:5',
        ]);

        $validated['queue_number'] = QueueTicket::generateQueueNumber();
        $validated['queue_date'] = Carbon::today();
        $validated['status'] = 'waiting';

        QueueTicket::create($validated);

        return response()->json(['message' => __('Queue ticket created successfully.')]);
    }

    public function callNext(Request $request)
    {
        $request->validate(['doctor_id' => 'nullable|exists:doctors,id', 'counter_no' => 'sometimes|integer|min:1']);
        $doctorId = $request->input('doctor_id');
        $counterNo = $request->input('counter_no', 1);

        $query = QueueTicket::whereDate('queue_date', Carbon::today())
            ->where('status', 'waiting');

        if ($doctorId) {
            $query->where('doctor_id', $doctorId);
        }

        $next = $query->orderBy('priority', 'desc')
            ->orderBy('queue_number', 'asc')
            ->first();

        if (! $next) {
            return response()->json(['message' => __('No patients waiting in queue.')], 422);
        }

        $next->update([
            'status' => 'called',
            'called_at' => now(),
            'counter_no' => $counterNo,
        ]);

        return response()->json(['message' => __('Patient').' '.$next->queue_number.' '.__('has been called to counter').' '.$counterNo.'.']);
    }

    public function startConsultation(QueueTicket $ticket)
    {
        if ($ticket->status !== 'called') {
            return response()->json(['message' => __('Only called tickets can start consultation.')], 422);
        }

        $ticket->update([
            'status' => 'in_service',
            'started_at' => now(),
        ]);

        return response()->json(['message' => __('Consultation started for patient').' '.$ticket->queue_number.'.']);
    }

    public function complete(QueueTicket $ticket)
    {
        if (! in_array($ticket->status, ['called', 'in_service'])) {
            return response()->json(['message' => __('Only called or in-consultation tickets can be completed.')], 422);
        }

        $ticket->update([
            'status' => 'done',
            'completed_at' => now(),
        ]);

        return response()->json(['message' => __('Patient').' '.$ticket->queue_number.' '.__('consultation completed.')]);
    }

    public function skip(QueueTicket $ticket)
    {
        if ($ticket->status !== 'waiting' && $ticket->status !== 'called') {
            return response()->json(['message' => __('Only waiting or called tickets can be skipped.')], 422);
        }

        $ticket->update(['status' => 'skipped']);

        return response()->json(['message' => __('Patient').' '.$ticket->queue_number.' '.__('has been skipped.')]);
    }

    public function dashboard()
    {
        $today = Carbon::today();

        $total = QueueTicket::whereDate('queue_date', $today)->count();
        $waitingCount = QueueTicket::whereDate('queue_date', $today)->where('status', 'waiting')->count();
        $calledCount = QueueTicket::whereDate('queue_date', $today)->where('status', 'called')->count();
        $consultationCount = QueueTicket::whereDate('queue_date', $today)->where('status', 'in_service')->count();
        $doneCount = QueueTicket::whereDate('queue_date', $today)->where('status', 'done')->count();
        $skippedCount = QueueTicket::whereDate('queue_date', $today)->where('status', 'skipped')->count();

        $todayQueue = QueueTicket::with(['patient', 'doctor.user'])
            ->whereDate('queue_date', $today)
            ->orderBy('priority', 'desc')
            ->orderBy('queue_number', 'asc')
            ->get();

        return response()->json(compact(
            'total', 'waitingCount', 'calledCount', 'consultationCount', 'doneCount', 'skippedCount', 'todayQueue'
        ));
    }
}
