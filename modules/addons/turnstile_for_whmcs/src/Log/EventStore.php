<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Log;

interface EventStore
{
    /** Adds one to the counter of the day, form and outcome. */
    public function count(string $day, string $form, string $outcome): void;

    /** @param array{created_at: string, form: string, outcome: string, reason: string, allowed: bool, ip: string, path: string} $event */
    public function add(array $event): void;

    /**
     * Counters since the given day.
     *
     * @return array<string, array<string, int>> totals by form and outcome
     */
    public function totals(string $sinceDay): array;

    /**
     * @return list<array{created_at: string, form: string, outcome: string, reason: string, allowed: bool, ip: string, path: string}>
     *         newest first
     */
    public function events(int $limit, int $offset = 0): array;

    public function eventCount(): int;

    /** Deletes events and counters older than the given time. */
    public function prune(string $before): void;

    public function clear(): void;
}
