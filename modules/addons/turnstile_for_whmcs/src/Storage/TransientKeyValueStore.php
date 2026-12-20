<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Storage;

use WHMCS\Database\Capsule;
use WHMCS\TransientData;

/**
 * Keeps values in WHMCS transient data (tbltransientdata) and serialises access with MySQL named
 * locks. Both are available on every WHMCS installation, without a cache service.
 */
final class TransientKeyValueStore implements KeyValueStore
{
    private const PREFIX = 'TurnstileForWhmcs';

    public function get(string $key): ?string
    {
        $value = TransientData::getInstance()->retrieve($this->name($key));

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function set(string $key, string $value, int $ttl): void
    {
        TransientData::getInstance()->store($this->name($key), $value, max(1, $ttl));
    }

    public function synchronized(string $name, int $timeout, callable $callback): mixed
    {
        // Lock names are limited to 64 characters.
        $lock = 'turnstile_' . substr(hash('sha256', $name), 0, 40);
        $locked = false;
        try {
            $row = Capsule::connection()->selectOne('SELECT GET_LOCK(?, ?) AS acquired', [$lock, $timeout]);
            $locked = (int) ($row->acquired ?? 0) === 1;
        } catch (\Throwable) {
            // Without the lock the callback runs unserialised, which only costs accuracy.
        }
        try {
            return $callback();
        } finally {
            if ($locked) {
                Capsule::connection()->select('SELECT RELEASE_LOCK(?)', [$lock]);
            }
        }
    }

    /** Keys are hashed: no visitor address or token is stored in plain text. */
    private function name(string $key): string
    {
        return self::PREFIX . hash('sha256', $key);
    }
}
