{{-- Layout for pages shown before login: login, sign-up, verify email, password reset. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => $title, 'styles' => ['auth']])
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card-wide" style="max-width: 480px;">
            <div class="auth-header">
                <a href="{{ url('/') }}" class="logo-badge" title="Return to Home">CN</a>
                @if ($heading)
                    <h1>{{ $heading }}</h1>
                @endif
                @if ($subheading)
                    <p class="text-secondary text-small">{{ $subheading }}</p>
                @endif
            </div>

            {{ $slot }}
        </div>
    </div>
</body>
</html>
