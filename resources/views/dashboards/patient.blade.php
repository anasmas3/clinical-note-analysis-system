{{-- Patient portal overview (final phase). Booking and records arrive in step 6. --}}
<x-app-layout title="Patient Portal">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Hello, {{ Auth::user()->firstName() }}</h1>
            <p>{{ now()->format('l, j F') }}. Your patient portal.</p>
        </div>
    </div>

    <div class="dash-grid">
        <div class="feature-card span-5">
            <h2>Link your clinic record</h2>
            <p>Your account is not linked to a clinic record yet. At your next visit, bring your national ID card: the clinic checks it and links your records (FR-47).</p>
            <div class="feature-card-action">
                <span class="badge" style="background: rgba(255,255,255,0.25); color: #fff;">Not linked yet</span>
            </div>
        </div>

        <div class="card span-4">
            <div class="card-header"><h3>This week</h3></div>
            <div class="card-body" style="padding-top: 8px;">
                @include('partials.week-strip')
                <p class="stat-card-note">You can book a visit with a doctor here once booking arrives in step 6.</p>
            </div>
        </div>

        <div class="card span-3">
            <div class="card-header"><h3>My records</h3></div>
            <div class="card-body" style="padding-top: 8px;">
                <div class="list-row">
                    <span class="list-row-icon"><x-icon name="records" /></span>
                    <div class="list-row-main">
                        <div class="list-row-sub">Notes your doctor has reviewed will show here, with allergies, medications and results.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
