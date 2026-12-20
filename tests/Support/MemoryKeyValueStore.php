<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Support;

use Hostplane\TurnstileForWhmcs\Storage\KeyValueStore;

final class MemoryKeyValueStore implements KeyValueStore
{
    /** @var array<string, string> */
    public array $values = [];

    public function get(string $key): ?string
    {
        return $this->values[$key] ?? null;
    }

    public function set(string $key, string $value, int $ttl): void
    {
        $this->values[$key] = $value;
    }

    public function synchronized(string $name, int $timeout, callable $callback): mixed
    {
        return $callback();
    }
}
