<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard (SDD screen 3): one page per role.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return view('dashboards.admin', [
                'pendingApprovals' => User::where('status', User::STATUS_PENDING_APPROVAL)->count(),
                'activeByRole' => Role::withCount(['users' => fn ($q) => $q->where('status', User::STATUS_ACTIVE)])->get(),
                'suspended' => User::where('status', User::STATUS_SUSPENDED)->count(),
                'recentEvents' => AuditLog::with('user')->latest('id')->limit(8)->get(),
            ]);
        }

        if ($user->isPatient()) {
            return view('dashboards.patient');
        }

        return view('dashboards.clinical');
    }
}
