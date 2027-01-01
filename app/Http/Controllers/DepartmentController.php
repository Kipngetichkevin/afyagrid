<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $facilityId = auth()->user()->facility_id;

        $departments = Department::withCount('users')
            ->where('facility_id', $facilityId)
            ->orderBy('name')
            ->get();

        $stats = [
            'total'    => $departments->count(),
            'with_staff' => $departments->where('users_count', '>', 0)->count(),
            'empty'    => $departments->where('users_count', 0)->count(),
        ];

        return view('departments.index', compact('departments', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'name'        => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments', 'name')->where('facility_id', $facilityId),
            ],
            'code'        => ['nullable', 'string', 'max:10'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        Department::create([
            ...$validated,
            'facility_id' => $facilityId,
        ]);

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department created successfully.');
    }

    public function edit(Department $department): View
    {
        $this->ensureSameFacility($department);

        return view('departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $this->ensureSameFacility($department);

        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'name'        => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments', 'name')
                    ->where('facility_id', $facilityId)
                    ->ignore($department->id),
            ],
            'code'        => ['nullable', 'string', 'max:10'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $department->update($validated);

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department updated successfully.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        $this->ensureSameFacility($department);

        $department->delete();

        return redirect()
            ->route('departments.index')
            ->with('success', 'Department removed.');
    }

    private function ensureSameFacility(Department $department): void
    {
        if ((int) $department->facility_id !== (int) auth()->user()->facility_id) {
            abort(403, 'Unauthorized facility access.');
        }
    }
}