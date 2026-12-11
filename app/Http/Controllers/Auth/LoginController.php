<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\AuthenticatesByEmail;
use App\Http\Controllers\Controller;
use App\Support\ReturnUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Customer and seller sign-in (partners use /partner/login, admins /admin).
 */
class LoginController extends Controller
{
    use AuthenticatesByEmail;

    public function show(Request $request)
    {
        ReturnUrl::remember($request);

        return view('auth.login');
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

        return redirect()->route('login');
    }
}
