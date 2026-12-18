<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only active accounts may use CNAS (FR-03, FR-08). If an Admin suspends someone
 * who is logged in, their next click logs them out.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            $message = match ($user->status) {
                User::STATUS_PENDING_APPROVAL => 'Your account is waiting for an administrator to approve it.',
                User::STATUS_SUSPENDED => 'Your account is suspended. Please contact the administrator.',
                default => 'Please verify your email address first.',
            };

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}
