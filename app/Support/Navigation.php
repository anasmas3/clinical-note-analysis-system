<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Sidebar menu for each role (FR-07), following prototype/assets/js/navigation.js
 * and the screens in SDD 7.2.
 *
 * An item whose route does not exist yet is shown greyed out with its build step,
 * so the menu fills in as each step adds its pages. To add a page: create the route
 * with that name (and the right role middleware); the menu item lights up by itself.
 */
class Navigation
{
    /**
     * @return array<string, array<int, array{label: string, route: string, icon: string, step?: int}>>
     */
    public static function menuFor(User $user): array
    {
        return match ($user->roleName()) {
            Role::ADMIN => [
                'Administration' => [
                    ['label' => 'Admin Dashboard', 'route' => 'dashboard', 'icon' => '🛡️'],
                    ['label' => 'User Management', 'route' => 'admin.users.index', 'icon' => '👥'],
                    ['label' => 'Note Submissions', 'route' => 'admin.notes.index', 'icon' => '📑', 'step' => 4],
                    ['label' => 'Appointments', 'route' => 'appointments.index', 'icon' => '📅', 'step' => 6],
                    ['label' => 'System Settings', 'route' => 'admin.settings', 'icon' => '⚙️', 'step' => 4],
                ],
                'Analytics & Quality' => [
                    ['label' => 'Analytics', 'route' => 'admin.analytics', 'icon' => '📊', 'step' => 4],
                    ['label' => 'Feedback Review', 'route' => 'admin.feedback', 'icon' => '🔬', 'step' => 4],
                    ['label' => 'Dictionary', 'route' => 'admin.dictionary', 'icon' => '📖', 'step' => 4],
                    ['label' => 'Reports', 'route' => 'reports.index', 'icon' => '📈', 'step' => 4],
                    ['label' => 'Forum Moderation', 'route' => 'admin.moderation', 'icon' => '🛡️', 'step' => 5],
                    ['label' => 'Mock EHR (simulated)', 'route' => 'mock-ehr', 'icon' => '🏥', 'step' => 5],
                    ['label' => 'Audit Log', 'route' => 'admin.audit-log', 'icon' => '📜'],
                ],
            ],
            Role::DOCTOR => [
                'Clinical Workspace' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => '📊'],
                    ['label' => 'Patients', 'route' => 'patients.index', 'icon' => '🧑‍⚕️', 'step' => 3],
                    ['label' => 'New Note', 'route' => 'notes.create', 'icon' => '📤', 'step' => 3],
                    ['label' => 'Alerts', 'route' => 'alerts.index', 'icon' => '🚨', 'step' => 3],
                    ['label' => 'Search', 'route' => 'search', 'icon' => '🔍', 'step' => 3],
                    ['label' => 'Appointments', 'route' => 'appointments.index', 'icon' => '📅', 'step' => 6],
                ],
                'Reports & Collaboration' => [
                    ['label' => 'Reports', 'route' => 'reports.index', 'icon' => '📈', 'step' => 4],
                    ['label' => 'Discussion Forum', 'route' => 'forum.index', 'icon' => '💬', 'step' => 5],
                    ['label' => 'Mock EHR (simulated)', 'route' => 'mock-ehr', 'icon' => '🏥', 'step' => 5],
                ],
            ],
            Role::NURSE => [
                'Clinical Support' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => '📊'],
                    ['label' => 'Patients', 'route' => 'patients.index', 'icon' => '🧑‍⚕️', 'step' => 3],
                    ['label' => 'New Note', 'route' => 'notes.create', 'icon' => '📤', 'step' => 3],
                    ['label' => 'Search', 'route' => 'search', 'icon' => '🔍', 'step' => 3],
                ],
                'Collaboration' => [
                    ['label' => 'Discussion Forum', 'route' => 'forum.index', 'icon' => '💬', 'step' => 5],
                ],
            ],
            Role::PATIENT => [
                'My Portal' => [
                    ['label' => 'Overview', 'route' => 'dashboard', 'icon' => '📊'],
                    ['label' => 'Book Appointment', 'route' => 'portal.book', 'icon' => '📅', 'step' => 6],
                    ['label' => 'My Appointments', 'route' => 'portal.appointments', 'icon' => '🗓️', 'step' => 6],
                    ['label' => 'My Records', 'route' => 'portal.records', 'icon' => '📋', 'step' => 6],
                ],
            ],
            default => [],
        };
    }

    /** Menu entries every role has. */
    public static function accountItems(): array
    {
        return [
            ['label' => 'My Profile', 'route' => 'profile.edit', 'icon' => '👤'],
        ];
    }

    public static function exists(array $item): bool
    {
        return Route::has($item['route']);
    }
}
