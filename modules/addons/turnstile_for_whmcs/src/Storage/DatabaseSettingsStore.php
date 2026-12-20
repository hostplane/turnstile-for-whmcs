<?php

declare(strict_types=1);

namespace Hostplane\TurnstileForWhmcs\Storage;

use WHMCS\Database\Capsule;

final class DatabaseSettingsStore implements SettingsStore
{
    public function all(): array
    {
        try {
            $rows = Capsule::table(Schema::SETTINGS)->pluck('value', 'setting')->all();
        } catch (\Throwable) {
            // The table does not exist before activation and after a purge.
            return [];
        }

        return array_map('strval', $rows);
    }

    public function save(array $values): void
    {
        foreach ($values as $setting => $value) {
            Capsule::table(Schema::SETTINGS)->updateOrInsert(['setting' => $setting], ['value' => $value]);
        }
    }
}
