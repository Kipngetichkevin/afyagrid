<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Department;
use App\Models\Device;
use App\Models\MaintenanceRequest;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        $facilityId = auth()->user()->facility_id;

        $summary = [
            'tickets_total'      => Ticket::count(),
            'tickets_open'       => Ticket::whereIn('status', ['Open', 'In Progress', 'Pending'])->count(),
            'tickets_resolved'   => Ticket::whereIn('status', ['Resolved', 'Closed'])->count(),
            'tickets_escalated'  => Ticket::where('status', 'Escalated')->count(),
            'assets_total'       => Asset::count(),
            'assets_active'      => Asset::where('status', 'Active')->count(),
            'assets_repair'      => Asset::where('status', 'Under Repair')->count(),
            'devices_total'      => Device::count(),
            'devices_online'     => Device::where('status', 'Online')->count(),
            'devices_offline'    => Device::where('status', 'Offline')->count(),
            'maintenance_total'  => MaintenanceRequest::count(),
            'maintenance_open'   => MaintenanceRequest::whereIn('status', ['Open', 'In Progress', 'Pending Parts'])->count(),
            'maintenance_cost'   => (float) MaintenanceRequest::sum('cost'),
            'staff_total'        => User::where('facility_id', $facilityId)->count(),
            'departments_total'  => Department::where('facility_id', $facilityId)->count(),
        ];

        $ticketsByDepartment = Ticket::selectRaw('department_id, count(*) as total')
            ->groupBy('department_id')
            ->with('department')
            ->orderByDesc('total')
            ->take(8)
            ->get();

        $maintenanceByCategory = MaintenanceRequest::selectRaw('category, count(*) as total, sum(cost) as spend')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        return view('reports.index', compact('summary', 'ticketsByDepartment', 'maintenanceByCategory'));
    }

    public function exportTickets(): StreamedResponse
    {
        $rows = Ticket::with(['department', 'reportedBy', 'assignedTo'])
            ->latest()
            ->get();

        return $this->csvDownload('afyagrid-tickets-' . now()->format('Y-m-d') . '.csv', [
            'Ticket Number', 'Title', 'Category', 'Priority', 'Status', 'Department', 'Reported By', 'Assigned To', 'Created At', 'Resolved At',
        ], $rows->map(fn ($t) => [
            $t->ticket_number,
            $t->title,
            $t->category,
            $t->priority,
            $t->status,
            $t->department?->name ?? '',
            $t->reportedBy?->name ?? '',
            $t->assignedTo?->name ?? '',
            $t->created_at?->format('Y-m-d H:i'),
            $t->resolved_at?->format('Y-m-d H:i') ?? '',
        ]));
    }

    public function exportAssets(): StreamedResponse
    {
        $rows = Asset::with(['department', 'assignedTo'])->latest()->get();

        return $this->csvDownload('afyagrid-assets-' . now()->format('Y-m-d') . '.csv', [
            'Asset Code', 'Name', 'Category', 'Brand', 'Model', 'Serial Number', 'Department', 'Assigned To', 'Status', 'Condition', 'Warranty Expires', 'Purchase Cost',
        ], $rows->map(fn ($a) => [
            $a->asset_code,
            $a->name,
            $a->category,
            $a->brand ?? '',
            $a->model ?? '',
            $a->serial_number ?? '',
            $a->department?->name ?? '',
            $a->assignedTo?->name ?? '',
            $a->status,
            $a->condition,
            $a->warranty_expires_at?->format('Y-m-d') ?? '',
            $a->purchase_cost ?? '',
        ]));
    }

    public function exportMaintenance(): StreamedResponse
    {
        $rows = MaintenanceRequest::with(['department', 'reportedBy', 'assignedTo'])->latest()->get();

        return $this->csvDownload('afyagrid-maintenance-' . now()->format('Y-m-d') . '.csv', [
            'Request Number', 'Title', 'Category', 'Priority', 'Status', 'Department', 'Reported By', 'Assigned To', 'Cost', 'Scheduled For', 'Completed At',
        ], $rows->map(fn ($m) => [
            $m->request_number,
            $m->title,
            $m->category,
            $m->priority,
            $m->status,
            $m->department?->name ?? '',
            $m->reportedBy?->name ?? '',
            $m->assignedTo?->name ?? '',
            $m->cost ?? '',
            $m->scheduled_for?->format('Y-m-d') ?? '',
            $m->completed_at?->format('Y-m-d H:i') ?? '',
        ]));
    }

    public function exportNetwork(): StreamedResponse
    {
        $rows = Device::with(['department'])->latest()->get();

        return $this->csvDownload('afyagrid-network-' . now()->format('Y-m-d') . '.csv', [
            'Device Code', 'Name', 'Type', 'IP Address', 'MAC Address', 'Department', 'Location', 'Status', 'Monitored', 'Last Checked', 'Last Seen',
        ], $rows->map(fn ($d) => [
            $d->device_code,
            $d->name,
            $d->type,
            $d->ip_address ?? '',
            $d->mac_address ?? '',
            $d->department?->name ?? '',
            $d->location ?? '',
            $d->status,
            $d->is_monitored ? 'Yes' : 'No',
            $d->last_checked_at?->format('Y-m-d H:i') ?? '',
            $d->last_seen_at?->format('Y-m-d H:i') ?? '',
        ]));
    }

    public function printSummary(): View
    {
        $facilityId = auth()->user()->facility_id;

        $summary = [
            'facility'           => auth()->user()?->facility?->name ?? 'Facility',
            'generated_at'       => now(),
            'tickets_total'      => Ticket::count(),
            'tickets_open'       => Ticket::whereIn('status', ['Open', 'In Progress', 'Pending'])->count(),
            'tickets_resolved'   => Ticket::whereIn('status', ['Resolved', 'Closed'])->count(),
            'assets_total'       => Asset::count(),
            'assets_active'      => Asset::where('status', 'Active')->count(),
            'assets_repair'      => Asset::where('status', 'Under Repair')->count(),
            'devices_total'      => Device::count(),
            'devices_online'     => Device::where('status', 'Online')->count(),
            'devices_offline'    => Device::where('status', 'Offline')->count(),
            'maintenance_total'  => MaintenanceRequest::count(),
            'maintenance_open'   => MaintenanceRequest::whereIn('status', ['Open', 'In Progress', 'Pending Parts'])->count(),
            'maintenance_cost'   => (float) MaintenanceRequest::sum('cost'),
            'staff_total'        => User::where('facility_id', $facilityId)->count(),
            'departments_total'  => Department::where('facility_id', $facilityId)->count(),
        ];

        return view('reports.print', compact('summary'));
    }

    /**
     * Stop Excel from running text typed by users (e.g. a ticket titled "=...") as a formula.
     */
    private static function csvSafe(mixed $value): mixed
    {
        return is_string($value) && ! is_numeric($value) && preg_match('/^[=+\-@\t\r]/', $value)
            ? "'" . $value
            : $value;
    }

    private function csvDownload(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, array_map(self::csvSafe(...), $row));
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}