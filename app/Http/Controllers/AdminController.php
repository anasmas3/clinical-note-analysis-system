<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin pages (SDD screens 14 and 21): user management (FR-03, FR-08) and the audit log (FR-12).
 * Every route here has the role:admin middleware.
 */
class AdminController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    // ----- User management (FR-08) -----

    public function users(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(array_keys(Role::LABELS))],
            'status' => ['nullable', Rule::in(array_keys(User::STATUS_LABELS))],
        ]);

        $users = User::query()
            ->when($filters['q'] ?? null, fn ($q, $search) => $q->where(fn ($q) => $q
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->whereHas('role', fn ($q) => $q->where('name', $role)))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            // Accounts waiting for approval first, then by name
            ->orderByRaw('status = ? desc', [User::STATUS_PENDING_APPROVAL])
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'filters' => $filters,
            'roles' => Role::orderBy('id')->get(),
            'pendingCount' => User::where('status', User::STATUS_PENDING_APPROVAL)->count(),
        ]);
    }

    /** FR-03: let a verified staff sign-up log in. */
    public function approve(User $user): RedirectResponse
    {
        abort_unless($user->status === User::STATUS_PENDING_APPROVAL, 422, 'Only accounts waiting for approval can be approved.');

        $user->approve();
        $this->audit->log('approve', $user);

        return back()->with('status', "{$user->full_name} can now log in.");
    }

    /** FR-08: turn down a sign-up. The account is removed (SDD 6.7: pending_approval -> end). */
    public function reject(User $user): RedirectResponse
    {
        abort_unless($user->status === User::STATUS_PENDING_APPROVAL, 422, 'Only accounts waiting for approval can be rejected.');

        $this->audit->log('reject', $user);
        $user->delete();

        return back()->with('status', "The sign-up of {$user->full_name} was rejected.");
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'You cannot suspend your own account.');
        abort_unless($user->status === User::STATUS_ACTIVE, 422, 'Only active accounts can be suspended.');

        $user->suspend();
        $this->audit->log('suspend', $user);

        return back()->with('status', "{$user->full_name} is suspended and can no longer log in.");
    }

    public function reactivate(User $user): RedirectResponse
    {
        abort_unless($user->status === User::STATUS_SUSPENDED, 422, 'Only suspended accounts can be reactivated.');

        $user->reactivate();
        $this->audit->log('reactivate', $user);

        return back()->with('status', "{$user->full_name} is active again.");
    }

    /** FR-08: change a staff member's role. Patient accounts keep the patient role. */
    public function changeRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in([Role::DOCTOR, Role::NURSE, Role::ADMIN])],
        ]);

        abort_if($user->is($request->user()), 422, 'You cannot change your own role.');
        abort_if($user->isPatient(), 422, 'Patient accounts cannot be given a staff role.');

        $user->update(['role_id' => Role::idFor($data['role'])]);
        $user->load('role');
        $this->audit->log('update', $user);

        return back()->with('status', "{$user->full_name} is now a {$user->role->label()}.");
    }

    // ----- Audit log (FR-12) -----

    public function auditLog(Request $request): View
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:30'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $logs = AuditLog::with('user.role')
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<', date('Y-m-d', strtotime($to.' +1 day'))))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.audit-log', [
            'logs' => $logs,
            'filters' => $filters,
            'users' => User::orderBy('full_name')->get(['id', 'full_name']),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
