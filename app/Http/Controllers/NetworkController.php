<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Device;
use App\Models\DeviceCheck;
use App\Services\AreaStatus;
use App\Services\NetworkMonitor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NetworkController extends Controller
{
    public function index(Request $request): View
    {
        $facilityId = auth()->user()->facility_id;

        $query = Device::with(['department', 'recentChecks'])->latest();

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

        $parents = Device::orderBy('name')->get();

        return view('network.create', compact('departments', 'parents'));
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
            'parent_id'     => ['nullable', Rule::exists('devices', 'id')->where('facility_id', $facilityId)],
            'areas'         => ['nullable', 'array'],
            'areas.*'       => [Rule::exists('departments', 'id')->where('facility_id', $facilityId)],
            'is_monitored'  => ['nullable', 'boolean'],
            'notes'         => ['nullable', 'string', 'max:5000'],
        ]);

        $device = Device::create([
            ...Arr::except($validated, 'areas'),
            'facility_id'  => $facilityId,
            'device_code'  => Device::nextDeviceCode($facilityId),
            'status'       => 'Unknown',
            'is_monitored' => $request->boolean('is_monitored'),
        ]);

        $device->areas()->sync($validated['areas'] ?? []);

        return redirect()
            ->route('network.show', $device)
            ->with('success', "Device {$device->device_code} registered.");
    }

    public function show(Device $device): View
    {
        $facilityId = auth()->user()->facility_id;

        $device->load(['department', 'parent', 'areas']);

        $checks = DeviceCheck::where('device_id', $device->id)
            ->latest('checked_at')
            ->take(20)
            ->get();

        $departments = Department::where('facility_id', $facilityId)->orderBy('name')->get();

        $parents = Device::whereKeyNot($device->id)->orderBy('name')->get();

        return view('network.show', compact('device', 'checks', 'departments', 'parents'));
    }

    public function update(Request $request, Device $device): RedirectResponse
    {
        $facilityId = auth()->user()->facility_id;

        $validated = $request->validate([
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('facility_id', $facilityId)],
            'ip_address'    => ['nullable', 'ip'],
            'location'      => ['nullable', 'string', 'max:255'],
            'parent_id'     => ['nullable', Rule::exists('devices', 'id')->where('facility_id', $facilityId), function ($attribute, $value, $fail) use ($device) {
                if ($this->makesLoop($device, (int) $value)) {
                    $fail('That device gets its connection from this one, so it cannot be chosen here.');
                }
            }],
            'areas'         => ['nullable', 'array'],
            'areas.*'       => [Rule::exists('departments', 'id')->where('facility_id', $facilityId)],
            'is_monitored'  => ['nullable', 'boolean'],
            'notes'         => ['nullable', 'string', 'max:5000'],
        ]);

        $device->update([
            ...Arr::except($validated, 'areas'),
            'is_monitored' => $request->boolean('is_monitored'),
        ]);

        if ($request->has('areas_shown')) {
            $device->areas()->sync($validated['areas'] ?? []);
        }

        return redirect()
            ->route('network.show', $device)
            ->with('success', 'Device updated.');
    }

    public function destroy(Device $device): RedirectResponse
    {
        $facilityId = $device->facility_id;
        $name = $device->name;
        $device->delete();
        AreaStatus::record($facilityId);

        return redirect()->route('network.index')->with('success', "{$name} was removed.");
    }

    public function check(Device $device): RedirectResponse
    {
        NetworkMonitor::checkMany([$device]);
        AreaStatus::record($device->facility_id);

        return redirect()
            ->route('network.show', $device)
            ->with('success', 'Device check completed.');
    }

    public function checkAll(): RedirectResponse
    {
        $devices = Device::where('is_monitored', true)->get();

        NetworkMonitor::checkMany($devices);
        $devices->pluck('facility_id')->unique()->each(fn ($id) => AreaStatus::record($id));

        return redirect()
            ->route('network.index')
            ->with('success', "Checked {$devices->count()} devices.");
    }

    /** Would this link make a device depend on itself? */
    private function makesLoop(Device $device, int $parentId): bool
    {
        $seen = [];

        while ($parentId && ! isset($seen[$parentId])) {
            if ($parentId === $device->id) {
                return true;
            }
            $seen[$parentId] = true;
            $parentId = (int) Device::whereKey($parentId)->value('parent_id');
        }

        return false;
    }
}
