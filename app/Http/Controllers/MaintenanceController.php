<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MaintenanceController extends Controller
{
    public function index(Request $request): View
    {
        $facilityId = auth()->user()->facility_id;

        $query = MaintenanceRequest::with(['department', 'reportedBy', 'assignedTo'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $requests = $query->paginate(10)->withQueryString();

        $stats = [
            'total'     => MaintenanceRequest::count(),
            'open'      => MaintenanceRequest::whereIn('status', ['Open', 'In Progress', 'Pending Parts'])->count(),
            'completed' => MaintenanceRequest::where('status', 'Completed')->count(),
            'cost'      => MaintenanceRequest::sum('cost'),
        ];

        return view('maintenance.index', compact('requests', 'stats'));
    }

    public function create(): View
    {
        $facilityId = auth()->user()->facility_id;
        $departments = Department::where('facility_id', $facilityId)->orderBy('name')->get();

        return view('maintenance.create', compact('departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'title'         => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:5000'],
            'department_id' => ['required', Rule::exists('departments', 'id')->where('facility_id', $facilityId)],
            'category'      => ['required', Rule::in(['Electrical', 'Plumbing', 'HVAC', 'Civil / Building', 'Furniture', 'Medical Equipment', 'Other'])],
            'priority'      => ['required', Rule::in(['Low', 'Medium', 'High', 'Critical'])],
            'scheduled_for' => ['nullable', 'date'],
        ]);

        $item = MaintenanceRequest::create([
            ...$validated,
            'facility_id'    => $facilityId,
            'request_number' => MaintenanceRequest::nextRequestNumber($facilityId),
            'reported_by_id' => auth()->id(),
            'status'         => 'Open',
        ]);

        return redirect()
            ->route('maintenance.show', $item)
            ->with('success', "Maintenance request {$item->request_number} created.");
    }

    public function show(MaintenanceRequest $maintenance): View
    {
        $facilityId = auth()->user()->facility_id;

        $maintenance->load(['department', 'reportedBy', 'assignedTo']);

        $assignees = User::where('facility_id', $facilityId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('maintenance.show', compact('maintenance', 'assignees'));
    }

    public function update(Request $request, MaintenanceRequest $maintenance): RedirectResponse
    {
        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'assigned_to_id'   => ['nullable', Rule::exists('users', 'id')->where('facility_id', $facilityId)],
            'priority'         => ['required', Rule::in(['Low', 'Medium', 'High', 'Critical'])],
            'status'           => ['required', Rule::in(['Open', 'In Progress', 'Pending Parts', 'Completed', 'Cancelled'])],
            'cost'             => ['nullable', 'numeric', 'min:0'],
            'scheduled_for'    => ['nullable', 'date'],
            'resolution_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $completedAt = $maintenance->completed_at;
        if ($validated['status'] === 'Completed') {
            $completedAt = $completedAt ?? now();
        } else {
            $completedAt = null;
        }

        $maintenance->update([
            ...$validated,
            'completed_at' => $completedAt,
        ]);

        return redirect()
            ->route('maintenance.show', $maintenance)
            ->with('success', 'Maintenance request updated.');
    }
}