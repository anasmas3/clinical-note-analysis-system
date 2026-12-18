{{-- Analytics (SDD screen 17, FR-11): analysis performance, user engagement and system usage for a date range. --}}
@php
    $p = $performance;
    $stars = fn ($v) => $v === null ? '–' : number_format($v, 1);
@endphp
<x-app-layout title="Analytics">
    <div class="page-header">
        <div class="page-header-left">
            <h1>Analytics</h1>
            <p>From {{ $from->format('j M Y') }} to {{ $to->format('j M Y') }}. Ratings, corrections and activity in these dates.</p>
        </div>
    </div>

    @include('partials.form-errors')

    <div class="filter-panel">
        <form method="GET" action="{{ route('admin.analytics') }}" class="search-bar">
            <div class="filter-group">
                <label class="text-small" for="from">From</label>
                <input type="date" id="from" name="from" value="{{ $from->toDateString() }}" class="form-input" style="width: auto;">
                <label class="text-small" for="to">To</label>
                <input type="date" id="to" name="to" value="{{ $to->toDateString() }}" class="form-input" style="width: auto;">
                <button type="submit" class="btn btn-secondary">Show</button>
                <a href="{{ route('admin.analytics', ['from' => now()->subDays(29)->toDateString(), 'to' => now()->toDateString()]) }}" class="btn btn-link">Last 30 days</a>
                <a href="{{ route('admin.analytics') }}" class="btn btn-link">All time</a>
            </div>
        </form>
    </div>

    <h2 class="section-title">Analysis performance</h2>
    <div class="dash-grid mb-md">
        <div class="stat-card span-3">
            <div class="stat-card-label">Average accuracy</div>
            <div class="stat-card-value">{{ $stars($p['accuracy']) }}<span class="stat-card-unit"> / 5</span></div>
            <p class="stat-card-note">From {{ $p['ratings'] }} {{ Str::plural('rating', $p['ratings']) }}.</p>
        </div>
        <div class="stat-card span-3">
            <div class="stat-card-label">Average usefulness</div>
            <div class="stat-card-value">{{ $stars($p['usefulness']) }}<span class="stat-card-unit"> / 5</span></div>
            <p class="stat-card-note">Doctors' and nurses' star ratings.</p>
        </div>
        <div class="stat-card span-3">
            <div class="stat-card-label">Findings corrected</div>
            <div class="stat-card-value">{{ $p['correctedShare'] === null ? '–' : number_format($p['correctedShare'], 1).'%' }}</div>
            <p class="stat-card-note">{{ $p['corrections'] }} added, edited or removed out of {{ $p['entities'] }} findings.</p>
        </div>
        <div class="stat-card span-3">
            <div class="stat-card-label">Average analysis time</div>
            <div class="stat-card-value">{{ $p['avgMs'] === null ? '–' : number_format($p['avgMs']) }}<span class="stat-card-unit"> ms</span></div>
            <p class="stat-card-note">{{ $p['failed'] }} {{ Str::plural('analysis', $p['failed']) }} failed. The target is under 2 seconds (NFR-13).</p>
        </div>
    </div>

    <h2 class="section-title">System usage</h2>
    <div class="dash-grid mb-md">
        <div class="card span-8">
            <div class="card-header">
                <div>
                    <h3>Notes and analyses per {{ $usage['perMonth'] ? 'month' : 'day' }}</h3>
                    <p>{{ array_sum($usage['notes']) }} {{ Str::plural('note', array_sum($usage['notes'])) }} written, {{ array_sum($usage['analyses']) }} {{ Str::plural('analysis', array_sum($usage['analyses'])) }} run. A note that is edited or retried is analysed again.</p>
                </div>
            </div>
            <div class="card-body">
                <h4 class="chart-title">Notes written</h4>
                <x-bar-chart :data="$usage['notes']" label="Notes written per {{ $usage['perMonth'] ? 'month' : 'day' }}" />
                <h4 class="chart-title">Analyses run</h4>
                <x-bar-chart :data="$usage['analyses']" label="Analyses run per {{ $usage['perMonth'] ? 'month' : 'day' }}" class="chart-alt" />
            </div>
        </div>
        <div class="card span-4">
            <div class="card-header">
                <div>
                    <h3>How notes arrived</h3>
                    <p>Typed in CNAS or uploaded, by file type.</p>
                </div>
            </div>
            <div class="card-body">
                <x-bar-chart :data="['Typed' => $usage['typed']] + $usage['uploads']" label="Notes by input type" />
            </div>
        </div>
    </div>

    <h2 class="section-title">User engagement</h2>
    <div class="dash-grid">
        <div class="stat-card span-4">
            <div class="stat-card-label">Active users</div>
            <div class="stat-card-value">{{ $engagement['activeUsers'] }}</div>
            <p class="stat-card-note">Different people who logged in.</p>
        </div>
        <div class="stat-card span-4">
            <div class="stat-card-label">Forum activity</div>
            <div class="stat-card-value">{{ $engagement['threads'] + $engagement['posts'] }}</div>
            <p class="stat-card-note">{{ $engagement['threads'] }} new {{ Str::plural('thread', $engagement['threads']) }} and {{ $engagement['posts'] }} {{ Str::plural('reply', $engagement['posts']) }}.</p>
        </div>
        <div class="stat-card span-4">
            <div class="stat-card-label">Note authors</div>
            <div class="stat-card-value">{{ $engagement['authors'] }}</div>
            <p class="stat-card-note">Doctors and nurses who wrote at least one note.</p>
        </div>
        <div class="card span-12">
            <div class="card-header"><h3>Notes per user</h3></div>
            <div class="card-body" style="padding-top: 4px;">
                @forelse ($engagement['notesPerUser'] as $row)
                    <div class="list-row">
                        <span class="avatar avatar-sm" aria-hidden="true">{{ $row['user']->initials() }}</span>
                        <div class="list-row-main">
                            <div class="list-row-title">{{ $row['user']->full_name }}</div>
                            <div class="list-row-sub">{{ $row['user']->role->label() }}</div>
                        </div>
                        <div class="meter bar-meter" aria-hidden="true"><span style="width: {{ round($row['notes'] / $engagement['notesPerUser']->max('notes') * 100) }}%"></span></div>
                        <strong>{{ $row['notes'] }} {{ Str::plural('note', $row['notes']) }}</strong>
                    </div>
                @empty
                    <p class="text-secondary">No notes in these dates.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
