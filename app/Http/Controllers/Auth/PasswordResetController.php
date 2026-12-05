<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * "Forgot password" for customers, sellers and couriers (one users table).
 * The reply never says whether an email has an account.
 */
class PasswordResetController extends Controller
{
    private const MAX_REQUESTS = 5;

    private const DECAY_SECONDS = 600;

    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => 'required|email|max:255']);

        $key = 'password-reset|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_REQUESTS)) {
            throw ValidationException::withMessages([
                'email' => 'Too many requests. Try again in '.ceil(RateLimiter::availableIn($key) / 60).' minutes.',
            ]);
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

        // The broker also throttles repeat links per account; either way the answer is the same.
        Password::sendResetLink(['email' => Str::lower(trim((string) $request->input('email')))]);

        return back()->with('success', 'If an account uses that email, a link to choose a new password is on its way. It works for 60 minutes.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => 'required|string',
            'email' => 'required|email|max:255',
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $resetUser = null;

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use (&$resetUser) {
                $user->forceFill([
                    'password' => $password, // hashed by the model cast
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
                $resetUser = $user;
            },
        );

        if ($status !== Password::PASSWORD_RESET || ! $resetUser instanceof User) {
            throw ValidationException::withMessages([
                'email' => $status === Password::INVALID_TOKEN
                    ? 'This reset link has expired or was already used. Ask for a new one.'
                    : 'We could not reset the password for that email.',
            ]);
        }

        // Couriers sign in on their own page.
        $login = $resetUser->hasRole(RoleName::Partner->value) && ! $resetUser->roles()->whereIn('name', [RoleName::Customer->value, RoleName::Seller->value])->exists()
            ? 'partner.login'
            : 'login';

        return redirect()->route($login)->with('success', 'Your password has been changed. Sign in with the new one.');
    }
}
