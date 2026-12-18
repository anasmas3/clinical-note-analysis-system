{{-- The menu for the logged-in user's role (FR-07), defined in app/Support/Navigation.php.
     On wide screens it is an icon rail whose labels show as tooltips; on small screens a drawer with labels. --}}
@php
    use App\Support\Navigation;

    $sections = Navigation::menuFor(Auth::user());
@endphp
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="{{ route('dashboard') }}" class="sidebar-logo" aria-label="CNAS dashboard"><x-icon name="mark" /></a>
        <div class="sidebar-brand-text">
            <div class="sidebar-title">CNAS</div>
            <div class="sidebar-subtitle">Clinical Note Analysis System</div>
        </div>
    </div>

    <nav class="sidebar-nav" aria-label="Main navigation">
        @foreach ($sections as $section => $items)
            <div class="nav-section">
                <div class="nav-section-title">{{ $section }}</div>
                @foreach ($items as $item)
                    @include('layouts.partials.nav-item', ['item' => $item])
                @endforeach
            </div>
        @endforeach

        <div class="nav-section nav-section-end">
            @foreach (Navigation::accountItems() as $item)
                @include('layouts.partials.nav-item', ['item' => $item])
            @endforeach
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link nav-link-button">
                    <span class="nav-link-icon"><x-icon name="logout" /></span>
                    <span class="nav-link-text">Logout</span>
                </button>
            </form>
        </div>
    </nav>
</aside>
