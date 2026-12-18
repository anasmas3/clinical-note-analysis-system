<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo accounts from prototype/assets/js/mock-data.js (NFR-09: all fictional).
 * Every account uses the same demo password.
 */
class DemoUserSeeder extends Seeder
{
    /** Shared demo password, the same as in the prototype. Demo only. */
    public const PASSWORD = 'password123!';

    public function run(): void
    {
        $password = Hash::make(self::PASSWORD);

        $accounts = [
            // Shown as buttons on the login page
            ['Dr. Sarah Mitchell', 'sarah.mitchell@hospital.demo', Role::DOCTOR, User::STATUS_ACTIVE],
            ['James Rodriguez, RN', 'james.rodriguez@hospital.demo', Role::NURSE, User::STATUS_ACTIVE],
            ['Alex Vance', 'admin@hospital.demo', Role::ADMIN, User::STATUS_ACTIVE],
            ['Jordan Taylor', 'jordan.taylor@hospital.demo', Role::PATIENT, User::STATUS_ACTIVE, [
                'phone' => '01012345678',
                'national_id' => '29801011234567',
                'date_of_birth' => '1998-01-01',
            ]],
            // Other users, to try the user management page
            ['Dr. Emily Chen', 'emily.chen@hospital.demo', Role::DOCTOR, User::STATUS_ACTIVE],
            ['Lisa Park, CPT', 'lisa.park@hospital.demo', Role::NURSE, User::STATUS_ACTIVE],
            ['Dr. Michael Torres', 'michael.torres@hospital.demo', Role::DOCTOR, User::STATUS_PENDING_APPROVAL],
            ['Dr. Robert Kim', 'robert.kim@hospital.demo', Role::DOCTOR, User::STATUS_SUSPENDED],
        ];

        foreach ($accounts as $row) {
            [$name, $email, $role, $status] = $row;

            $user = User::firstOrNew(['email' => $email]);
            $user->forceFill(array_merge([
                'role_id' => Role::idFor($role),
                'full_name' => $name,
                'password_hash' => $password,
                'status' => $status,
                'email_verified_at' => now(),
                'failed_login_count' => 0,
                'locked_until' => null,
            ], $row[4] ?? []))->save();
        }
    }
}
