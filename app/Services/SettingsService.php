<?php

namespace App\Services;

use App\Models\SystemSetting;

/**
 * Reads CNAS settings: a row in system_settings wins, otherwise the default
 * from config/cnas.php ('settings' array). The Settings page (step 4) writes the rows.
 */
class SettingsService
{
    /** @var array<string, string>|null */
    private ?array $values = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $this->values ??= SystemSetting::pluck('setting_value', 'setting_key')->all();

        return $this->values[$key] ?? config("cnas.settings.$key.default", $default);
    }

    public function int(string $key): int
    {
        return (int) $this->get($key);
    }
}
