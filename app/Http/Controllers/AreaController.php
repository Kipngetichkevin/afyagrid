<?php

namespace App\Http\Controllers;

use App\Models\AreaOutage;
use App\Models\Department;
use App\Models\Device;
use App\Models\InternetCheck;
use App\Models\NetworkSetting;
use App\Services\AreaStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (! $setting = NetworkSetting::first()) {
            return redirect()->route('network.settings');
        }

        $latest = InternetCheck::latest('checked_at')->first();

        return view('network.areas', [
            'setting' => $setting,
            'areas' => AreaStatus::forFacility($setting->facility_id),
            'outages' => AreaOutage::with('department')->latest('started_at')->take(12)->get(),
            'current' => AreaOutage::whereNull('ended_at')->get()->keyBy('department_id'),
            'devices' => Device::whereNotNull('ip_address')->orderBy('name')->get(),
            'isStale' => $setting->is_enabled && (! $latest || $latest->checked_at->lt(now()->subMinutes(4))),
        ]);
    }

    /** Choose the equipment that serves each area. */
    public function update(Request $request): RedirectResponse
    {
        $facilityId = auth()->user()->facility_id;
        $data = $request->validate([
            'served_by' => ['required', 'array'],
            'served_by.*' => ['nullable', Rule::exists('devices', 'id')->where('facility_id', $facilityId)],
        ]);

        $departments = Department::where('facility_id', $facilityId)->findMany(array_keys($data['served_by']));

        foreach ($departments as $department) {
            $department->servedBy()->sync(array_filter([$data['served_by'][$department->id]]));
        }

        AreaStatus::record($facilityId);

        return redirect()->route('network.areas')->with('success', 'Areas saved.');
    }
}
