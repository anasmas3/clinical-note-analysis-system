{{-- Placeholder dashboard. Step 1 sends each role to its own dashboard
     (Doctor/Nurse, Admin, Patient) as in the prototype. --}}
<x-app-layout title="Dashboard">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Clinical Workspace Dashboard</h1>
            <p>Welcome, {{ Auth::user()->name }}.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <p>You're logged in. This is the Laravel version of CNAS (build step 0: project setup).</p>
            <p class="text-small text-secondary">Roles, menus and the real dashboards arrive in step 1.</p>
        </div>
    </div>
</x-app-layout>
