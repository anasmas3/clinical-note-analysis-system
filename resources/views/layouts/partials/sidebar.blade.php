{{-- Sidebar menu.
     Step 0 has only the pages Breeze provides. Step 1 adds a menu per role
     (Doctor, Nurse, Admin, Patient) as in prototype/assets/js/navigation.js. --}}
@php
    $user = Auth::user();
    $menu = [
        'Workspace' => [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => '📊'],
        ],
        'Account' => [
            ['label' => 'My Profile', 'route' => 'profile.edit', 'icon' => '👤'],
        ],
    ];
    $initials = collect(explode(' ', $user->name))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('');
@endphp
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">CN</div>
        <div>
            <div class="sidebar-title">CNAS Portal</div>
            <div class="sidebar-subtitle">Clinical Note Analysis System</div>
        </div>
    </div>

    <nav class="sidebar-nav" aria-label="Main Navigation">
        @foreach ($menu as $section => $items)
            <div class="nav-section">
                <div class="nav-section-title">{{ $section }}</div>
                @foreach ($items as $item)
                    <a href="{{ route($item['route']) }}"
                       class="nav-link {{ request()->routeIs($item['route']) ? 'active' : '' }}"
                       @if (request()->routeIs($item['route'])) aria-current="page" @endif>
                        <span class="nav-link-icon" aria-hidden="true">{{ $item['icon'] }}</span>
                        <span class="nav-link-text">{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach

        <div class="nav-section">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link" style="width: 100%; background: none; border: 0; cursor: pointer; text-align: left;">
                    <span class="nav-link-icon" aria-hidden="true">🚪</span>
                    <span class="nav-link-text">Logout</span>
                </button>
            </form>
        </div>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar">{{ mb_strtoupper($initials) }}</div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name">{{ $user->name }}</div>
                <div class="sidebar-user-role">{{ $user->email }}</div>
            </div>
        </div>
    </div>
</aside>
