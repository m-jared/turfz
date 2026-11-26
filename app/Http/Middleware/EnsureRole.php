<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * FR-02: restricts owner routes to owners and booking routes to players.
 * Usage: ->middleware('role:owner') or ->middleware('role:player').
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, match (true) {
                in_array('owner', $roles, true) => 'This page is only available to turf owners.',
                in_array('player', $roles, true) => 'Only player accounts can do this. Sign up as a player to book turfs.',
                default => 'You are not allowed to view this page.',
            });
        }

        return $next($request);
    }
}
