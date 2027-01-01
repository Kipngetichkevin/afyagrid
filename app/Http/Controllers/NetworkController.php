<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Device;
use App\Models\DeviceCheck;
use App\Services\NetworkMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NetworkController extends Controller
{
    public function index(Request $request): View
    {
        $facilityId = auth()->user()->facility_id;

        $query = Device::with(['department'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->string('type'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search'));
            $query->where(function ($q) use ($search) {
                $q->where('device_code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $devices = $query->paginate(10)->withQueryString();

        $stats = [
            'total'   => Device::count(),
            'online'  => Device::where('status', 'Online')->count(),
            'offline' => Device::where('status', 'Offline')->count(),
            'monitored' => Device::where('is_monitored', true)->count(),
        ];

        return view('network.index', compact('devices', 'stats'));
    }

    public function create(): View
    {
        $facilityId = auth()->user()->facility_id;
        $departments = Department::where('facility_id', $facilityId)->orderBy('name')->get();

        return view('network.create', compact('departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'type'          => ['required', Rule::in(['Server', 'Switch', 'Router', 'Access Point', 'Printer', 'Biometric', 'Other'])],
            'ip_address'    => ['nullable', 'ip'],
            'mac_address'   => ['nullable', 'string', 'max:64'],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('facility_id', $facilityId)],
            'location'      => ['nullable', 'string', 'max:255'],
            'is_monitored'  => ['nullable', 'boolean'],
            'notes'         => ['nullable', 'string', 'max:5000'],
        ]);

        $device = Device::create([
            ...$validated,
            'facility_id'  => $facilityId,
            'device_code'  => Device::nextDeviceCode($facilityId),
            'status'       => 'Unknown',
            'is_monitored' => $request->boolean('is_monitored'),
        ]);

        return redirect()
            ->route('network.show', $device)
            ->with('success', "Device {$device->device_code} registered.");
    }

    public function show(Device $device): View
    {
        $facilityId = auth()->user()->facility_id;

        $device->load(['department']);

        $checks = DeviceCheck::where('device_id', $device->id)
            ->latest('checked_at')
            ->take(20)
            ->get();

        $departments = Department::where('facility_id', $facilityId)->orderBy('name')->get();

        return view('network.show', compact('device', 'checks', 'departments'));
    }

    public function update(Request $request, Device $device): RedirectResponse
    {
        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('facility_id', $facilityId)],
            'ip_address'    => ['nullable', 'ip'],
            'location'      => ['nullable', 'string', 'max:255'],
            'is_monitored'  => ['nullable', 'boolean'],
            'notes'         => ['nullable', 'string', 'max:5000'],
        ]);

        $device->update([
            ...$validated,
            'is_monitored' => $request->boolean('is_monitored'),
        ]);

        return redirect()
            ->route('network.show', $device)
            ->with('success', 'Device updated.');
    }

    public function check(Device $device): RedirectResponse
    {
        NetworkMonitor::checkDevice($device);

        return redirect()
            ->route('network.show', $device)
            ->with('success', 'Device check completed.');
    }

    public function checkAll(): RedirectResponse
    {
        $devices = Device::where('is_monitored', true)->get();

        NetworkMonitor::checkMany($devices);

        return redirect()
            ->route('network.index')
            ->with('success', "Checked {$devices->count()} devices.");
    }
}