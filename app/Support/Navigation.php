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
                    ['label' => 'Note Submissions', 'route' => 'admin.notes.index', 'icon' => 'notes', 'step' => 4],
                    ['label' => 'Appointments', 'route' => 'appointments.index', 'icon' => 'calendar', 'step' => 6],
                    ['label' => 'System Settings', 'route' => 'admin.settings', 'icon' => 'settings', 'step' => 4],
                ],
                'Analytics & Quality' => [
                    ['label' => 'Analytics', 'route' => 'admin.analytics', 'icon' => 'chart', 'step' => 4],
                    ['label' => 'Feedback Review', 'route' => 'admin.feedback', 'icon' => 'feedback', 'step' => 4],
                    ['label' => 'Dictionary', 'route' => 'admin.dictionary', 'icon' => 'book', 'step' => 4],
                    ['label' => 'Reports', 'route' => 'reports.index', 'icon' => 'report', 'step' => 4],
                    ['label' => 'Forum Moderation', 'route' => 'admin.moderation', 'icon' => 'shield', 'step' => 5],
                    ['label' => 'Mock EHR (simulated)', 'route' => 'mock-ehr', 'icon' => 'hospital', 'step' => 5],
                    ['label' => 'Audit Log', 'route' => 'admin.audit-log', 'icon' => 'history'],
                ],
            ],
            Role::DOCTOR => [
                'Clinical Workspace' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'grid'],
                    ['label' => 'Patients', 'route' => 'patients.index', 'icon' => 'patients', 'step' => 3],
                    ['label' => 'New Note', 'route' => 'notes.create', 'icon' => 'upload', 'step' => 3],
                    ['label' => 'Alerts', 'route' => 'alerts.index', 'icon' => 'bell', 'step' => 3],
                    ['label' => 'Search', 'route' => 'search', 'icon' => 'search', 'step' => 3],
                    ['label' => 'Appointments', 'route' => 'appointments.index', 'icon' => 'calendar', 'step' => 6],
                ],
                'Reports & Collaboration' => [
                    ['label' => 'Reports', 'route' => 'reports.index', 'icon' => 'report', 'step' => 4],
                    ['label' => 'Discussion Forum', 'route' => 'forum.index', 'icon' => 'forum', 'step' => 5],
                    ['label' => 'Mock EHR (simulated)', 'route' => 'mock-ehr', 'icon' => 'hospital', 'step' => 5],
                ],
            ],
            Role::NURSE => [
                'Clinical Support' => [
                    ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'grid'],
                    ['label' => 'Patients', 'route' => 'patients.index', 'icon' => 'patients', 'step' => 3],
                    ['label' => 'New Note', 'route' => 'notes.create', 'icon' => 'upload', 'step' => 3],
                    ['label' => 'Search', 'route' => 'search', 'icon' => 'search', 'step' => 3],
                ],
                'Collaboration' => [
                    ['label' => 'Discussion Forum', 'route' => 'forum.index', 'icon' => 'forum', 'step' => 5],
                ],
            ],
            Role::PATIENT => [
                'My Portal' => [
                    ['label' => 'Overview', 'route' => 'dashboard', 'icon' => 'grid'],
                    ['label' => 'Book Appointment', 'route' => 'portal.book', 'icon' => 'calendar', 'step' => 6],
                    ['label' => 'My Appointments', 'route' => 'portal.appointments', 'icon' => 'calendar-check', 'step' => 6],
                    ['label' => 'My Records', 'route' => 'portal.records', 'icon' => 'records', 'step' => 6],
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
