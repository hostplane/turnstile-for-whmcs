<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\RateLimit\FixedWindowLimiter;
use Hostplane\TurnstileForWhmcs\Tests\Support\FakePlatform;
use Hostplane\TurnstileForWhmcs\Tests\Support\MemoryKeyValueStore;
use PHPUnit\Framework\TestCase;

final class FixedWindowLimiterTest extends TestCase
{
    public function testCountsHitsWithinAWindowAndStartsAgainAfterIt(): void
    {
        $platform = new FakePlatform();
        $limiter = new FixedWindowLimiter(new MemoryKeyValueStore(), $platform);

        self::assertSame(1, $limiter->hit('visitor', 60));
        self::assertSame(2, $limiter->hit('visitor', 60));

        $platform->time += 59;
        self::assertSame(3, $limiter->hit('visitor', 60));

        $platform->time += 1;
        self::assertSame(1, $limiter->hit('visitor', 60));
    }

    public function testKeepsCountersApart(): void
    {
        $limiter = new FixedWindowLimiter(new MemoryKeyValueStore(), new FakePlatform());

        $limiter->hit('one', 60);

        self::assertSame(1, $limiter->hit('two', 60));
    }
}
