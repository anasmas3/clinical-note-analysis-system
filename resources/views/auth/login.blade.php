{{-- Login page (FR-04): email and password, with a 5-attempt lockout. --}}
<x-guest-layout title="Login" heading="Welcome back" subheading="Log in to CNAS with your work email.">
    <x-auth-session-status :status="session('status')" />

    @if (config('cnas.show_demo_accounts'))
        <div class="demo-credentials-box">
            <h4>Try a demo account</h4>
            <div class="demo-quick-buttons">
                @foreach ([
                    ['Dr. Sarah Mitchell', 'Doctor', 'SM', 'sarah.mitchell@hospital.demo'],
                    ['James Rodriguez, RN', 'Nurse', 'JR', 'james.rodriguez@hospital.demo'],
                    ['Jordan Taylor', 'Patient', 'JT', 'jordan.taylor@hospital.demo'],
                    ['Alex Vance', 'Admin', 'AV', 'admin@hospital.demo'],
                ] as [$demoName, $demoRole, $demoInitials, $demoEmail])
                    <button type="button" class="demo-quick-btn" data-email="{{ $demoEmail }}">
                        <span class="avatar" aria-hidden="true">{{ $demoInitials }}</span>
                        <span><strong>{{ $demoName }}</strong><small>{{ $demoRole }}</small></span>
                    </button>
                @endforeach
            </div>
            <div class="form-hint">Fictional accounts. Click one to fill in the form; they all use the password <code>{{ \Database\Seeders\DemoUserSeeder::PASSWORD }}</code>.</div>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="form-group">
            <x-input-label for="email" value="Email" :required="true" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="form-group">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-xs);">
                <x-input-label for="password" value="Password" :required="true" style="margin-bottom: 0;" />
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-xs">Forgot password?</a>
                @endif
            </div>
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="form-group">
            <label class="form-check" for="remember_me">
                <input id="remember_me" type="checkbox" name="remember">
                <span>Remember this workstation</span>
            </label>
        </div>

        <x-primary-button class="btn-block btn-lg" style="margin-top: 8px;">Log in</x-primary-button>
    </form>

    <div class="auth-switch">
        New to CNAS? <a href="{{ route('register') }}"><strong>Create an account</strong></a>
    </div>

    @if (config('cnas.show_demo_accounts'))
        <script>
            // Demo only: fills the form with the chosen demo account.
            document.querySelectorAll('.demo-quick-btn').forEach(function (button) {
                button.addEventListener('click', function () {
                    document.getElementById('email').value = button.dataset.email;
                    document.getElementById('password').value = @json(\Database\Seeders\DemoUserSeeder::PASSWORD);
                    document.getElementById('password').focus();
                });
            });
        </script>
    @endif
</x-guest-layout>
