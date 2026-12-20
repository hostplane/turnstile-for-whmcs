<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\RateLimit;

use Hostplane\TurnstileForWhmcs\Platform\Platform;
use Hostplane\TurnstileForWhmcs\Storage\KeyValueStore;

/**
 * Counters with fixed windows: the first hit opens a window of the given length and the count
 * starts again once it has passed. Counters hold across sessions, browsers and PHP workers.
 */
final class FixedWindowLimiter
{
    private const LOCK_TIMEOUT = 1;

    public function __construct(private readonly KeyValueStore $store, private readonly Platform $platform)
    {
    }

    /** Counts one hit and returns the hits of the current window, this one included. */
    public function hit(string $key, int $window): int
    {
        $window = max(1, $window);
        $name = 'counter:' . $key;

        return $this->store->synchronized($name, self::LOCK_TIMEOUT, function () use ($name, $window): int {
            $now = $this->platform->time();
            $state = json_decode((string) $this->store->get($name), true);
            if (!is_array($state) || $now - (int) ($state['start'] ?? 0) >= $window) {
                $state = ['start' => $now, 'count' => 0];
            }
            $state['count'] = (int) $state['count'] + 1;
            $this->store->set($name, (string) json_encode($state), max(1, (int) $state['start'] + $window - $now));

            return $state['count'];
        });
    }
}
