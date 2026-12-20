<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Security;

/**
 * Visitor addresses: the key a visitor is counted under and matching against address ranges.
 */
final class ClientAddress
{
    /**
     * Key for counting a visitor. An IPv6 connection usually holds a whole /64 network and can
     * change its address within it at will, so IPv6 visitors are counted per /64.
     */
    public static function rateKey(string $ip): string
    {
        $ip = self::unmap($ip);
        $packed = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? inet_pton($ip) : false;

        return $packed !== false ? inet_ntop(substr($packed, 0, 8) . str_repeat("\0", 8)) . '/64' : $ip;
    }

    /**
     * Whether the address is one of the given addresses or lies in one of the given CIDR ranges.
     *
     * @param list<string> $ranges
     */
    public static function matches(string $ip, array $ranges): bool
    {
        $address = @inet_pton(self::unmap($ip));
        if ($address === false) {
            return false;
        }
        foreach ($ranges as $range) {
            [$network, $prefix] = array_pad(explode('/', $range, 2), 2, null);
            $network = @inet_pton(self::unmap((string) $network));
            if ($network === false || strlen($network) !== strlen($address)) {
                continue;
            }
            $bits = strlen($address) * 8;
            $prefix = $prefix === null || !ctype_digit($prefix) ? $bits : min($bits, (int) $prefix);
            if (self::sharesPrefix($address, $network, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public static function isValidRange(string $range): bool
    {
        [$network, $prefix] = array_pad(explode('/', $range, 2), 2, null);
        $packed = @inet_pton((string) $network);

        return $packed !== false && ($prefix === null || (ctype_digit($prefix) && (int) $prefix <= strlen($packed) * 8));
    }

    /** Whether the address is a loopback, private or link-local one, as a reverse proxy would present. */
    public static function isInternal(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false
            && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    /** IPv4 address of an IPv4-mapped IPv6 address, any other address unchanged. */
    private static function unmap(string $ip): string
    {
        if (stripos($ip, '::ffff:') === 0 && filter_var(substr($ip, 7), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return substr($ip, 7);
        }

        return $ip;
    }

    private static function sharesPrefix(string $address, string $network, int $prefix): bool
    {
        $bytes = intdiv($prefix, 8);
        if (substr($address, 0, $bytes) !== substr($network, 0, $bytes)) {
            return false;
        }
        $remainder = $prefix % 8;
        if ($remainder === 0) {
            return true;
        }
        $mask = 0xFF << (8 - $remainder) & 0xFF;

        return (ord($address[$bytes]) & $mask) === (ord($network[$bytes]) & $mask);
    }
}
