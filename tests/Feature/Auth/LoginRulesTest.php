<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-03, FR-04, FR-08: who may log in, and the 5-attempt lockout.
 */
class LoginRulesTest extends TestCase
{
    use RefreshDatabase;

    private function login(User $user, string $password = 'password')
    {
        return $this->post('/login', ['email' => $user->email, 'password' => $password]);
    }

    public function test_active_user_logs_in_and_the_login_is_audited(): void
    {
        $user = User::factory()->create();

        $this->login($user)->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login);
        $this->assertDatabaseHas('audit_logs', ['action' => 'login', 'user_id' => $user->id]);
    }

    public function test_email_is_not_case_sensitive(): void
    {
        $user = User::factory()->create(['email' => 'doc@example.com']);

        $this->post('/login', ['email' => 'Doc@Example.com', 'password' => 'password']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_five_wrong_passwords_lock_the_account_for_15_minutes(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 4; $i++) {
            $this->login($user, 'wrong')->assertSessionHasErrors('email');
        }
        $this->assertSame(4, $user->fresh()->failed_login_count);

        $this->login($user, 'wrong');
        $this->assertTrue($user->fresh()->isLocked());
        $this->assertDatabaseHas('audit_logs', ['action' => 'lockout', 'user_id' => $user->id]);

        // Even the right password is refused while locked
        $this->login($user)->assertSessionHasErrors('email');
        $this->assertGuest();

        // After 15 minutes the right password works again
        $this->travel(16)->minutes();
        $this->login($user);
        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, $user->fresh()->failed_login_count);
    }

    public function test_correct_password_resets_the_failed_count(): void
    {
        $user = User::factory()->create();

        $this->login($user, 'wrong');
        $this->login($user, 'wrong');
        $this->login($user);

        $this->assertSame(0, $user->fresh()->failed_login_count);
    }

    public function test_account_waiting_for_approval_cannot_log_in(): void
    {
        $user = User::factory()->pendingApproval()->create();

        $this->login($user)->assertSessionHasErrors(['email' => 'Your account is waiting for an administrator to approve it. You can log in once it is approved.']);

        $this->assertGuest();
    }

    public function test_suspended_account_cannot_log_in(): void
    {
        $user = User::factory()->suspended()->create();

        $this->login($user)->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_unverified_account_is_sent_to_the_check_your_email_page(): void
    {
        $user = User::factory()->unverified()->create();

        $this->login($user);

        $this->get('/dashboard')->assertRedirect(route('verification.notice'));
    }

    public function test_suspending_a_logged_in_user_logs_them_out_on_their_next_click(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $user->suspend();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_unknown_email_gets_the_generic_message(): void
    {
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'whatever1'])
            ->assertSessionHasErrors(['email' => trans('auth.failed')]);

        $this->assertDatabaseHas('audit_logs', ['action' => 'login_failed', 'user_id' => null]);
    }
}
