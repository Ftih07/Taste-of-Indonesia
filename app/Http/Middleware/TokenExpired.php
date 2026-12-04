<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TokenExpired
{
    public function handle(Request $request, Closure $next)
    {
        $created = session('auth_token_created');

        if ($created && now()->diffInMinutes($created) > 30) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['error' => 'Your login session has expired. Please log in again.']);
        }

        return $next($request);
    }
}
