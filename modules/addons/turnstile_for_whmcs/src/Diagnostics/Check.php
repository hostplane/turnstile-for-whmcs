<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Diagnostics;

/**
 * Result of one diagnostic check. The texts are language keys: "check.<id>.title" names the check
 * and "check.<id>.<message>" describes what was found and what to do about it.
 */
final class Check
{
    /**
     * @param list<string|int> $arguments values inserted into the message
     */
    public function __construct(
        public readonly string $id,
        public readonly Status $status,
        public readonly string $message,
        public readonly array $arguments = [],
    ) {
    }
}
