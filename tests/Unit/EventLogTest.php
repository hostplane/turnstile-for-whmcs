<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Unit;

use Hostplane\TurnstileForWhmcs\Tests\Support\Harness;
use Hostplane\TurnstileForWhmcs\Verification\Outcome;
use Hostplane\TurnstileForWhmcs\Verification\Result;
use PHPUnit\Framework\TestCase;

final class EventLogTest extends TestCase
{
    public function testRecordsFailedChecksAsEventsAndCountsAll(): void
    {
        $harness = new Harness();
        $request = Harness::post('/login');

        $harness->log->recordVerification('login', new Result(Outcome::Passed), true, $request);
        $harness->log->recordVerification('login', new Result(Outcome::Failed, 'token rejected'), false, $request);

        self::assertSame(['passed' => 1, 'failed' => 1], $harness->events->totals('2000-01-01')['login']);
        self::assertCount(1, $harness->events->events);
        self::assertSame('token rejected', $harness->events->events[0]['reason']);
        self::assertSame('203.0.113.10', $harness->events->events[0]['ip']);
        self::assertSame('/login', $harness->events->events[0]['path']);
    }

    public function testLeavesOutTheVisitorAddressWhenSwitchedOff(): void
    {
        $harness = new Harness(['log_store_ip' => false]);

        $harness->log->recordVerification('login', new Result(Outcome::Missing, 'no token'), false, Harness::post('/login'));

        self::assertSame('', $harness->events->events[0]['ip']);
    }

    public function testStopsRecordingEventsAtTheHourlyCapButKeepsCounting(): void
    {
        $harness = new Harness(['log_hourly_cap' => 2]);

        for ($i = 0; $i < 5; $i++) {
            $harness->log->recordVerification('login', new Result(Outcome::Missing, 'no token'), false, Harness::post('/login'));
        }

        self::assertCount(2, $harness->events->events);
        self::assertSame(5, $harness->events->totals('2000-01-01')['login']['missing']);
    }

    public function testWritesToTheActivityLogOnlyWhenAsked(): void
    {
        $silent = new Harness();
        $verbose = new Harness(['log_activity' => true]);
        $result = new Result(Outcome::Failed, 'token rejected');

        $silent->log->recordVerification('login', $result, false, Harness::post('/login'));
        $verbose->log->recordVerification('login', $result, false, Harness::post('/login'));

        self::assertSame([], $silent->platform->activity);
        self::assertSame(['Turnstile: login form failed (token rejected), request refused'], $verbose->platform->activity);
    }

    public function testRecordsNothingWhenTheLogIsOff(): void
    {
        $harness = new Harness(['log_events' => false]);

        $harness->log->recordVerification('login', new Result(Outcome::Failed, 'token rejected'), false, Harness::post('/login'));

        self::assertSame([], $harness->events->counters);
        self::assertSame([], $harness->events->events);
    }

    public function testPrunesRecordsOlderThanTheRetentionPeriod(): void
    {
        $harness = new Harness(['log_retention_days' => 7]);
        $harness->log->recordVerification('login', new Result(Outcome::Failed, 'old'), false, Harness::post('/login'));
        $harness->platform->time += 8 * 86400;
        $harness->log->recordVerification('login', new Result(Outcome::Failed, 'recent'), false, Harness::post('/login'));

        $harness->log->prune();

        self::assertCount(1, $harness->events->events);
        self::assertSame('recent', $harness->events->events[0]['reason']);
        self::assertCount(1, $harness->events->counters);
    }
}
