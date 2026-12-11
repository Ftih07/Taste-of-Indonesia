<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|max:255', // display name
            'contact' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = $request->user();
        $user->fill([
            'name' => $validated['username'],
            'contact' => $validated['contact'],
            'address' => $validated['address'],
        ]);

        if (! empty($validated['password'])) {
            $user->password = $validated['password']; // hashed by the model cast
        }

        if ($request->hasFile('profile_picture')) {
            $user->profile_image = $request->file('profile_picture')->store('profile_pictures', 'public');
        }

        $user->save();

        return redirect()->route('home')->with('success', 'Profile updated successfully!');
    }
}
