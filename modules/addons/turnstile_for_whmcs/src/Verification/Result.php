<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Verification;

final class Result
{
    /**
     * @param string $reason short description for the log; never contains the token or the secret
     */
    public function __construct(
        public readonly Outcome $outcome,
        public readonly string $reason = '',
    ) {
    }

    public function passed(): bool
    {
        return $this->outcome === Outcome::Passed;
    }
}
