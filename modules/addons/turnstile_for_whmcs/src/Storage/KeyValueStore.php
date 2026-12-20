<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Storage;

/**
 * Short-lived values shared by all PHP workers: counters and verification results.
 */
interface KeyValueStore
{
    public function get(string $key): ?string;

    public function set(string $key, string $value, int $ttl): void;

    /**
     * Runs the callback while holding a lock on the name, so concurrent requests read and write
     * one key in turn. When the lock cannot be taken within the timeout the callback still runs.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function synchronized(string $name, int $timeout, callable $callback): mixed;
}
