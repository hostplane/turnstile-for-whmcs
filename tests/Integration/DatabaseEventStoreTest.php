<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Integration;

use Hostplane\TurnstileForWhmcs\Log\DatabaseEventStore;

final class DatabaseEventStoreTest extends DatabaseTestCase
{
    public function testCountersAddUpByFormAndOutcome(): void
    {
        $store = new DatabaseEventStore();
        $store->count('2026-03-01', 'login', 'passed');
        $store->count('2026-03-01', 'login', 'passed');
        $store->count('2026-03-02', 'login', 'passed');
        $store->count('2026-03-02', 'login', 'failed');
        $store->count('2026-03-02', 'checkout', 'missing');

        self::assertSame(
            ['login' => ['passed' => 3, 'failed' => 1], 'checkout' => ['missing' => 1]],
            self::sorted($store->totals('2026-03-01')),
        );
        self::assertSame(
            ['login' => ['passed' => 1, 'failed' => 1], 'checkout' => ['missing' => 1]],
            self::sorted($store->totals('2026-03-02')),
        );
    }

    public function testEventsAreListedNewestFirst(): void
    {
        $store = new DatabaseEventStore();
        $store->add(self::event('2026-03-01 10:00:00', 'login'));
        $store->add(self::event('2026-03-01 10:05:00', 'contact'));
        $store->add(self::event('2026-03-01 10:10:00', 'checkout'));

        self::assertSame(3, $store->eventCount());
        self::assertSame(['checkout', 'contact'], array_column($store->events(2), 'form'));
        self::assertSame(['login'], array_column($store->events(2, 2), 'form'));
        self::assertSame(self::event('2026-03-01 10:10:00', 'checkout'), $store->events(1)[0]);
    }

    public function testOverlongValuesAreCutToTheColumnLength(): void
    {
        $store = new DatabaseEventStore();
        $store->add(['reason' => str_repeat('r', 300), 'path' => '/' . str_repeat('p', 300)] + self::event('2026-03-01 10:00:00', 'login'));

        $event = $store->events(1)[0];

        self::assertSame(191, strlen($event['reason']));
        self::assertSame(191, strlen($event['path']));
    }

    public function testPruneRemovesOlderEventsAndCounters(): void
    {
        $store = new DatabaseEventStore();
        $store->add(self::event('2026-02-27 23:59:59', 'login'));
        $store->add(self::event('2026-03-01 00:00:00', 'login'));
        $store->count('2026-02-27', 'login', 'failed');
        $store->count('2026-03-01', 'login', 'failed');

        $store->prune('2026-03-01 00:00:00');

        self::assertSame(1, $store->eventCount());
        self::assertSame(['login' => ['failed' => 1]], $store->totals('2026-01-01'));
    }

    public function testClearKeepsTheCounters(): void
    {
        $store = new DatabaseEventStore();
        $store->add(self::event('2026-03-01 10:00:00', 'login'));
        $store->count('2026-03-01', 'login', 'failed');

        $store->clear();

        self::assertSame(0, $store->eventCount());
        self::assertSame(['login' => ['failed' => 1]], $store->totals('2026-03-01'));
    }

    /** @return array{created_at: string, form: string, outcome: string, reason: string, allowed: bool, ip: string, path: string} */
    private static function event(string $time, string $form): array
    {
        return [
            'created_at' => $time,
            'form' => $form,
            'outcome' => 'failed',
            'reason' => 'token rejected',
            'allowed' => false,
            'ip' => '203.0.113.10',
            'path' => '/login',
        ];
    }

    /**
     * @param array<string, array<string, int>> $totals
     * @return array<string, array<string, int>>
     */
    private static function sorted(array $totals): array
    {
        krsort($totals);
        foreach ($totals as &$outcomes) {
            krsort($outcomes);
        }

        return $totals;
    }
}
