<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $query = Attendance::with('user');
        if (! auth()->user()->isAdmin()) {
            $query->where('user_id', auth()->id());
        }

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('date', '>=', $dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('date', '<=', $dateTo);
        }

        $attendances = $query->latest('date')->paginate($this->perPage(request()))->appends($request->query());
        $staff = User::where('is_active', true)
            ->orderBy('name')->get();

        if (! auth()->user()->isAdmin()) {
            $staff = collect([auth()->user()]);
        }

        return response()->json(compact('attendances', 'staff'));
    }

    public function create()
    {
        $staff = User::where('is_active', true)
            ->orderBy('name')->get();

        return response()->json(compact('staff'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'date' => ['required', 'date', Rule::unique('attendances', 'date')->where('user_id', $request->user_id)],
            'clock_in' => 'nullable',
            'clock_out' => 'nullable',
            'status' => 'required|in:present,late,absent,half_day,leave',
            'notes' => 'nullable|string|max:500',
        ]);

        Attendance::create($validated);

        return response()->json(['message' => __('Attendance recorded successfully.')]);
    }

    public function clockIn(Request $request)
    {
        $today = Carbon::today();
        $existing = Attendance::where('user_id', auth()->id())
            ->whereDate('date', $today)
            ->first();

        if ($existing) {
            return response()->json(['message' => __('Already clocked in today.')], 422);
        }

        $now = Carbon::now();
        $status = $now->gt(Carbon::parse('09:00')) ? 'late' : 'present';

        Attendance::create([
            'user_id' => auth()->id(),
            'date' => $today,
            'clock_in' => $now->format('H:i'),
            'status' => $status,
        ]);

        return response()->json(['message' => __('Clocked in at :time.', ['time' => $now->format('H:i')])]);
    }

    public function clockOut(Request $request)
    {
        $today = Carbon::today();
        $attendance = Attendance::where('user_id', auth()->id())
            ->whereDate('date', $today)
            ->first();

        if (! $attendance) {
            return response()->json(['message' => __('Not clocked in today.')], 422);
        }
        if ($attendance->clock_out) {
            return response()->json(['message' => __('Already clocked out today.')], 422);
        }

        $now = Carbon::now();
        $attendance->update(['clock_out' => $now->format('H:i')]);

        return response()->json(['message' => __('Clocked out at :time.', ['time' => $now->format('H:i')])]);
    }

    public function edit(Attendance $attendance)
    {
        $staff = User::where('is_active', true)
            ->orderBy('name')->get();

        return response()->json(compact('attendance', 'staff'));
    }

    public function update(Request $request, Attendance $attendance)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'date' => ['required', 'date', Rule::unique('attendances', 'date')->where('user_id', $request->user_id)->ignore($attendance)],
            'clock_in' => 'nullable',
            'clock_out' => 'nullable',
            'status' => 'required|in:present,late,absent,half_day,leave',
            'notes' => 'nullable|string|max:500',
        ]);

        $attendance->update($validated);

        return response()->json(['message' => __('Attendance updated successfully.')]);
    }

    public function destroy(Attendance $attendance)
    {
        $attendance->delete();

        return response()->json(['message' => __('Attendance record deleted.')]);
    }
}
