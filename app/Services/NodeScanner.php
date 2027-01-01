<?php

namespace App\Services;

use App\Models\NetworkNode;
use App\Models\NetworkSetting;

/** Finds everything connected to the hospital network. */
class NodeScanner
{
    public static function scan(NetworkSetting $setting): int
    {
        $subnet = Subnet::parse($setting->subnet);
        $setting->update(['scan_started_at' => now(), 'scan_requested_at' => null]);

        try {
            $pings = NetworkTools::pingMany($subnet->hosts());

            // Devices that ignore ping still show up in this computer's address table
            $macs = array_filter(NetworkTools::macAddresses(), fn ($ip) => $subnet->contains($ip), ARRAY_FILTER_USE_KEY);

            $found = [];
            foreach ($pings as $ip => $ping) {
                if ($ping['received'] || isset($macs[$ip])) {
                    $found[$ip] = ['mac' => $macs[$ip] ?? null, 'latency_ms' => $ping['latency_ms']];
                }
            }

            self::save($setting->facility_id, $found, NetworkTools::hostnames(array_keys($found)));

            $setting->update(['last_scanned_at' => now()]);

            return count($found);
        } finally {
            $setting->update(['scan_started_at' => null]);
        }
    }

    /**
     * @param  array<string, array{mac: ?string, latency_ms: ?int}>  $found
     * @param  array<string, string>  $hostnames
     */
    private static function save(int $facilityId, array $found, array $hostnames): void
    {
        $query = fn () => NetworkNode::withoutGlobalScopes()->where('facility_id', $facilityId);
        $seen = [];

        foreach ($found as $ip => $info) {
            // The hardware address identifies a device even when its IP address changes
            $node = $info['mac'] ? $query()->where('mac_address', $info['mac'])->first() : null;
            $node ??= $query()->where('ip_address', $ip)
                ->when($info['mac'], fn ($q) => $q->whereNull('mac_address'))
                ->orderByDesc('last_seen_at')->first();
            $node ??= new NetworkNode(['facility_id' => $facilityId, 'first_seen_at' => now()]);

            $node->fill([
                'ip_address' => $ip,
                'mac_address' => $info['mac'] ?? $node->mac_address,
                'hostname' => $hostnames[$ip] ?? $node->hostname,
                'latency_ms' => $info['latency_ms'],
                'is_online' => true,
                'last_seen_at' => now(),
            ])->save();

            $seen[] = $node->id;
        }

        $query()->where('is_online', true)->whereNotIn('id', $seen)->update(['is_online' => false, 'latency_ms' => null]);
    }
}
