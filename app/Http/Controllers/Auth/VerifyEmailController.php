<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * The signed link from the verification email (FR-02, valid 24 hours).
 * Patients become active; staff wait for an Admin to approve them (FR-03).
 */
class VerifyEmailController extends Controller
{
    public function __invoke(EmailVerificationRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            $audit->log('verify_email', $user);
            event(new Verified($user));
        }

        if ($user->status === User::STATUS_PENDING_APPROVAL) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status',
                'Your email is verified. An administrator must now approve your account before you can log in.');
        }

        return redirect()->intended(route('dashboard', absolute: false))->with('status', 'Your email is verified.');
    }
}
