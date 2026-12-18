<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo accounts from prototype/assets/js/mock-data.js.
 * All patients, notes and people here are fictional.
 *
 * Step 0: only the four accounts shown on the login page. Users have no role,
 * username or status yet; step 1 adds those columns, and step 2 adds the other
 * demo users (the pending doctor, the suspended doctor and so on).
 */
class DemoUserSeeder extends Seeder
{
    /** Shared demo password, the same as in the prototype. Demo only. */
    public const PASSWORD = 'password123!';

    public function run(): void
    {
        $accounts = [
            ['name' => 'Dr. Sarah Mitchell', 'email' => 'sarah.mitchell@hospital.demo'],   // Doctor
            ['name' => 'James Rodriguez, RN', 'email' => 'james.rodriguez@hospital.demo'], // Nurse
            ['name' => 'Alex Vance', 'email' => 'admin@hospital.demo'],                    // Admin
            ['name' => 'Jordan Taylor', 'email' => 'jordan.taylor@hospital.demo'],         // Patient
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make(self::PASSWORD),
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
