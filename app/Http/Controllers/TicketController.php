<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $facilityId = auth()->user()->facility_id;

        $query = Ticket::with(['department', 'reportedBy', 'assignedTo'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority'));
        }

        if ($request->filled('department')) {
            $query->where('department_id', $request->integer('department'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $tickets = $query->paginate(10)->withQueryString();

        $stats = [
            'total'     => Ticket::count(),
            'pending'   => Ticket::whereIn('status', ['Open', 'In Progress', 'Pending'])->count(),
            'resolved'  => Ticket::whereIn('status', ['Resolved', 'Closed'])->count(),
            'escalated' => Ticket::where('status', 'Escalated')->count(),
        ];

        $departments = Department::where('facility_id', $facilityId)
            ->orderBy('name')
            ->get();

        return view('tickets.index', compact('tickets', 'stats', 'departments'));
    }

    public function create(): View
    {
        $facilityId = auth()->user()->facility_id;

        $departments = Department::where('facility_id', $facilityId)
            ->orderBy('name')
            ->get();

        return view('tickets.create', compact('departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'title'         => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:5000'],
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->where('facility_id', $facilityId),
            ],
            'category' => [
                'required',
                Rule::in(['Hardware', 'Software', 'Network', 'Printer', 'Account / Access', 'Other']),
            ],
            'priority' => [
                'required',
                Rule::in(['Low', 'Medium', 'High', 'Critical']),
            ],
        ]);

        $ticket = Ticket::create([
            'facility_id'      => $facilityId,
            'ticket_number'    => Ticket::nextTicketNumber($facilityId),
            'title'            => $validated['title'],
            'description'      => $validated['description'] ?? null,
            'department_id'    => $validated['department_id'],
            'reported_by_id'   => auth()->id(),
            'category'         => $validated['category'],
            'priority'         => $validated['priority'],
            'status'           => 'Open',
        ]);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Ticket {$ticket->ticket_number} created successfully.");
    }

    public function show(Ticket $ticket): View
    {
        $facilityId = auth()->user()->facility_id;

        $ticket->load(['department', 'reportedBy', 'assignedTo']);

        $departments = Department::where('facility_id', $facilityId)
            ->orderBy('name')
            ->get();

        $assignees = User::where('facility_id', $facilityId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('tickets.show', compact('ticket', 'departments', 'assignees'));
    }

    public function update(Request $request, Ticket $ticket): RedirectResponse
    {
        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'assigned_to_id' => [
                'nullable',
                Rule::exists('users', 'id')->where('facility_id', $facilityId),
            ],
            'priority' => [
                'required',
                Rule::in(['Low', 'Medium', 'High', 'Critical']),
            ],
            'status' => [
                'required',
                Rule::in(['Open', 'In Progress', 'Pending', 'Resolved', 'Escalated', 'Closed']),
            ],
            'resolution_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $resolvedAt = $ticket->resolved_at;

        if (in_array($validated['status'], ['Resolved', 'Closed'], true)) {
            $resolvedAt = $resolvedAt ?? now();
        } else {
            $resolvedAt = null;
        }

        $ticket->update([
            'assigned_to_id'   => $validated['assigned_to_id'] ?? null,
            'priority'         => $validated['priority'],
            'status'           => $validated['status'],
            'resolution_notes' => $validated['resolution_notes'] ?? null,
            'resolved_at'      => $resolvedAt,
        ]);

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', 'Ticket updated successfully.');
    }
}