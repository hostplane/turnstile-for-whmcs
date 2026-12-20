<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Log;

use Hostplane\TurnstileForWhmcs\Storage\Schema;
use WHMCS\Database\Capsule;

final class DatabaseEventStore implements EventStore
{
    public function count(string $day, string $form, string $outcome): void
    {
        $key = ['day' => $day, 'form' => $form, 'outcome' => $outcome];
        if (Capsule::table(Schema::STATS)->where($key)->increment('total') > 0) {
            return;
        }
        try {
            Capsule::table(Schema::STATS)->insert($key + ['total' => 1]);
        } catch (\Throwable) {
            // A concurrent request created the row between the two statements.
            Capsule::table(Schema::STATS)->where($key)->increment('total');
        }
    }

    public function add(array $event): void
    {
        Capsule::table(Schema::EVENTS)->insert([
            'created_at' => $event['created_at'],
            'form' => substr($event['form'], 0, 64),
            'outcome' => $event['outcome'],
            'reason' => substr($event['reason'], 0, 191),
            'allowed' => $event['allowed'] ? 1 : 0,
            'ip' => substr($event['ip'], 0, 64),
            'path' => substr($event['path'], 0, 191),
        ]);
    }

    public function totals(string $sinceDay): array
    {
        $totals = [];
        $rows = Capsule::table(Schema::STATS)
            ->where('day', '>=', $sinceDay)
            ->groupBy('form', 'outcome')
            ->selectRaw('form, outcome, SUM(total) AS total')
            ->get();
        foreach ($rows as $row) {
            $totals[(string) $row->form][(string) $row->outcome] = (int) $row->total;
        }

        return $totals;
    }

    public function events(int $limit, int $offset = 0): array
    {
        $events = [];
        $rows = Capsule::table(Schema::EVENTS)->orderByDesc('id')->offset(max(0, $offset))->limit(max(1, $limit))->get();
        foreach ($rows as $row) {
            $events[] = [
                'created_at' => (string) $row->created_at,
                'form' => (string) $row->form,
                'outcome' => (string) $row->outcome,
                'reason' => (string) $row->reason,
                'allowed' => (bool) $row->allowed,
                'ip' => (string) $row->ip,
                'path' => (string) $row->path,
            ];
        }

        return $events;
    }

    public function eventCount(): int
    {
        return Capsule::table(Schema::EVENTS)->count();
    }

    public function prune(string $before): void
    {
        Capsule::table(Schema::EVENTS)->where('created_at', '<', $before)->delete();
        Capsule::table(Schema::STATS)->where('day', '<', substr($before, 0, 10))->delete();
    }

    public function clear(): void
    {
        Capsule::table(Schema::EVENTS)->delete();
    }
}
