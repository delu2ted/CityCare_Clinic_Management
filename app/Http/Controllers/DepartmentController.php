<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;


class DepartmentController extends Controller
{
    /**
     * Display a listing of departments
     */
    public function index()
    {
        $departments = \App\Models\Department::latest()->paginate(10);
        return view('departments.index', compact('departments'));
    }

    /**
     * Show the form for creating a new department
     */
    public function create()
    {
        return view('departments.create');
    }

    /**
     * Store a newly created department in the database
     */
    public function store(Request $request)
{
    $validated = $request->validate([
        'name'             => ['required', 'string', 'max:255', Rule::unique('departments', 'name')],
        'description'      => ['nullable', 'string', 'max:1000'],
        'consultation_fee' => ['required', 'numeric', 'min:0', 'max:10000000'],
    ]);

    Department::create($validated);

    return redirect()->route('departments.index')->with('success', 'Department created successfully.');
}

    /**
     * Show details of a specific department
     */
    public function show(Department $department)
    {
        return view('departments.show', compact('department'));
    }

    /**
     * Show the form for editing the specified department
     */
    public function edit(Department $department)
    {
        return view('departments.edit', compact('department'));
    }

    /**
     * Update the specified department in database
     */
    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name'             => ['required', 'string', 'max:255', Rule::unique('departments', 'name')->ignore($department->id)],
            'description'      => ['nullable', 'string', 'max:1000'],
            'consultation_fee' => ['required', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $department->update($validated);

        return redirect()->route('departments.index')->with('success', 'Department updated successfully.');
    }

    /** Delete the department
     */
    public function destroy(Department $department)
    {
        if ($department->doctors()->exists() || $department->appointments()->exists()) {
            return back()->with('error', 'This department still has doctors or appointments. Move them first.');
        }

        $department->delete();

        return redirect()->route('departments.index')->with('success', 'Department deleted successfully.');
    }
}
