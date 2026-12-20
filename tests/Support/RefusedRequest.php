<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Support;

final class RefusedRequest extends \RuntimeException
{
    public function __construct(public readonly string $kind, public readonly string $notice)
    {
        parent::__construct($kind);
    }
}
