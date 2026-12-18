<?php

namespace Database\Seeders;

use App\Models\DoctorSchedule;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo working hours for every active doctor, as in the prototype (mock-data.js
 * doctorSchedule): Sunday to Thursday, 10:00-14:00, 20-minute slots. Doctors set
 * their own hours in step 6 (FR-48).
 */
class ScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $doctors = User::whereHas('role', fn ($q) => $q->where('name', 'doctor'))
            ->where('status', User::STATUS_ACTIVE)->get();

        foreach ($doctors as $doctor) {
            foreach ([0, 1, 2, 3, 4] as $day) {
                DoctorSchedule::updateOrCreate(
                    ['doctor_id' => $doctor->id, 'day_of_week' => $day],
                    ['start_time' => '10:00', 'end_time' => '14:00', 'slot_minutes' => 20],
                );
            }
        }
    }
}
