<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Tests\Support;

use Hostplane\TurnstileForWhmcs\Storage\SettingsStore;

final class MemorySettingsStore implements SettingsStore
{
    /** @param array<string, string> $values */
    public function __construct(public array $values = [])
    {
    }

    public function all(): array
    {
        return $this->values;
    }

    public function save(array $values): void
    {
        $this->values = array_merge($this->values, $values);
    }
}
