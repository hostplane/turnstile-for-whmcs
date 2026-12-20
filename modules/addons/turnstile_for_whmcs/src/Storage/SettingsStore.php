<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Storage;

interface SettingsStore
{
    /** @return array<string, string> stored values by setting name */
    public function all(): array;

    /** @param array<string, string> $values */
    public function save(array $values): void;
}
