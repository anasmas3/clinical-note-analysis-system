<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * FR-06: log the user out after the idle minutes set in Settings (default 15).
 * Runs on every web request; it only acts when someone is logged in.
 */
class IdleTimeout
{
    public const SESSION_KEY = 'last_activity_at';

    public function __construct(private SettingsService $settings, private AuditLogger $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $limitSeconds = $this->settings->int('session_timeout_min') * 60;
        $last = $request->session()->get(self::SESSION_KEY);

        if ($last !== null && now()->getTimestamp() - $last > $limitSeconds) {
            $this->audit->log('logout_idle', $request->user());

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status',
                'You were logged out after '.$this->settings->int('session_timeout_min').' minutes without activity.');
        }

        $request->session()->put(self::SESSION_KEY, now()->getTimestamp());

        return $next($request);
    }
}
