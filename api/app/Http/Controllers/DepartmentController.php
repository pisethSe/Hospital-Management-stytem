<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Department::withCount('doctors');

        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        $departments = $query->latest()->paginate($this->perPage(request()));

        return response()->json(compact('departments'));
    }

    public function create()
    {
        return response()->json((object) []);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:departments,name',
            'description' => 'nullable|string|max:1000',
            'head' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
        ]);

        Department::create($validated);

        return response()->json(['message' => __('Department created successfully.')]);
    }

    public function show(Department $department)
    {
        $department->load('doctors.user');

        return response()->json(compact('department'));
    }

    public function edit(Department $department)
    {
        return response()->json(compact('department'));
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name' => "required|string|max:255|unique:departments,name,{$department->id}",
            'description' => 'nullable|string|max:1000',
            'head' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ]);

        $department->update($validated);

        return response()->json(['message' => __('Department updated successfully.')]);
    }

    public function destroy(Department $department)
    {
        $department->delete();

        return response()->json(['message' => __('Department deleted successfully.')]);
    }
}
