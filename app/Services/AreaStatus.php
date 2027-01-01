<?php

namespace App\Services;

use App\Models\AreaOutage;
use App\Models\Department;
use App\Models\Device;
use App\Models\InternetCheck;
use App\Models\NetworkSetting;
use Illuminate\Support\Collection;

/** Works out which hospital areas have a connection, and what caused a failure. */
class AreaStatus
{
    /** These serve the department they belong to, even if no areas are chosen for them. */
    private const SERVING_TYPES = ['Switch', 'Router', 'Access Point'];

    /**
     * @return Collection<int, array{department: Department, state: string, cause: ?string, device: ?Device, servedBy: Collection}>
     *                                                                                                                              state: down, partial, working, unknown or unmonitored
     */
    public static function forFacility(int $facilityId): Collection
    {
        $devices = Device::withoutGlobalScopes()->with('areas')->where('facility_id', $facilityId)->get()->keyBy('id');
        $internet = InternetCheck::withoutGlobalScopes()->where('facility_id', $facilityId)
            ->where('checked_at', '>=', now()->subMinutes(10))->latest('checked_at')->first();
        $monitoring = (bool) NetworkSetting::withoutGlobalScopes()->where('facility_id', $facilityId)->value('is_enabled');

        return Department::where('facility_id', $facilityId)->orderBy('name')->get()
            ->map(function ($department) use ($devices, $internet, $monitoring) {
                $servedBy = $devices->filter(fn ($device) => $device->areas->contains('id', $department->id)
                    || ($device->areas->isEmpty() && $device->department_id === $department->id && in_array($device->type, self::SERVING_TYPES, true)))->values();

                $area = ['department' => $department, 'servedBy' => $servedBy, 'state' => 'unmonitored', 'cause' => null, 'device' => null];
                $checked = $servedBy->filter(fn ($device) => $device->is_monitored && $device->ip_address);

                if ($checked->isEmpty()) {
                    return $area;
                }

                // Old results say nothing about now
                $current = $checked->filter(fn ($device) => $device->status !== 'Unknown'
                    && (! $monitoring || $device->last_checked_at?->gt(now()->subMinutes(15))));

                if ($current->isEmpty()) {
                    return [...$area, 'state' => 'unknown'];
                }

                $down = $current->filter(fn ($device) => $device->status === 'Offline');

                if ($down->isNotEmpty()) {
                    $source = self::source($down->first(), $devices);

                    return [...$area,
                        'state' => $down->count() === $current->count() ? 'down' : 'partial',
                        'cause' => "{$source->name} is not answering",
                        'device' => $source,
                    ];
                }

                if ($internet?->status === 'Offline') {
                    return [...$area, 'state' => 'down', 'cause' => $internet->gateway_online === false
                        ? 'The main router is not answering'
                        : 'The hospital internet connection is down'];
                }

                return [...$area, 'state' => 'working'];
            });
    }

    /** Follows the connection upwards: if the core switch is off, it is the fault, not the ward switch behind it. */
    private static function source(Device $device, Collection $devices): Device
    {
        $source = $device;
        $seen = [];

        while ($device->parent_id && ! isset($seen[$device->id]) && $parent = $devices->get($device->parent_id)) {
            $seen[$device->id] = true;
            $source = $parent->status === 'Offline' ? $parent : $source;
            $device = $parent;
        }

        return $source;
    }

    /** Starts and ends entries in the failure log. */
    public static function record(int $facilityId): void
    {
        $open = AreaOutage::withoutGlobalScopes()->where('facility_id', $facilityId)->whereNull('ended_at')->get()->keyBy('department_id');

        foreach (self::forFacility($facilityId) as $area) {
            $outage = $open->get($area['department']->id);

            if ($area['state'] === 'down' && ! $outage) {
                AreaOutage::create([
                    'facility_id' => $facilityId,
                    'department_id' => $area['department']->id,
                    'device_id' => $area['device']?->id,
                    'cause' => $area['cause'],
                    'started_at' => now(),
                ]);
            } elseif ($outage && in_array($area['state'], ['working', 'partial', 'unmonitored'], true)) {
                $outage->update(['ended_at' => now()]);
            }
        }
    }
}
