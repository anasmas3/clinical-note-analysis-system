<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

/**
 * system_settings rows with their defaults from config/cnas.php, so the
 * Settings page (step 4) lists every value with its description.
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('cnas.settings') as $key => $setting) {
            SystemSetting::updateOrCreate(
                ['setting_key' => $key],
                ['setting_value' => (string) $setting['default'], 'description' => $setting['description']],
            );
        }
    }
}
