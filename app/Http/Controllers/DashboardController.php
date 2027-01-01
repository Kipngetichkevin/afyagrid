<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Department;
use App\Models\Device;
use App\Models\InternetCheck;
use App\Models\MaintenanceRequest;
use App\Models\Ticket;
use App\Services\AreaStatus;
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

        $internet = InternetCheck::where('checked_at', '>=', now()->subMinutes(10))->latest('checked_at')->first();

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

        // Areas without a connection, grouped by what caused it
        $downAreas = $facilityId
            ? AreaStatus::forFacility($facilityId)->where('state', 'down')->groupBy('cause')
            : collect();
        $causes = $downAreas->map(fn ($areas) => $areas->first()['device']?->id)->filter()->values();

        $offlineDevices = Device::where('status', 'Offline')->whereNotIn('id', $causes)->orderBy('last_seen_at')->take(3)->get();

        // Tickets opened and resolved on each of the last 14 days
        $from = today()->subDays(13);
        $opened = Ticket::where('created_at', '>=', $from)->pluck('created_at')->countBy(fn ($date) => $date->toDateString());
        $resolved = Ticket::where('resolved_at', '>=', $from)->pluck('resolved_at')->countBy(fn ($date) => $date->toDateString());

        $trend = collect(range(0, 13))->map(function ($day) use ($from, $opened, $resolved) {
            $date = $from->copy()->addDays($day);

            return [
                'date' => $date,
                'opened' => $opened[$date->toDateString()] ?? 0,
                'resolved' => $resolved[$date->toDateString()] ?? 0,
            ];
        });

        $deviceHistory = Device::with('recentChecks')
            ->where('is_monitored', true)
            ->orderByRaw("case when status = 'Offline' then 0 else 1 end")
            ->orderBy('name')->take(8)->get();

        $recentTickets = Ticket::with('department')->latest()->take(6)->get();
        $recentMaintenance = MaintenanceRequest::with('department')->latest()->take(6)->get();

        return view('dashboard', compact(
            'tickets', 'devices', 'assets', 'maintenance', 'departments',
            'urgentTickets', 'offlineDevices', 'downAreas', 'recentTickets', 'recentMaintenance', 'trend', 'deviceHistory', 'internet',
        ));
    }
}
