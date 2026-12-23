<?php

namespace App\Http\Controllers;

use App\Models\StaffSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $query = StaffSchedule::with('user');

        if ($date = $request->input('date')) {
            $query->whereDate('schedule_date', $date);
        }

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($shift = $request->input('shift')) {
            $query->where('shift', $shift);
        }

        $schedules = $query->orderBy('schedule_date', 'desc')
            ->orderBy('start_time', 'asc')
            ->paginate($this->perPage(request()));

        $users = User::where('is_active', true)->get();

        return response()->json(compact('schedules', 'users'));
    }

    public function create()
    {
        $users = User::where('is_active', true)->get();

        return response()->json(compact('users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'schedule_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required',
            'end_time' => 'required|after:start_time',
            'shift' => 'required|in:morning,afternoon,night',
            'notes' => 'nullable|string|max:500',
        ]);

        $validated['status'] = 'scheduled';

        StaffSchedule::create($validated);

        return response()->json(['message' => __('Schedule created successfully.')]);
    }

    public function update(Request $request, StaffSchedule $schedule)
    {
        $validated = $request->validate([
            'status' => 'required|in:scheduled,on_duty,off_duty,leave',
            'notes' => 'nullable|string|max:500',
        ]);

        $schedule->update($validated);

        return response()->json(['message' => __('Schedule updated successfully.')]);
    }

    public function edit(StaffSchedule $schedule)
    {
        return response()->json(compact('schedule'));
    }

    public function destroy(StaffSchedule $schedule)
    {
        $schedule->delete();

        return response()->json(['message' => 'Schedule deleted.']);
    }

    public function calendar(Request $request)
    {
        $month = $request->input('month', Carbon::now()->format('Y-m'));
        $startDate = Carbon::parse($month)->startOfMonth();
        $endDate = Carbon::parse($month)->endOfMonth();

        $schedules = StaffSchedule::with('user')
            ->whereBetween('schedule_date', [$startDate->toDateString(), $endDate])
            ->orderBy('schedule_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get()
            ->groupBy(function ($item) {
                return $item->schedule_date->format('Y-m-d');
            });

        $prevMonth = Carbon::parse($month)->subMonthNoOverflow()->format('Y-m');
        $nextMonth = Carbon::parse($month)->addMonthNoOverflow()->format('Y-m');

        return response()->json(compact('schedules', 'month', 'prevMonth', 'nextMonth', 'startDate', 'endDate'));
    }
}
