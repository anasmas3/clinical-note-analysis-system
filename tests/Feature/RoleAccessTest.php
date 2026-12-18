<?php

namespace Tests\Feature;

use App\Http\Middleware\IdleTimeout;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-06 (idle timeout) and FR-07 (role check on every page, own menu per role).
 */
class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_show_access_denied_to_other_roles(): void
    {
        foreach (['doctor', 'nurse', 'patient'] as $role) {
            $user = User::factory()->role($role)->create();

            $this->actingAs($user)->get('/admin/users')->assertForbidden()->assertSee('Access denied');
            $this->actingAs($user)->get('/admin/audit-log')->assertForbidden();
        }

        $this->actingAs(User::factory()->admin()->create())->get('/admin/users')->assertOk();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/users')->assertRedirect(route('login'));
    }

    public function test_each_role_sees_its_own_dashboard_and_menu(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertSee('Clinical Workspace Dashboard')->assertSee('Alerts')->assertDontSee('User Management');

        $this->actingAs(User::factory()->nurse()->create())->get('/dashboard')
            ->assertSee('Clinical Workspace Dashboard')->assertDontSee('Alerts')->assertDontSee('User Management');

        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')
            ->assertSee('System Administration')->assertSee('User Management')->assertSee('Audit Log');

        $this->actingAs(User::factory()->patient()->create())->get('/dashboard')
            ->assertSee('Patient Portal')->assertSee('My Records')->assertDontSee('User Management');
    }

    public function test_idle_session_is_logged_out_after_the_timeout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();

        $this->travel(16)->minutes();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'logout_idle', 'user_id' => $user->id]);
    }

    public function test_activity_within_the_timeout_keeps_the_session(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard');

        $this->travel(10)->minutes();
        $this->get('/dashboard')->assertOk();
        $this->travel(10)->minutes();
        $this->get('/dashboard')->assertOk();
    }

    public function test_timeout_comes_from_the_settings_table(): void
    {
        SystemSetting::create(['setting_key' => 'session_timeout_min', 'setting_value' => '5']);

        $this->actingAs(User::factory()->create())->get('/dashboard');
        $this->travel(6)->minutes();

        $this->get('/dashboard')->assertRedirect(route('login'));
    }
}
