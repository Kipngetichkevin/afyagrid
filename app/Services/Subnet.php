<?php

namespace App\Services;

use InvalidArgumentException;

/** A private IPv4 network such as 192.168.1.0/24. */
class Subnet
{
    private function __construct(private int $start, public readonly int $prefix) {}

    public static function parse(string $cidr): self
    {
        if (! preg_match('#^(\d{1,3}(?:\.\d{1,3}){3})/(\d{1,2})$#', trim($cidr), $m)
            || filter_var($m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            throw new InvalidArgumentException('Enter the network like 192.168.1.0/24.');
        }

        $prefix = (int) $m[2];

        if ($prefix < 22 || $prefix > 30) {
            throw new InvalidArgumentException('The network size must be between /22 (1,022 addresses) and /30.');
        }

        $start = ip2long($m[1]) & self::mask($prefix);

        if (! self::isPrivate($start)) {
            throw new InvalidArgumentException('Only private networks can be scanned: 10.x, 172.16 to 172.31, or 192.168.x.');
        }

        return new self($start, $prefix);
    }

    private static function mask(int $prefix): int
    {
        return (0xFFFFFFFF << (32 - $prefix)) & 0xFFFFFFFF;
    }

    private static function isPrivate(int $ip): bool
    {
        // 192.0.2.0/24 is reserved for examples and is used by the demo hospital
        foreach ([['10.0.0.0', 8], ['172.16.0.0', 12], ['192.168.0.0', 16], ['192.0.2.0', 24]] as [$network, $prefix]) {
            if (($ip & self::mask($prefix)) === ip2long($network)) {
                return true;
            }
        }

        return false;
    }

    public static function fromAddress(string $ip, string $netmask): string
    {
        $prefix = substr_count(decbin(ip2long($netmask)), '1');
        $prefix = min(30, max(24, $prefix)); // start with the nearest 254 addresses on big networks

        return long2ip(ip2long($ip) & self::mask($prefix)).'/'.$prefix;
    }

    /** @return list<string> every usable address */
    public function hosts(): array
    {
        $last = $this->start + (1 << (32 - $this->prefix)) - 2;

        return array_map('long2ip', range($this->start + 1, $last));
    }

    public function contains(string $ip): bool
    {
        $long = ip2long($ip);

        return $long !== false && ($long & self::mask($this->prefix)) === $this->start;
    }

    public function __toString(): string
    {
        return long2ip($this->start).'/'.$this->prefix;
    }
}
