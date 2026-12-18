<?php

namespace App\Services;

use App\Models\SystemSetting;

/**
 * Reads CNAS settings: a row in system_settings wins, otherwise the default
 * from config/cnas.php ('settings' array). The Settings page writes the rows (FR-10).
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

    /** Read the values again on next use, after the Settings page saved them. */
    public function forget(): void
    {
        $this->values = null;
    }

    public function int(string $key): int
    {
        return (int) $this->get($key);
    }

    /** Every file type CNAS can read; the Admin chooses which are allowed (FR-10). */
    public const FILE_TYPES = ['txt', 'docx', 'pdf', 'jpg', 'jpeg', 'png'];

    /** @return list<string> e.g. ['txt', 'pdf'] */
    public function allowedFileTypes(): array
    {
        $chosen = array_map('trim', explode(',', strtolower((string) $this->get('allowed_file_types'))));

        return array_values(array_intersect(self::FILE_TYPES, $chosen));
    }

    /** "a .txt, .docx or .pdf file, or a .jpg or .png scan" for the allowed types. */
    public function fileTypesSentence(): string
    {
        $types = $this->allowedFileTypes();
        $list = fn (array $items) => count($items) > 1
            ? implode(', ', array_slice($items, 0, -1)).' or '.end($items)
            : (string) reset($items);
        $documents = array_map(fn ($t) => '.'.$t, array_values(array_intersect(['txt', 'docx', 'pdf'], $types)));
        $images = array_map(fn ($t) => '.'.$t, array_values(array_diff(array_intersect(['jpg', 'jpeg', 'png'], $types), in_array('jpg', $types, true) ? ['jpeg'] : [])));

        return implode(', or ', array_filter([
            $documents ? 'a '.$list($documents).' file' : null,
            $images ? 'a '.$list($images).' scan' : null,
        ]));
    }
}
