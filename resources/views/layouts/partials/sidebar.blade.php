{{-- Sidebar menu for the logged-in user's role (FR-07). The menus are defined in app/Support/Navigation.php. --}}
@php
    use App\Support\Navigation;

    $user = Auth::user();
    $sections = Navigation::menuFor($user);
    $sections['Account'] = Navigation::accountItems();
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
        @foreach ($sections as $section => $items)
            <div class="nav-section">
                <div class="nav-section-title">{{ $section }}</div>
                @foreach ($items as $item)
                    @if (Navigation::exists($item))
                        @php $active = request()->routeIs($item['route']) || request()->routeIs($item['route'].'.*'); @endphp
                        <a href="{{ route($item['route']) }}" class="nav-link {{ $active ? 'active' : '' }}" @if ($active) aria-current="page" @endif>
                            <span class="nav-link-icon" aria-hidden="true">{{ $item['icon'] }}</span>
                            <span class="nav-link-text">{{ $item['label'] }}</span>
                        </a>
                    @else
                        <span class="nav-link nav-link-soon" title="Not built yet: arrives in build step {{ $item['step'] ?? '?' }}" aria-disabled="true">
                            <span class="nav-link-icon" aria-hidden="true">{{ $item['icon'] }}</span>
                            <span class="nav-link-text">{{ $item['label'] }}</span>
                            <span class="nav-link-step">Step {{ $item['step'] ?? '?' }}</span>
                        </span>
                    @endif
                @endforeach
            </div>
        @endforeach

        <div class="nav-section">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link nav-link-button">
                    <span class="nav-link-icon" aria-hidden="true">🚪</span>
                    <span class="nav-link-text">Logout</span>
                </button>
            </form>
        </div>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar">{{ $user->initials() }}</div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name">{{ $user->full_name }}</div>
                <div class="sidebar-user-role">{{ $user->role->label() }}</div>
            </div>
        </div>
    </div>
</aside>
