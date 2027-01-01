<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\InternetCheck;
use App\Models\NetworkNode;
use App\Models\NetworkSetting;
use App\Models\SpeedTest;
use App\Services\InternetMonitor;
use App\Services\NetworkTools;
use App\Services\Subnet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use InvalidArgumentException;

class InternetController extends Controller
{
    public function internet(): View|RedirectResponse
    {
        if (! $setting = NetworkSetting::first()) {
            return redirect()->route('network.settings');
        }

        $latest = InternetCheck::latest('checked_at')->first();
        $today = InternetCheck::where('checked_at', '>=', now()->subDay())->orderBy('checked_at')->get();
        $week = InternetCheck::where('checked_at', '>=', now()->subDays(7));
        $weekTotal = (clone $week)->count();

        return view('network.internet', [
            'setting' => $setting,
            'latest' => $latest,
            'explanation' => $latest ? InternetMonitor::explain($latest) : null,
            'isStale' => self::isStale($setting, $latest),
            'history' => self::history($today),
            'outages' => self::outages($today),
            'stats' => [
                'uptimeDay' => self::percent($today->where('status', '!=', 'Offline')->count(), $today->count()),
                'uptimeWeek' => self::percent((clone $week)->where('status', '!=', 'Offline')->count(), $weekTotal),
                'latency' => $today->avg('latency_ms'),
                'loss' => $today->avg('packet_loss'),
            ],
            'speedTests' => SpeedTest::latest('tested_at')->take(5)->get(),
        ]);
    }

    public function nodes(): View|RedirectResponse
    {
        if (! $setting = NetworkSetting::first()) {
            return redirect()->route('network.settings');
        }

        $devices = Device::whereNotNull('ip_address')->get()->keyBy('ip_address');
        $nodes = NetworkNode::get()->each(function ($node) use ($devices) {
            $node->setRelation('device', $devices->get($node->ip_address));
            $node->state = match (true) {
                ! $node->is_online => 'offline',
                $node->is_known || $node->device => 'known',
                default => 'new',
            };
        })->sortBy(fn ($node) => [['new' => 0, 'known' => 1, 'offline' => 2][$node->state], ip2long($node->ip_address)])->values();

        try {
            $addresses = Subnet::parse($setting->subnet)->hosts();
        } catch (InvalidArgumentException) {
            $addresses = [];
        }

        return view('network.nodes', [
            'setting' => $setting,
            'nodes' => $nodes,
            'counts' => $nodes->countBy('state'),
            'addresses' => $addresses,
            // An online device wins when an old one had the same address
            'byAddress' => $nodes->sortByDesc('is_online')->unique('ip_address')->keyBy('ip_address'),
            'isStale' => self::isStale($setting, InternetCheck::latest('checked_at')->first()),
            'isScanning' => $setting->scan_requested_at || $setting->scan_started_at?->gt(now()->subMinutes(10)),
        ]);
    }

    public function scan(): RedirectResponse
    {
        $setting = NetworkSetting::firstOrFail();

        if (! $setting->is_enabled) {
            return back()->with('error', 'Monitoring is turned off. Turn it on in Settings first.');
        }

        $setting->update(['scan_requested_at' => now()]);

        return redirect()->route('network.nodes');
    }

    public function know(NetworkNode $node): RedirectResponse
    {
        $node->update(['is_known' => ! $node->is_known]);

        return back()->with('success', $node->is_known ? "{$node->ip_address} is marked as known." : "{$node->ip_address} is no longer marked as known.");
    }

    public function knowAll(): RedirectResponse
    {
        NetworkNode::where('is_online', true)->update(['is_known' => true]);

        return back()->with('success', 'All connected devices are marked as known. New ones will stand out from now on.');
    }

    public function speedTest(): RedirectResponse
    {
        NetworkSetting::firstOrFail();
        set_time_limit(150);

        try {
            $test = InternetMonitor::speedTest(auth()->user()->facility_id);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'The speed test could not reach speed.cloudflare.com. Check the connection, or ask whether the firewall blocks it.');
        }

        return back()->with('success', "Speed test finished: {$test->download_mbps} Mbps download.");
    }

    public function settings(Request $request): View
    {
        $setting = NetworkSetting::first();

        return view('network.settings', [
            'setting' => $setting,
            'detected' => ! $setting || $request->boolean('detect') ? rescue(fn () => NetworkTools::detect()) : null,
            'triedDetecting' => ! $setting || $request->boolean('detect'),
        ]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'provider' => ['nullable', 'string', 'max:100'],
            'subnet' => ['required', 'string', function ($attribute, $value, $fail) {
                try {
                    Subnet::parse($value);
                } catch (InvalidArgumentException $e) {
                    $fail($e->getMessage());
                }
            }],
            'gateway' => ['nullable', 'ipv4'],
        ]);

        $data['subnet'] = (string) Subnet::parse($data['subnet']);
        $data['is_enabled'] = $request->boolean('is_enabled');

        NetworkSetting::updateOrCreate(['facility_id' => auth()->user()->facility_id], $data);

        // After moving to another network, forget what was found on the old one
        $subnet = Subnet::parse($data['subnet']);
        $gone = NetworkNode::get()->reject(fn ($node) => $subnet->contains($node->ip_address))->modelKeys();
        NetworkNode::destroy($gone);

        return redirect()->route('network.internet')->with('success', 'Network settings saved.');
    }

    private static function isStale(NetworkSetting $setting, ?InternetCheck $latest): bool
    {
        return $setting->is_enabled && (! $latest || $latest->checked_at->lt(now()->subMinutes(4)));
    }

    private static function percent(int $part, int $total): ?float
    {
        return $total ? floor($part / $total * 1000) / 10 : null;
    }

    /** The last 24 hours in 15-minute steps. */
    private static function history(Collection $checks): Collection
    {
        $first = now()->subDay()->addMinutes(15)->startOfMinute();
        $first = $first->subMinutes($first->minute % 15);
        $steps = $checks->groupBy(fn ($check) => (int) floor(($check->checked_at->timestamp - $first->timestamp) / 900));

        return collect(range(0, 95))->map(function ($step) use ($first, $steps) {
            $checks = $steps->get($step, collect());

            return [
                'time' => $first->copy()->addMinutes($step * 15),
                'latency' => $checks->avg('latency_ms'),
                'offline' => $checks->where('status', 'Offline')->count(),
                'checks' => $checks->count(),
            ];
        });
    }

    /** Each time the connection dropped, newest first. */
    private static function outages(Collection $checks): Collection
    {
        $outages = [];
        $current = null;

        foreach ($checks as $check) {
            if ($check->status === 'Offline') {
                $current ??= ['from' => $check->checked_at, 'router' => $check->gateway_online, 'to' => null];
            } elseif ($current) {
                $outages[] = [...$current, 'to' => $check->checked_at];
                $current = null;
            }
        }

        if ($current) {
            $outages[] = $current;
        }

        return collect($outages)->reverse()->values();
    }
}
