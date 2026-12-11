<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Remembers the page someone was on when they chose to sign in, so login
 * (email or Google) brings them back there instead of the home page.
 * A page that already set the intended URL (the auth middleware) wins.
 */
class ReturnUrl
{
    /** Pages that make no sense to return to after signing in. */
    private const SKIP = ['login', 'register', 'logout', 'forgot-password', 'reset-password', 'auth/*', 'email/*', 'partner/login'];

    public static function remember(Request $request): void
    {
        if ($request->session()->has('url.intended')) {
            return;
        }

        $previous = url()->previous();
        $parts = parse_url($previous);

        if (($parts['host'] ?? null) !== $request->getHost() || $previous === $request->fullUrl()) {
            return;
        }

        $path = trim($parts['path'] ?? '/', '/');

        foreach (self::SKIP as $pattern) {
            if (fnmatch($pattern, $path)) {
                return;
            }
        }

        $request->session()->put('url.intended', $previous);
    }
}
