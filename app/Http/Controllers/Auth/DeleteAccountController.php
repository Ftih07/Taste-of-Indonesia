<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Users\DeleteAccount;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Self-service account deletion (/account/delete). Confirmed by typing the
 * account's email: Google sign-ins have no password they know.
 */
class DeleteAccountController extends Controller
{
    public function show(Request $request, DeleteAccount $deleteAccount)
    {
        $user = $request->user();

        return view('auth.delete-account', [
            'user' => $user,
            'business' => $user->business,
            'blockers' => $deleteAccount->blockers($user),
        ]);
    }

    public function destroy(Request $request, DeleteAccount $deleteAccount)
    {
        $user = $request->user();

        $request->validate(['email' => 'required|string']);

        if (mb_strtolower(trim($request->string('email'))) !== mb_strtolower($user->email)) {
            throw ValidationException::withMessages(['email' => 'Type the email address of this account to confirm.']);
        }

        if ($blockers = $deleteAccount->blockers($user)) {
            return back()->withErrors(['email' => $blockers[0]]);
        }

        // Sign out first: logout() saves a new remember token on the user,
        // which would write a deleted account back.
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $deleteAccount->handle($user);

        return redirect()->route('home')->with('success', 'Your account has been deleted. Terima kasih for being part of Taste of Indonesia.');
    }
}
