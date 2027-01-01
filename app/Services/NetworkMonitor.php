<?php

namespace App\Services;

use App\Models\Device;
use App\Models\DeviceCheck;
use Symfony\Component\Process\Process;

class NetworkMonitor
{
    public static function ping(string $ip): array
    {
        $process = self::pingProcess($ip);

        if ($process === null) {
            return ['online' => false, 'latency_ms' => null];
        }

        try {
            $process->run();
        } catch (\Throwable $e) {
            return ['online' => false, 'latency_ms' => null];
        }

        return self::readResult($process);
    }

    private static function pingProcess(?string $ip): ?Process
    {
        $ip = trim((string) $ip);

        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $isWindows = strtoupper(substr(PHP_OS_FAMILY, 0, 3)) === 'WIN';

        $command = $isWindows
            ? ['ping', '-n', '1', '-w', '1000', $ip]
            : ['ping', '-c', '1', '-W', '1', $ip];

        $process = new Process($command);
        $process->setTimeout(3);

        return $process;
    }

    private static function readResult(Process $process): array
    {
        $output = $process->getOutput();

        // Windows prints no "TTL=" for IPv6 replies, so a reply time also counts
        $success = $process->isSuccessful() && preg_match('/ttl=|time[=<]\s*\d/i', $output) === 1;

        $latency = null;
        if ($success && preg_match('/time\s*[=<]\s*(\d+(?:\.\d+)?)\s*ms/i', $output, $matches)) {
            $latency = (int) round((float) $matches[1]);
        }

        return ['online' => $success, 'latency_ms' => $latency];
    }

    /**
     * Check many devices, 20 pings at a time, so a few offline devices
     * do not make the page time out.
     *
     * @param  iterable<Device>  $devices
     */
    public static function checkMany(iterable $devices): void
    {
        foreach (collect($devices)->chunk(20) as $chunk) {
            $running = [];

            foreach ($chunk as $device) {
                $process = self::pingProcess($device->ip_address);

                try {
                    $process?->start();
                } catch (\Throwable $e) {
                    $process = null;
                }

                $running[] = [$device, $process];
            }

            foreach ($running as [$device, $process]) {
                try {
                    $process?->wait();
                    $result = $process ? self::readResult($process) : null;
                } catch (\Throwable $e) {
                    $result = null;
                }

                self::checkDevice($device, $result ?? ['online' => false, 'latency_ms' => null]);
            }
        }
    }

    public static function checkDevice(Device $device, ?array $result = null): DeviceCheck
    {
        if (! $device->is_monitored || ! $device->ip_address) {
            $check = DeviceCheck::create([
                'facility_id' => $device->facility_id,
                'device_id'   => $device->id,
                'status'      => 'Unknown',
                'latency_ms'  => null,
                'checked_at'  => now(),
            ]);

            $device->update([
                'status'          => 'Unknown',
                'last_checked_at' => now(),
            ]);

            return $check;
        }

        $result ??= self::ping($device->ip_address);
        $status = $result['online'] ? 'Online' : 'Offline';

        $check = DeviceCheck::create([
            'facility_id' => $device->facility_id,
            'device_id'   => $device->id,
            'status'      => $status,
            'latency_ms'  => $result['latency_ms'],
            'checked_at'  => now(),
        ]);

        $device->update([
            'status'          => $status,
            'last_checked_at' => now(),
            'last_seen_at'    => $result['online'] ? now() : $device->last_seen_at,
        ]);

        return $check;
    }
}