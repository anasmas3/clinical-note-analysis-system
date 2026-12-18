{{-- Patient portal overview (final phase). Booking and records arrive in step 6. --}}
<x-app-layout title="Patient Portal">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Patient Portal</h1>
            <p>Welcome, {{ Auth::user()->full_name }}.</p>
        </div>
    </div>

    <div class="alert alert-info" role="status">
        <div class="alert-content">
            Your account is not linked to a clinic record yet. At your next visit, the clinic checks your national ID card and links your records (FR-47).
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <h3>Appointments and records are coming</h3>
                <p>Booking, your appointments and your records arrive in build step 6.</p>
            </div>
        </div>
    </div>
</x-app-layout>
