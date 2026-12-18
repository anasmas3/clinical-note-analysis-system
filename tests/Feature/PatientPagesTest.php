<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FR-13: Doctors and Nurses create, view and update patient records and allergies. */
class PatientPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_doctors_and_nurses_open_patient_pages(): void
    {
        $patient = Patient::factory()->create();

        foreach (['admin', 'patient'] as $role) {
            $this->actingAs(User::factory()->role($role)->create())->get('/patients')->assertForbidden();
        }
        foreach (['doctor', 'nurse'] as $role) {
            $this->actingAs(User::factory()->role($role)->create())->get('/patients')->assertOk()->assertSee($patient->mrn);
        }
    }

    public function test_a_new_patient_gets_an_mrn_and_the_change_is_logged(): void
    {
        $nurse = User::factory()->nurse()->create();

        $response = $this->actingAs($nurse)->post('/patients', [
            'first_name' => 'Mona', 'last_name' => 'Adel', 'gender' => 'female', 'date_of_birth' => '1990-05-01', 'blood_type' => 'O+',
        ]);

        $patient = Patient::where('last_name', 'Adel')->firstOrFail();
        $response->assertRedirect(route('patients.show', $patient));
        $this->assertMatchesRegularExpression('/^\d{6}$/', $patient->mrn);
        $this->assertSame($nurse->id, $patient->created_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'create', 'table_name' => 'patients', 'record_id' => $patient->id]);
    }

    public function test_a_future_date_of_birth_is_refused(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/patients', ['first_name' => 'A', 'last_name' => 'B', 'gender' => 'male', 'date_of_birth' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors(['date_of_birth' => 'The date of birth cannot be in the future.']);
    }

    public function test_search_by_name_or_mrn(): void
    {
        Patient::factory()->create(['first_name' => 'Daniel', 'last_name' => 'Hughes', 'mrn' => '240891']);
        Patient::factory()->create(['first_name' => 'Sara', 'last_name' => 'Nabil', 'mrn' => '111111']);
        $doctor = User::factory()->create();

        $this->actingAs($doctor)->get('/patients?q=daniel+hughes')->assertSee('240891')->assertDontSee('111111');
        $this->actingAs($doctor)->get('/patients?q=1111')->assertSee('Nabil')->assertDontSee('Hughes');
    }

    public function test_allergies_are_added_and_removed(): void
    {
        $this->seed(SettingsSeeder::class);
        $patient = Patient::factory()->create();
        $doctor = User::factory()->create();

        $this->actingAs($doctor)->post("/patients/{$patient->id}/allergies", ['substance' => 'penicillin', 'severity' => 'severe'])
            ->assertSessionHasNoErrors();
        $this->actingAs($doctor)->post("/patients/{$patient->id}/allergies", ['substance' => 'penicillin', 'severity' => 'mild'])
            ->assertSessionHasErrors('substance');

        $allergy = $patient->allergies()->sole();
        $this->actingAs($doctor)->get("/patients/{$patient->id}")->assertOk()->assertSee('Penicillin');
        $this->actingAs($doctor)->delete("/patients/{$patient->id}/allergies/{$allergy->id}");
        $this->assertSame(0, $patient->allergies()->count());
    }
}
