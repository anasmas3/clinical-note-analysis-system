{{-- Login page. Step 1 changes the email field to "username or email" and adds lockout (FR-04). --}}
<x-guest-layout title="Login" heading="Sign In to CNAS" subheading="Clinical Note Analysis System Portal">
    <x-auth-session-status :status="session('status')" />

    @if (config('cnas.show_demo_accounts'))
        <div class="demo-credentials-box">
            <h4>Demo accounts (fictional, click to fill in):</h4>
            <div class="demo-quick-buttons">
                @foreach ([
                    ['Dr. Sarah Mitchell', 'Doctor', 'badge-primary', 'sarah.mitchell@hospital.demo'],
                    ['James Rodriguez, RN', 'Nurse', 'badge-teal', 'james.rodriguez@hospital.demo'],
                    ['Jordan Taylor', 'Patient', 'badge-info', 'jordan.taylor@hospital.demo'],
                    ['Alex Vance', 'Admin', 'badge-warning', 'admin@hospital.demo'],
                ] as [$demoName, $demoRole, $demoBadge, $demoEmail])
                    <button type="button" class="demo-quick-btn" data-email="{{ $demoEmail }}">
                        <span><strong>{{ $demoName }}</strong> ({{ $demoRole }})</span>
                        <span class="badge {{ $demoBadge }}">{{ $demoRole }}</span>
                    </button>
                @endforeach
            </div>
            <div class="form-hint">All demo accounts use the password <code>{{ \Database\Seeders\DemoUserSeeder::PASSWORD }}</code></div>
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

        <x-primary-button class="btn-block btn-lg" style="margin-top: var(--space-md);">Login</x-primary-button>
    </form>

    <div style="text-align: center; margin-top: var(--space-xl); padding-top: var(--space-md); border-top: 1px solid var(--color-border); font-size: var(--font-size-sm);">
        Don't have an account? <a href="{{ route('register') }}"><strong>Sign Up</strong></a>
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
