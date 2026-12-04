<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Email + password login shared by the customer/seller and partner forms.
 * The form field is still called "username" for backwards compatibility;
 * it is matched against users.email only.
 */
trait AuthenticatesByEmail
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

    /**
     * @param  list<string>  $allowedRoles
     *
     * @throws ValidationException
     */
    protected function attemptLogin(Request $request, array $allowedRoles): User
    {
        $request->validate([
            'username' => 'required|string|max:255',
            'password' => 'required|string',
        ]);

        $key = Str::transliterate(Str::lower(trim((string) $request->input('username'))).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'error' => 'Too many login attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $user = User::where('email', trim((string) $request->input('username')))->first();

        if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            throw ValidationException::withMessages(['error' => 'Incorrect email or password.']);
        }

        if (! $user->roles()->whereIn('name', $allowedRoles)->exists()) {
            throw ValidationException::withMessages(['error' => 'You do not have access to this area.']);
        }

        RateLimiter::clear($key);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->put('auth_token_created', now());

        return $user;
    }
}
