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
     * The icon is a name from resources/views/components/icon.blade.php.
     *
     * @return array<string, array<int, array{label: string, route: string, icon: string, step?: int}>>
     */
    public static function menuFor(User $user): array
    {
        return match ($user->roleName()) {
            Role::ADMIN => [
                'Administration' => [
                    ['label' => 'Admin Dashboard', 'route' => 'dashboard', 'icon' => 'grid'],
                    ['label' => 'User Management', 'route' => 'admin.users.index', 'icon' => 'users'],
                    ['label' => 'Note Submissions', 'route' => 'admin.notes.index', 'icon' => 'notes'],
                    ['label' => 'Appointments', 'route' => 'appointments.index', 'icon' => 'calendar'],
                    ['label' => 'Patient Accounts', 'route' => 'patient-accounts.index', 'icon' => 'link'],
                    ['label' => 'System Settings', 'route' => 'admin.settings', 'icon' => 'settings'],
                ],
                'Analytics & Quality' => [
                    ['label' => 'Analytics', 'route' => 'admin.analytics', 'icon' => 'chart'],
                    ['label' => 'Feedback Review', 'route' => 'admin.feedback', 'icon' => 'feedback'],
                    ['label' => 'Dictionary', 'route' => 'admin.dictionary', 'icon' => 'book'],
                    ['label' => 'Reports', 'route' => 'reports.index', 'icon' => 'report'],
                    ['label' => 'Discussion Forum', 'route' => 'forum.index', 'icon' => 'forum'],
                    ['label' => 'Forum Moderation', 'route' => 'admin.moderation', 'icon' => 'shield'],
                    ['label' => 'Mock EHR (simulated)', 'route' => 'mock-ehr', 'icon' => 'hospital'],
                    ['label' => 'Audit Log', 'route' => 'admin.audit-log', 'icon' => 'history'],
                ],
            ],
            Role::DOCTOR => [
                'Clinical Workspace' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'grid'],
                    ['label' => 'Patients', 'route' => 'patients.index', 'icon' => 'patients'],
                    ['label' => 'New Note', 'route' => 'notes.create', 'icon' => 'upload'],
                    ['label' => 'Alerts', 'route' => 'alerts.index', 'icon' => 'bell'],
                    ['label' => 'Search', 'route' => 'search', 'icon' => 'search'],
                    ],
                'Appointments' => [
                    ['label' => 'Appointments', 'route' => 'appointments.index', 'icon' => 'calendar'],
                    ['label' => 'My Schedule', 'route' => 'schedule', 'icon' => 'calendar-check'],
                    ['label' => 'Patient Accounts', 'route' => 'patient-accounts.index', 'icon' => 'link'],
                ],
                'Reports & Collaboration' => [
                    ['label' => 'Reports', 'route' => 'reports.index', 'icon' => 'report'],
                    ['label' => 'Discussion Forum', 'route' => 'forum.index', 'icon' => 'forum'],
                    ['label' => 'Mock EHR (simulated)', 'route' => 'mock-ehr', 'icon' => 'hospital'],
                ],
            ],
            Role::NURSE => [
                'Clinical Support' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'grid'],
                    ['label' => 'Patients', 'route' => 'patients.index', 'icon' => 'patients'],
                    ['label' => 'New Note', 'route' => 'notes.create', 'icon' => 'upload'],
                    ['label' => 'Search', 'route' => 'search', 'icon' => 'search'],
                ],
                'Collaboration' => [
                    ['label' => 'Discussion Forum', 'route' => 'forum.index', 'icon' => 'forum'],
                ],
            ],
            Role::PATIENT => [
                'My Portal' => [
                    ['label' => 'Overview', 'route' => 'dashboard', 'icon' => 'grid'],
                    ['label' => 'Book Appointment', 'route' => 'portal.book', 'icon' => 'calendar'],
                    ['label' => 'My Appointments', 'route' => 'portal.appointments', 'icon' => 'calendar-check'],
                    ['label' => 'My Records', 'route' => 'portal.records', 'icon' => 'records'],
                ],
            ],
            default => [],
        };
    }

    /** Menu entries every role has. */
    public static function accountItems(): array
    {
        return [
            ['label' => 'My Profile', 'route' => 'profile.edit', 'icon' => 'user'],
        ];
    }

    public static function exists(array $item): bool
    {
        return Route::has($item['route']);
    }
}
