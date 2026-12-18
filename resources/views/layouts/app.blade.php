{{-- Layout for every page after login: sidebar, top bar and page content. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => $title, 'styles' => $styles])
</head>
<body>
    <div class="app-layout">
        @include('layouts.partials.sidebar')

        <div class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle navigation menu" aria-controls="sidebar" aria-expanded="false">☰</button>
                    <div class="topbar-breadcrumb">
                        <a href="{{ route('dashboard') }}" class="topbar-breadcrumb-link">CNAS</a>
                        <span class="topbar-breadcrumb-sep">/</span>
                        <span class="topbar-breadcrumb-current">{{ $title ?? 'Dashboard' }}</span>
                    </div>
                </div>
            </header>

            <main class="page-content">
                @if (session('status'))
                    <div class="alert alert-success" role="status">
                        <div class="alert-content">{{ session('status') }}</div>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <script>
        // Opens and closes the sidebar on small screens.
        (function () {
            var button = document.getElementById('mobileMenuBtn');
            var sidebar = document.getElementById('sidebar');
            if (!button || !sidebar) return;
            button.addEventListener('click', function () {
                var open = sidebar.classList.toggle('open');
                button.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        })();
    </script>
</body>
</html>
