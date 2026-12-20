<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\Security\ClientAddress;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClientAddressTest extends TestCase
{
    public function testCountsIpv4VisitorsByAddress(): void
    {
        self::assertSame('203.0.113.10', ClientAddress::rateKey('203.0.113.10'));
        self::assertSame('203.0.113.10', ClientAddress::rateKey('::ffff:203.0.113.10'));
    }

    public function testCountsIpv6VisitorsByNetwork(): void
    {
        self::assertSame('2001:db8:1:2::/64', ClientAddress::rateKey('2001:db8:1:2:aaaa:bbbb:cccc:dddd'));
        self::assertSame(ClientAddress::rateKey('2001:db8:1:2::1'), ClientAddress::rateKey('2001:db8:1:2:ffff::9'));
    }

    /** @param list<string> $ranges */
    #[DataProvider('ranges')]
    public function testMatchesAddressesAgainstRanges(string $ip, array $ranges, bool $expected): void
    {
        self::assertSame($expected, ClientAddress::matches($ip, $ranges));
    }

    /** @return iterable<string, array{string, list<string>, bool}> */
    public static function ranges(): iterable
    {
        yield 'single address' => ['203.0.113.10', ['203.0.113.10'], true];
        yield 'other address' => ['203.0.113.11', ['203.0.113.10'], false];
        yield 'inside a /24' => ['203.0.113.200', ['203.0.113.0/24'], true];
        yield 'outside a /24' => ['203.0.114.1', ['203.0.113.0/24'], false];
        yield 'inside a /22 with a partial byte' => ['198.51.103.7', ['198.51.100.0/22'], true];
        yield 'outside a /22 with a partial byte' => ['198.51.104.7', ['198.51.100.0/22'], false];
        yield 'inside an IPv6 /48' => ['2001:db8:1:2::1', ['2001:db8:1::/48'], true];
        yield 'outside an IPv6 /48' => ['2001:db8:2::1', ['2001:db8:1::/48'], false];
        yield 'IPv4 never matches an IPv6 range' => ['203.0.113.10', ['2001:db8::/32'], false];
        yield 'mapped IPv4 matches an IPv4 range' => ['::ffff:203.0.113.10', ['203.0.113.0/24'], true];
        yield 'invalid entries are skipped' => ['203.0.113.10', ['office', '203.0.113.10'], true];
        yield 'invalid address' => ['unknown', ['0.0.0.0/0'], false];
        yield 'empty list' => ['203.0.113.10', [], false];
    }

    public function testValidatesRanges(): void
    {
        self::assertTrue(ClientAddress::isValidRange('203.0.113.0/24'));
        self::assertTrue(ClientAddress::isValidRange('2001:db8::/32'));
        self::assertTrue(ClientAddress::isValidRange('203.0.113.10'));
        self::assertFalse(ClientAddress::isValidRange('203.0.113.0/33'));
        self::assertFalse(ClientAddress::isValidRange('203.0.113.0/x'));
        self::assertFalse(ClientAddress::isValidRange('office'));
    }

    public function testRecognisesInternalAddresses(): void
    {
        self::assertTrue(ClientAddress::isInternal('127.0.0.1'));
        self::assertTrue(ClientAddress::isInternal('10.1.2.3'));
        self::assertTrue(ClientAddress::isInternal('::1'));
        self::assertFalse(ClientAddress::isInternal('203.0.113.10'));
        self::assertFalse(ClientAddress::isInternal('unknown'));
    }
}
