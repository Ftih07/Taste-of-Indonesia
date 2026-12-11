<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ReturnUrl;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function show(Request $request)
    {
        ReturnUrl::remember($request);

        return view('auth.register');
    }

    public function register(Request $request)
    {
        // The email field is still named "username" in the form.
        $validated = $request->validate([
            'username' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Password::defaults()],
            'address' => 'nullable|string|max:255',
            'contact' => 'nullable|string|max:255',
        ], [
            'username.email' => 'Enter a valid email address, like name@example.com. You sign in with it.',
            'username.unique' => 'There is already an account with this email. Sign in instead, or reset the password.',
        ], [
            'username' => 'email',
        ]);

        $user = User::create([
            'name' => Str::before($validated['username'], '@'),
            'email' => $validated['username'],
            'password' => $validated['password'],
            'address' => $validated['address'] ?? null,
            'contact' => $validated['contact'] ?? null,
        ]);

        $user->addRole(RoleName::Customer->value);

        // Sends the confirmation link (VerifyEmail, themed in AppServiceProvider).
        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->with('success', "Welcome! We sent a link to {$user->email}: confirm it before your first checkout.");
    }
}
