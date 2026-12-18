<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * FR-07: only the listed roles may open the page. Usage in routes: ->middleware('role:doctor,nurse').
 * Anyone else gets the "Access denied" page (resources/views/errors/403.blade.php).
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole(...$roles)) {
            abort(403, 'Your role does not have access to this page.');
        }

        return $next($request);
    }
}
