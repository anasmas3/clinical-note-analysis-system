<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Login with email and password (FR-04).
 *
 * Checks, in order:
 *  1. account not locked (5 wrong passwords in a row lock it for 15 minutes)
 *  2. password correct
 *  3. account not waiting for approval (FR-03) and not suspended (FR-08)
 * An unverified email is allowed through: the "verified" middleware then shows the
 * "check your email" page, where the link can be sent again (FR-02).
 */
class LoginRequest extends FormRequest
{
    /** Extra guard against guessing many different emails from one computer. */
    private const MAX_ATTEMPTS_PER_IP = 30;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(AuditLogger $audit): void
    {
        $this->ensureIpIsNotRateLimited();

        $user = User::where('email', mb_strtolower(trim((string) $this->input('email'))))->first();

        if (! $user) {
            RateLimiter::hit($this->ipKey());
            $audit->log('login_failed', userId: null);
            $this->fail(trans('auth.failed'));
        }

        if ($user->isLocked()) {
            $audit->log('login_locked', $user, $user->id);
            $this->fail($this->lockedMessage($user));
        }

        if (! Hash::check((string) $this->input('password'), $user->password_hash)) {
            RateLimiter::hit($this->ipKey());
            $nowLocked = $user->recordFailedLogin();
            $audit->log($nowLocked ? 'lockout' : 'login_failed', $user, $user->id);

            if ($nowLocked) {
                $this->fail($this->lockedMessage($user));
            }

            $left = User::MAX_FAILED_LOGINS - $user->failed_login_count;
            $this->fail(trans('auth.failed')." {$left} ".($left === 1 ? 'attempt' : 'attempts').' left before the account is locked for '.User::LOCKOUT_MINUTES.' minutes.');
        }

        if ($user->status === User::STATUS_PENDING_APPROVAL) {
            $this->fail('Your account is waiting for an administrator to approve it. You can log in once it is approved.');
        }

        if ($user->status === User::STATUS_SUSPENDED) {
            $this->fail('Your account is suspended. Please contact the administrator.');
        }

        Auth::login($user, $this->boolean('remember'));
        $user->recordSuccessfulLogin();
        RateLimiter::clear($this->ipKey());
        $audit->log('login', $user, $user->id);
    }

    private function lockedMessage(User $user): string
    {
        $minutes = max(1, (int) ceil(now()->diffInSeconds($user->locked_until) / 60));

        return "This account is locked after 5 wrong passwords. Try again in {$minutes} ".($minutes === 1 ? 'minute' : 'minutes').'.';
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['email' => $message]);
    }

    private function ensureIpIsNotRateLimited(): void
    {
        if (RateLimiter::tooManyAttempts($this->ipKey(), self::MAX_ATTEMPTS_PER_IP)) {
            $this->fail(trans('auth.throttle', ['seconds' => RateLimiter::availableIn($this->ipKey()), 'minutes' => 1]));
        }
    }

    private function ipKey(): string
    {
        return 'login-ip:'.$this->ip();
    }
}
