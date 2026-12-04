<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function show()
    {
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
        ]);

        $user = User::create([
            'name' => Str::before($validated['username'], '@'),
            'email' => $validated['username'],
            'password' => $validated['password'],
            'address' => $validated['address'] ?? null,
            'contact' => $validated['contact'] ?? null,
        ]);

        $user->addRole(RoleName::Customer->value);

        return redirect()->route('login')->with('success', 'Account registered successfully!');
    }
}
