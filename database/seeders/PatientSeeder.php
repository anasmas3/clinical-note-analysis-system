<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Fictional clinic records for the prototype's demo notes (NFR-09).
 * Each MRN is the prototype's patient ref without "PT-20" and the dash
 * (PT-2024-0891 -> 240891), so the two are easy to match.
 * None is linked to an account: the patient demo account links in step 6 (FR-47).
 */
class PatientSeeder extends Seeder
{
    public const PATIENTS = [
        // mrn, first, last, gender, date of birth, blood type, allergies [substance => severity]
        ['240891', 'Daniel', 'Hughes', 'male', '1966-03-21', 'A+', ['penicillin' => 'moderate', 'sulfonamides' => 'moderate']],
        ['241234', 'Maria', 'Lopez', 'female', '1979-08-09', 'O+', []],
        ['250056', 'Hannah', 'Brooks', 'female', '1992-06-30', 'B+', ['codeine' => 'moderate']],
        ['240445', 'Omar', 'Farouk', 'male', '1983-10-02', 'O-', ['aspirin' => 'severe']],
        ['250102', 'Lily', 'Adams', 'female', '2020-11-03', null, []],
        ['240667', 'Thomas', 'Reed', 'male', '1969-07-18', 'AB+', []],
        ['240890', 'Nadia', 'Saleh', 'female', '1988-04-25', 'A-', []],
    ];

    public function run(): void
    {
        $createdBy = User::where('email', 'admin@hospital.demo')->value('id');

        foreach (self::PATIENTS as [$mrn, $first, $last, $gender, $dob, $blood, $allergies]) {
            $patient = Patient::updateOrCreate(['mrn' => $mrn], [
                'first_name' => $first,
                'last_name' => $last,
                'gender' => $gender,
                'date_of_birth' => $dob,
                'blood_type' => $blood,
                'created_by' => $createdBy,
            ]);

            $patient->allergies()->delete();
            foreach ($allergies as $substance => $severity) {
                $patient->allergies()->create(['substance' => $substance, 'severity' => $severity]);
            }
        }
    }
}
