<?php

namespace App\Services;

use App\Models\InternetCheck;
use App\Models\NetworkSetting;
use App\Models\SpeedTest;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class InternetMonitor
{
    /** Public servers run by Cloudflare and Google, used only to see if the internet answers. */
    private const TARGETS = ['1.1.1.1', '8.8.8.8'];

    private const PINGS = 4;

    private const SLOW_MS = 200;

    private const SLOW_LOSS = 25;

    public static function check(NetworkSetting $setting): InternetCheck
    {
        $gateway = $setting->gateway;
        $results = NetworkTools::pingMany(array_values(array_filter([...self::TARGETS, $gateway])), self::PINGS);

        $best = collect(self::TARGETS)->map(fn ($ip) => $results[$ip])
            ->sortBy([['received', 'desc'], ['latency_ms', 'asc']])->first();

        $received = $best['received'];
        $latency = $best['latency_ms'];
        $loss = (int) round((self::PINGS - min(self::PINGS, $received)) / self::PINGS * 100);

        // Some hospital firewalls block ping, so try a normal web connection before calling it offline
        if (! $received && ($connected = self::connectTime()) !== null) {
            $received = 1;
            $latency = $connected;
            $loss = null;
        }

        return InternetCheck::create([
            'facility_id' => $setting->facility_id,
            'status' => match (true) {
                ! $received => 'Offline',
                $latency > ($loss === null ? self::SLOW_MS * 5 : self::SLOW_MS) || $loss >= self::SLOW_LOSS => 'Slow',
                default => 'Online',
            },
            'latency_ms' => $latency,
            'packet_loss' => $loss,
            'gateway_online' => $gateway ? $results[$gateway]['received'] > 0 : null,
            'dns_working' => $received ? self::dnsWorks() : null,
            'checked_at' => now(),
        ]);
    }

    /** What the result means, in plain words. */
    public static function explain(InternetCheck $check): string
    {
        return match (true) {
            $check->status === 'Offline' && $check->gateway_online === false => 'The router is not answering either. Check the router, its power and the cables first.',
            $check->status === 'Offline' && $check->gateway_online === true => 'The router is working, so the fault is probably with the internet provider.',
            $check->status === 'Offline' => 'No internet server is answering. Add the router address in Settings to see where the fault is.',
            $check->dns_working === false => 'The connection works, but website names are not being found (DNS). Most websites will not open.',
            $check->status === 'Slow' && $check->packet_loss >= self::SLOW_LOSS => "Some data is being lost ({$check->packet_loss}%). Calls and online systems may freeze.",
            $check->status === 'Slow' => 'The connection works, but it is responding slowly.',
            default => 'The connection is working normally.',
        };
    }

    public static function speedTest(int $facilityId): SpeedTest
    {
        $bytes = 10_000_000;
        $start = microtime(true);
        $body = self::speedClient()->get('https://speed.cloudflare.com/__down', ['bytes' => $bytes])->throw()->body();
        $download = self::mbps(strlen($body), microtime(true) - $start);
        unset($body);

        $upload = null;
        try {
            $data = str_repeat('0', 2_000_000);
            $start = microtime(true);
            self::speedClient()->withBody($data, 'application/octet-stream')->post('https://speed.cloudflare.com/__up')->throw();
            $upload = self::mbps(strlen($data), microtime(true) - $start);
        } catch (\Throwable $e) {
            report($e); // the download result is still useful
        }

        return SpeedTest::create([
            'facility_id' => $facilityId,
            'download_mbps' => $download,
            'upload_mbps' => $upload,
            'tested_at' => now(),
        ]);
    }

    private static function speedClient(): PendingRequest
    {
        // On Windows, use the certificates built into Windows; PHP does not come with any
        $options = NetworkTools::isWindows() && defined('CURLSSLOPT_NATIVE_CA')
            ? ['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]
            : [];

        return Http::withOptions($options)->connectTimeout(8)->timeout(60);
    }

    private static function mbps(int $bytes, float $seconds): float
    {
        return min(99999, round($bytes * 8 / max($seconds, 0.001) / 1_000_000, 2));
    }

    /**
     * The test phones and laptops use: a real internet server answers with an empty "204" page.
     * A firewall or login page in between gives a different answer, so it is not mistaken for the internet.
     */
    private static function connectTime(): ?int
    {
        foreach (['http://cp.cloudflare.com/generate_204', 'http://connectivitycheck.gstatic.com/generate_204'] as $url) {
            try {
                $start = microtime(true);

                if (Http::connectTimeout(3)->timeout(5)->withoutRedirecting()->get($url)->status() === 204) {
                    return (int) round((microtime(true) - $start) * 1000);
                }
            } catch (\Throwable) {
                // try the next one
            }
        }

        return null;
    }

    private static function dnsWorks(): bool
    {
        foreach (['cloudflare.com', 'google.com'] as $name) {
            if (gethostbyname($name) !== $name) {
                return true;
            }
        }

        return false;
    }
}
