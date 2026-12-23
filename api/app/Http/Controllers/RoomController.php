<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $query = Room::withCount(['beds', 'beds as available_beds_count' => function ($q) {
            $q->where('status', 'available');
        }]);

        if ($search = $request->input('search')) {
            $query->where('room_no', 'like', "%{$search}%")
                ->orWhere('room_type', 'like', "%{$search}%");
        }

        $rooms = $query->latest()->paginate($this->perPage(request()));

        return response()->json(compact('rooms'));
    }

    public function create()
    {
        return response()->json((object) []);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_no' => 'required|string|unique:rooms,room_no',
            'room_type' => 'required|in:general,semi_private,private,icu,emergency',
            'daily_charge' => 'required|numeric|min:0',
            'floor' => 'nullable|string|max:10',
        ]);

        Room::create($validated);

        return response()->json(['message' => __('Room created successfully.')]);
    }

    public function show(Room $room)
    {
        $room->load('beds.admission.patient');

        return response()->json(compact('room'));
    }

    public function edit(Room $room)
    {
        return response()->json(compact('room'));
    }

    public function update(Request $request, Room $room)
    {
        $validated = $request->validate([
            'room_no' => "required|string|unique:rooms,room_no,{$room->id}",
            'room_type' => 'required|in:general,semi_private,private,icu,emergency',
            'daily_charge' => 'required|numeric|min:0',
            'floor' => 'nullable|string|max:10',
            'status' => 'required|in:available,occupied,maintenance',
            'is_active' => 'boolean',
        ]);

        $room->update($validated);

        return response()->json(['message' => __('Room updated successfully.')]);
    }

    public function destroy(Room $room)
    {
        if (Admission::where('room_id', $room->id)->exists()) {
            return response()->json(['message' => 'Rooms with admission records cannot be removed.'], 422);
        }
        $room->delete();

        return response()->json(['message' => __('Room deleted successfully.')]);
    }
}
