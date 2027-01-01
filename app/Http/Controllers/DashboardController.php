<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Department;
use App\Models\Device;
use App\Models\MaintenanceRequest;
use App\Models\Ticket;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $facilityId = auth()->user()->facility_id;
        $finished = ['Resolved', 'Closed'];

        $tickets = [
            'total' => Ticket::count(),
            'resolved' => Ticket::whereIn('status', $finished)->count(),
            'escalated' => Ticket::where('status', 'Escalated')->count(),
        ];
        $tickets['pending'] = $tickets['total'] - $tickets['resolved'] - $tickets['escalated'];

        $devices = [
            'total' => Device::count(),
            'online' => Device::where('status', 'Online')->count(),
            'offline' => Device::where('status', 'Offline')->count(),
        ];

        $assets = [
            'total' => Asset::count(),
            'repair' => Asset::where('status', 'Under Repair')->count(),
        ];

        $maintenance = [
            'open' => MaintenanceRequest::whereIn('status', ['Open', 'In Progress', 'Pending Parts'])->count(),
            'cost' => (float) MaintenanceRequest::sum('cost'),
        ];

        // Department grid: unfinished tickets in each department
        $openByDepartment = Ticket::whereNotIn('status', $finished)
            ->selectRaw("department_id, count(*) as open_count, sum(case when status = 'Escalated' or priority = 'Critical' then 1 else 0 end) as urgent_count")
            ->groupBy('department_id')
            ->get()
            ->keyBy('department_id');

        $departments = Department::where('facility_id', $facilityId)
            ->orderBy('name')
            ->get()
            ->map(fn ($department) => [
                'id' => $department->id,
                'name' => $department->name,
                'code' => $department->code ?: mb_strtoupper(mb_substr($department->name, 0, 3)),
                'open' => (int) ($openByDepartment[$department->id]->open_count ?? 0),
                'urgent' => (int) ($openByDepartment[$department->id]->urgent_count ?? 0) > 0,
            ]);

        // Needs attention
        $urgentTickets = Ticket::with('department')
            ->whereNotIn('status', $finished)
            ->where(fn ($query) => $query->where('status', 'Escalated')->orWhere('priority', 'Critical'))
            ->latest()->take(4)->get();

        $offlineDevices = Device::where('status', 'Offline')->orderBy('last_seen_at')->take(3)->get();

        $recentTickets = Ticket::with('department')->latest()->take(6)->get();
        $recentMaintenance = MaintenanceRequest::with('department')->latest()->take(6)->get();

        return view('dashboard', compact(
            'tickets', 'devices', 'assets', 'maintenance', 'departments',
            'urgentTickets', 'offlineDevices', 'recentTickets', 'recentMaintenance',
        ));
    }
}
