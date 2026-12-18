<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Sign-up: FR-01 (staff), FR-02 (verification email), FR-46 (patients).
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/signup')->assertStatus(200)->assertSee('I am signing up as');
    }

    public function test_staff_sign_up_starts_as_pending_email_and_gets_a_verification_email(): void
    {
        Notification::fake();

        $response = $this->post('/signup', [
            'role' => Role::NURSE,
            'full_name' => 'Test Nurse',
            'email' => 'test.nurse@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $user = User::where('email', 'test.nurse@example.com')->first();
        $this->assertSame(User::STATUS_PENDING_EMAIL, $user->status);
        $this->assertSame(Role::NURSE, $user->roleName());
        $this->assertNull($user->national_id);
        Notification::assertSentTo($user, VerifyEmail::class);
        $response->assertRedirect(route('verification.notice'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'create', 'table_name' => 'users', 'record_id' => $user->id]);
    }

    public function test_password_needs_8_characters_with_letters_and_digits(): void
    {
        foreach (['short1', 'onlyletters', '12345678'] as $badPassword) {
            $this->post('/signup', [
                'role' => Role::DOCTOR,
                'full_name' => 'Test Doctor',
                'email' => 'doc@example.com',
                'password' => $badPassword,
                'password_confirmation' => $badPassword,
            ])->assertSessionHasErrors('password');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_patient_sign_up_needs_phone_national_id_and_date_of_birth(): void
    {
        $this->post('/signup', [
            'role' => Role::PATIENT,
            'full_name' => 'Test Patient',
            'email' => 'patient@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors(['phone', 'national_id', 'date_of_birth']);

        $this->post('/signup', [
            'role' => Role::PATIENT,
            'full_name' => 'Test Patient',
            'email' => 'patient@example.com',
            'phone' => '01011112222',
            'national_id' => '29901011234567',
            'date_of_birth' => '1999-01-01',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'patient@example.com', 'national_id' => '29901011234567']);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/signup', [
            'role' => Role::DOCTOR,
            'full_name' => 'Someone',
            'email' => 'taken@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertSessionHasErrors('email');
    }
}
