<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

/**
 * Choose a new password from the emailed link (FR-05). The link works once and
 * expires after 1 hour (config/auth.php).
 */
class NewPasswordController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request, $audit) {
                $user->forceFill([
                    'password_hash' => $request->password,   // hashed by the model's cast
                    'remember_token' => Str::random(60),
                    'failed_login_count' => 0,
                    'locked_until' => null,
                ])->save();

                $audit->log('password_reset', $user, $user->id);

                event(new PasswordReset($user));
            }
        );

        return $status == Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Your password has been changed. You can log in now.')
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
