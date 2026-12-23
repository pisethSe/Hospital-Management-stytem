<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Bed;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BedController extends Controller
{
    public function index(Request $request)
    {
        $query = Bed::with('room');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($roomId = $request->input('room_id')) {
            $query->where('room_id', $roomId);
        }

        $beds = $query->latest()->paginate($this->perPage(request()));
        $rooms = Room::where('is_active', true)->get();

        return response()->json(compact('beds', 'rooms'));
    }

    public function create()
    {
        $rooms = Room::where('is_active', true)->get();

        return response()->json(compact('rooms'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'bed_no' => 'required|string',
        ]);

        $exists = Bed::where('room_id', $validated['room_id'])->where('bed_no', $validated['bed_no'])->exists();
        if ($exists) {
            throw ValidationException::withMessages(['bed_no' => 'This bed number already exists in this room.']);
        }

        Bed::create($validated);

        return response()->json(['message' => __('Bed created successfully.')]);
    }

    public function show(Bed $bed)
    {
        $bed->load('room');

        return response()->json(compact('bed'));
    }

    public function edit(Bed $bed)
    {
        $rooms = Room::where('is_active', true)->get();

        return response()->json(compact('bed', 'rooms'));
    }

    public function update(Request $request, Bed $bed)
    {
        if (Admission::where('bed_id', $bed->id)->whereIn('status', ['admitted', 'active', 'under_treatment'])->exists()) {
            return response()->json(['message' => 'Discharge the patient before changing this bed.'], 422);
        }
        $validated = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'bed_no' => 'required|string',
            'status' => 'required|in:available,occupied,maintenance',
            'is_active' => 'boolean',
        ]);

        $bed->update($validated);

        return response()->json(['message' => __('Bed updated successfully.')]);
    }

    public function destroy(Bed $bed)
    {
        if (Admission::where('bed_id', $bed->id)->exists()) {
            return response()->json(['message' => 'Beds with admission records cannot be removed.'], 422);
        }
        $bed->delete();

        return response()->json(['message' => __('Bed deleted successfully.')]);
    }
}
