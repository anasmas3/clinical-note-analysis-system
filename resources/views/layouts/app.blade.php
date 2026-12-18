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
                    <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open the menu" aria-controls="sidebar" aria-expanded="false"><x-icon name="menu" /></button>
                </div>
                <a href="{{ route('profile.edit') }}" class="account-pill" title="My profile">
                    <span class="account-pill-text">
                        <span class="account-pill-name">{{ Auth::user()->full_name }}</span>
                        <span class="account-pill-role">{{ Auth::user()->role->label() }}</span>
                    </span>
                    <span class="avatar">{{ Auth::user()->initials() }}</span>
                </a>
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

    @inject('settings', 'App\Services\SettingsService')
    <div id="idleWarning" class="alert alert-warning" role="alert" hidden
         style="position: fixed; bottom: 16px; right: 16px; max-width: 360px; z-index: 1000; box-shadow: var(--shadow-lg);">
        <div class="alert-content">You will be logged out in 1 minute because of inactivity. Click anywhere on the page to stay logged in.</div>
    </div>

    <script>
        // FR-06: the server logs out after {{ $settings->int('session_timeout_min') }} idle minutes (IdleTimeout middleware).
        // This warns a minute before, keeps the session alive while the user is active on the page,
        // and reloads when time is up so the login page appears.
        (function () {
            var limitMs = {{ $settings->int('session_timeout_min') }} * 60 * 1000;
            var warning = document.getElementById('idleWarning');
            var lastServerContact = Date.now();
            var lastActivity = Date.now();

            ['click', 'keydown', 'scroll', 'touchstart'].forEach(function (type) {
                document.addEventListener(type, function () { lastActivity = Date.now(); }, { passive: true });
            });

            setInterval(function () {
                var now = Date.now();
                // Active on the page but no request for a while: tell the server, so typing a long note does not time out.
                if (lastActivity > lastServerContact && now - lastServerContact > 60 * 1000) {
                    fetch(window.location.href, { method: 'HEAD', credentials: 'same-origin' });
                    lastServerContact = now;
                }
                var idle = now - Math.max(lastServerContact, lastActivity);
                warning.hidden = !(idle > limitMs - 60 * 1000 && idle < limitMs);
                if (now - lastServerContact > limitMs + 2000) {
                    window.location.reload();
                }
            }, 5000);
        })();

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
