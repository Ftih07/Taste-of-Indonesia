<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs a user out after a period without any request (seller dashboard:
 * 2 hours). Activity keeps the session alive, unlike the previous fixed
 * 30-minutes-after-login cut-off.
 */
class LogoutWhenIdle
{
    public function handle(Request $request, Closure $next, int $minutes = 120): Response
    {
        $lastActivity = $request->session()->get('last_activity_at');

        if ($lastActivity !== null && now()->getTimestamp() - $lastActivity > $minutes * 60) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['error' => 'You were signed out after being inactive. Please sign in again.']);
        }

        $request->session()->put('last_activity_at', now()->getTimestamp());

        return $next($request);
    }
}
