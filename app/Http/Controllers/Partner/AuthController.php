<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Concerns\AuthenticatesByEmail;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    use AuthenticatesByEmail;

    public function showLoginForm()
    {
        return view('partner.auth.login');
    }

    public function login(Request $request)
    {
        $this->attemptLogin($request, ['partner']);

        return redirect()->route('partner.orders.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('partner.login');
    }
}
