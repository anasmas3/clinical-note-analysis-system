<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FR-03, FR-08 (user management) and FR-12 (audit log).
 */
class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_full_staff_sign_up_flow_ends_with_approval(): void
    {
        $doctor = User::factory()->pendingApproval()->create();

        // Cannot log in yet
        $this->post('/login', ['email' => $doctor->email, 'password' => 'password']);
        $this->assertGuest();

        $this->actingAs($this->admin)->post("/admin/users/{$doctor->id}/approve")->assertRedirect();
        $this->assertSame(User::STATUS_ACTIVE, $doctor->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'approve', 'user_id' => $this->admin->id, 'record_id' => $doctor->id]);

        auth()->logout();
        $this->post('/login', ['email' => $doctor->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($doctor);
    }

    public function test_reject_removes_the_sign_up(): void
    {
        $doctor = User::factory()->pendingApproval()->create();

        $this->actingAs($this->admin)->delete("/admin/users/{$doctor->id}")->assertRedirect();

        $this->assertNull($doctor->fresh());
        $this->assertDatabaseHas('audit_logs', ['action' => 'reject', 'record_id' => $doctor->id]);
    }

    public function test_only_pending_accounts_can_be_approved_or_rejected(): void
    {
        $active = User::factory()->create();

        $this->actingAs($this->admin)->post("/admin/users/{$active->id}/approve")->assertStatus(422);
        $this->actingAs($this->admin)->delete("/admin/users/{$active->id}")->assertStatus(422);
        $this->assertNotNull($active->fresh());
    }

    public function test_suspend_and_reactivate(): void
    {
        $nurse = User::factory()->nurse()->create();

        $this->actingAs($this->admin)->post("/admin/users/{$nurse->id}/suspend");
        $this->assertSame(User::STATUS_SUSPENDED, $nurse->fresh()->status);

        $this->actingAs($this->admin)->post("/admin/users/{$nurse->id}/reactivate");
        $this->assertSame(User::STATUS_ACTIVE, $nurse->fresh()->status);

        $this->assertDatabaseHas('audit_logs', ['action' => 'suspend', 'record_id' => $nurse->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'reactivate', 'record_id' => $nurse->id]);
    }

    public function test_change_role(): void
    {
        $nurse = User::factory()->nurse()->create();

        $this->actingAs($this->admin)->patch("/admin/users/{$nurse->id}/role", ['role' => Role::DOCTOR]);

        $this->assertSame(Role::DOCTOR, $nurse->fresh()->roleName());
        $this->assertDatabaseHas('audit_logs', ['action' => 'update', 'table_name' => 'users', 'record_id' => $nurse->id]);
    }

    public function test_admin_cannot_suspend_or_change_their_own_account(): void
    {
        $this->actingAs($this->admin)->post("/admin/users/{$this->admin->id}/suspend")->assertStatus(422);
        $this->actingAs($this->admin)->patch("/admin/users/{$this->admin->id}/role", ['role' => Role::NURSE])->assertStatus(422);

        $this->assertTrue($this->admin->fresh()->isAdmin());
        $this->assertTrue($this->admin->fresh()->isActive());
    }

    public function test_patients_cannot_be_given_a_staff_role(): void
    {
        $patient = User::factory()->patient()->create();

        $this->actingAs($this->admin)->patch("/admin/users/{$patient->id}/role", ['role' => Role::ADMIN])->assertStatus(422);

        $this->assertTrue($patient->fresh()->isPatient());
    }

    public function test_user_list_filters_by_role_and_status(): void
    {
        User::factory()->create(['full_name' => 'Active Doctor']);
        User::factory()->pendingApproval()->create(['full_name' => 'Waiting Doctor']);
        User::factory()->nurse()->create(['full_name' => 'Some Nurse']);

        $this->actingAs($this->admin)->get('/admin/users?status=pending_approval')
            ->assertSee('Waiting Doctor')->assertDontSee('Active Doctor');

        $this->actingAs($this->admin)->get('/admin/users?role=nurse')
            ->assertSee('Some Nurse')->assertDontSee('Waiting Doctor');

        $this->actingAs($this->admin)->get('/admin/users?q=active')
            ->assertSee('Active Doctor')->assertDontSee('Some Nurse');
    }

    public function test_audit_log_lists_and_filters_events(): void
    {
        $nurse = User::factory()->nurse()->create();
        $this->actingAs($this->admin)->post("/admin/users/{$nurse->id}/suspend");

        $this->actingAs($this->admin)->get('/admin/audit-log')
            ->assertOk()->assertSee('suspend')->assertSee('users #'.$nurse->id);

        $this->actingAs($this->admin)->get('/admin/audit-log?action=approve')
            ->assertOk()->assertDontSee('users #'.$nurse->id);
    }
}
