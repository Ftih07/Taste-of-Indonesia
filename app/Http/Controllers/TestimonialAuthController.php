<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthenticatesByEmail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class TestimonialAuthController extends Controller
{
    use AuthenticatesByEmail;

    public function showRegisterForm()
    {
        return view('auth.testimonial-register');
    }

    public function register(Request $request)
    {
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

        $user->addRole('customer');

        return redirect()->route('testimonial.login')->with('success', 'Account registered successfully!');
    }

    public function showLoginForm()
    {
        return view('auth.testimonial-login');
    }

    public function login(Request $request)
    {
        $this->attemptLogin($request, ['customer', 'seller']);

        return redirect()->intended(route('home'))->with('success', 'Login successful!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('testimonial.login');
    }

    public function editProfile()
    {
        $user = auth()->user();

        return view('auth.testimonial-profile-edit', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'username' => 'required|string|max:255',
            'contact' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user->name = $request->username;
        $user->contact = $request->contact;
        $user->address = $request->address;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            $path = $file->store('profile_pictures', 'public');
            $user->profile_image = $path;
        }

        $user->save();

        // Redirect ke home dengan flash message sukses
        return redirect('/')
            ->with('success', 'Profile updated successfully!');
    }
}
