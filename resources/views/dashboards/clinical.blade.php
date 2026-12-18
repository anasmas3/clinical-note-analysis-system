{{-- Doctor and Nurse dashboard. The note, alert and analysis figures arrive with step 3. --}}
<x-app-layout title="Dashboard">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Clinical Workspace Dashboard</h1>
            <p>Welcome, {{ Auth::user()->full_name }} ({{ Auth::user()->role->label() }}).</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="empty-state">
                <h3>No clinical notes yet</h3>
                <p>Patients, note upload, analysis and alerts arrive in build step 3. Their figures will show here.</p>
            </div>
        </div>
    </div>
</x-app-layout>
