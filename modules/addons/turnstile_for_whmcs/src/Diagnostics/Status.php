<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Diagnostics;

enum Status: string
{
    case Ok = 'ok';
    case Info = 'info';
    case Warning = 'warning';
    case Error = 'error';

    /** Order for sorting: the most urgent first. */
    public function weight(): int
    {
        return match ($this) {
            self::Error => 0,
            self::Warning => 1,
            self::Info => 2,
            self::Ok => 3,
        };
    }
}
