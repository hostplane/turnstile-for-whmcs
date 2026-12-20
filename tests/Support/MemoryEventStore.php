<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Support;

use Hostplane\TurnstileForWhmcs\Log\EventStore;

final class MemoryEventStore implements EventStore
{
    /** @var array<string, array<string, array<string, int>>> counters by day, form and outcome */
    public array $counters = [];

    /** @var list<array{created_at: string, form: string, outcome: string, reason: string, allowed: bool, ip: string, path: string}> */
    public array $events = [];

    public function count(string $day, string $form, string $outcome): void
    {
        $this->counters[$day][$form][$outcome] = ($this->counters[$day][$form][$outcome] ?? 0) + 1;
    }

    public function add(array $event): void
    {
        $this->events[] = $event;
    }

    public function totals(string $sinceDay): array
    {
        $totals = [];
        foreach ($this->counters as $day => $forms) {
            if ($day < $sinceDay) {
                continue;
            }
            foreach ($forms as $form => $outcomes) {
                foreach ($outcomes as $outcome => $total) {
                    $totals[$form][$outcome] = ($totals[$form][$outcome] ?? 0) + $total;
                }
            }
        }

        return $totals;
    }

    public function events(int $limit, int $offset = 0): array
    {
        return array_slice(array_reverse($this->events), $offset, $limit);
    }

    public function eventCount(): int
    {
        return count($this->events);
    }

    public function prune(string $before): void
    {
        $this->events = array_values(array_filter($this->events, static fn (array $event): bool => $event['created_at'] >= $before));
        $this->counters = array_filter(
            $this->counters,
            static fn (string $day): bool => $day >= substr($before, 0, 10),
            ARRAY_FILTER_USE_KEY,
        );
    }

    public function clear(): void
    {
        $this->events = [];
    }
}
