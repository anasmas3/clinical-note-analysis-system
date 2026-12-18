<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Load the demo data: php artisan migrate --seed (or migrate:fresh --seed).
     * Every seeder can run again without making duplicates.
     */
    public function run(): void
    {
        $this->call([
            DemoUserSeeder::class,
            SettingsSeeder::class,
            DictionarySeeder::class,
            PatientSeeder::class,
            NoteSeeder::class,
            FeedbackSeeder::class,
            ForumSeeder::class,
            ScheduleSeeder::class,
            ApiClientSeeder::class,
        ]);
    }
}
