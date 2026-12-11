<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ReturnUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;

class GoogleController extends Controller
{
    public function redirectToGoogle(Request $request)
    {
        ReturnUrl::remember($request);

        return $this->google()->redirect();
    }

    public function handleGoogleCallback()
    {
        $googleUser = $this->google()->user();

        $user = User::firstOrCreate(
            ['email' => $googleUser->getEmail()],
            [
                'name' => $googleUser->getName(),
                'password' => bcrypt(str()->random(16)), // random password
            ]
        );

        // Google has already confirmed this address.
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        // Assign role if belum ada
        $user->addRole('customer');

        Auth::login($user, true);
        request()->session()->regenerate();

        return redirect()->intended(route('home'))->with('success', 'Login with Google successful!');
    }

    /**
     * The callback follows the host the visitor is on (localhost, a tunnel, the
     * live domain), so one OAuth client serves all of them as long as each
     * callback URL is listed in the Google Cloud console.
     */
    private function google(): GoogleProvider
    {
        /** @var GoogleProvider $driver */
        $driver = Socialite::driver('google');

        return $driver->redirectUrl(route('google.callback'));
    }
}
