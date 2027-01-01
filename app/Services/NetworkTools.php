<?php

namespace App\Services;

use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Process;

/** Runs the network commands built into Windows and Linux, and reads their output. */
class NetworkTools
{
    public static function isWindows(): bool
    {
        return PHP_OS_FAMILY === 'Windows';
    }

    /** @return list<string> */
    private static function pingCommand(string $ip, int $count): array
    {
        return self::isWindows()
            ? ['ping', '-n', (string) $count, '-w', '1000', $ip]
            : ['ping', '-c', (string) $count, '-W', '1', $ip];
    }

    /** @return array{received: int, latency_ms: ?int} */
    public static function readPing(string $output): array
    {
        // "time=12ms", "time<1ms" and "time=0.4 ms". "Destination host unreachable" has no time.
        preg_match_all('/time\s*([=<])\s*(\d+(?:\.\d+)?)\s*ms/i', $output, $matches);
        $times = array_map('floatval', $matches[2]);

        return [
            'received' => count($times),
            'latency_ms' => $times ? (int) round(array_sum($times) / count($times)) : null,
        ];
    }

    /** @return array{received: int, latency_ms: ?int} */
    public static function ping(string $ip, int $count = 1): array
    {
        return self::pingMany([$ip], $count)[$ip];
    }

    /**
     * @param  list<string>  $ips
     * @return array<string, array{received: int, latency_ms: ?int}>
     */
    public static function pingMany(array $ips, int $count = 1, int $atOnce = 32): array
    {
        return array_map(self::readPing(...), self::runMany($ips, fn ($ip) => self::pingCommand($ip, $count), $count * 2 + 8, $atOnce));
    }

    /**
     * @param  list<string>  $ips
     * @return array<string, string> host names by address
     */
    public static function hostnames(array $ips): array
    {
        $outputs = self::runMany($ips, fn ($ip) => ['nslookup', '-timeout=1', '-retry=1', $ip], 8, 16);

        return array_filter(array_map(self::readHostname(...), $outputs));
    }

    public static function readHostname(string $output): ?string
    {
        // Windows: "Name:    printer.local". Linux: "... name = printer.local."
        return preg_match('/(?:^Name:\s*|\bname = )(\S+?)\.?\s*$/mi', $output, $m) ? mb_substr($m[1], 0, 255) : null;
    }

    /** @return array<string, string> hardware (MAC) addresses by IP address */
    public static function macAddresses(): array
    {
        $result = Process::timeout(10)->run(self::isWindows() ? ['arp', '-a'] : ['ip', 'neigh']);

        return self::readMacAddresses($result->output());
    }

    /** @return array<string, string> */
    public static function readMacAddresses(string $output): array
    {
        $found = [];

        foreach (preg_split('/\R/', $output) as $line) {
            if (preg_match('/(\d{1,3}(?:\.\d{1,3}){3})\D.*?((?:[0-9a-f]{2}[:-]){5}[0-9a-f]{2})/i', $line, $m)) {
                $mac = strtoupper(str_replace('-', ':', $m[2]));

                if ($mac !== 'FF:FF:FF:FF:FF:FF' && $mac !== '00:00:00:00:00:00' && ! str_starts_with($mac, '01:00:5E')) {
                    $found[$m[1]] = $mac;
                }
            }
        }

        return $found;
    }

    /**
     * The network this computer is connected to.
     *
     * @return array{subnet: string, gateway: string}|null
     */
    public static function detect(): ?array
    {
        if (self::isWindows()) {
            return self::readIpconfig(Process::timeout(10)->run(['ipconfig'])->output());
        }

        $route = Process::timeout(10)->run(['ip', 'route', 'get', '1.1.1.1'])->output();

        return preg_match('/via (\S+).*?src (\S+)/', $route, $m)
            ? ['subnet' => Subnet::fromAddress($m[2], '255.255.255.0'), 'gateway' => $m[1]]
            : null;
    }

    /** @return array{subnet: string, gateway: string}|null */
    public static function readIpconfig(string $output): ?array
    {
        $ip = '(\d{1,3}(?:\.\d{1,3}){3})';

        // Each adapter is a block. The one in use is the one that has a gateway.
        foreach (preg_split('/\R(?=\S[^\r\n]*:\s*\R)/', $output) as $adapter) {
            if (preg_match("/IPv4[^\\r\\n]*:\\s*$ip/i", $adapter, $address)
                && preg_match("/(?:Subnet Mask|Mask)[^\\r\\n]*:\\s*$ip/i", $adapter, $mask)
                && preg_match("/Default Gateway[^\\r\\n]*:\\s*(?:[0-9a-f:]+(?:%\\d+)?\\s+)?$ip/i", $adapter, $gateway)) {
                return ['subnet' => Subnet::fromAddress($address[1], $mask[1]), 'gateway' => $gateway[1]];
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $ips
     * @return array<string, string> command output by address
     */
    private static function runMany(array $ips, callable $command, int $timeout, int $atOnce): array
    {
        $outputs = [];

        foreach (array_chunk($ips, $atOnce) as $chunk) {
            $running = Process::pool(function (Pool $pool) use ($chunk, $command, $timeout) {
                foreach ($chunk as $ip) {
                    $pool->as($ip)->timeout($timeout)->command($command($ip));
                }
            })->start();

            try {
                $results = $running->wait();
                foreach ($chunk as $ip) {
                    $outputs[$ip] = $results[$ip]->output();
                }
            } catch (\Throwable $e) {
                report($e);
                foreach ($chunk as $ip) {
                    $outputs[$ip] ??= '';
                }
            }
        }

        return $outputs;
    }
}
