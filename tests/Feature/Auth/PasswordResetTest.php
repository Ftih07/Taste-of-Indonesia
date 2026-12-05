<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    public function test_login_pages_link_to_the_reset_form(): void
    {
        $this->get(route('login'))->assertSee(route('password.request'));
        $this->get(route('partner.login'))->assertSee(route('password.request'));
        $this->get(route('password.request'))->assertOk()->assertSee('Forgot your password?');
    }

    public function test_a_reset_link_is_emailed_without_revealing_whether_the_account_exists(): void
    {
        Notification::fake();
        $user = $this->customer();

        $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('success');
        $this->from(route('password.request'))->post(route('password.email'), ['email' => 'nobody@example.test'])
            ->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $mail = $notification->toMail($user);

            return $mail->subject === 'Choose a new password for Taste of Indonesia'
                && str_contains($mail->actionUrl, route('password.reset', $notification->token, false));
        });
        Notification::assertCount(1);
    }

    public function test_the_link_sets_a_new_password_once(): void
    {
        Notification::fake();
        $user = $this->customer();
        $this->post(route('password.email'), ['email' => $user->email]);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()->assertSee($user->email);

        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');

        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'Rendang2026', 'password_confirmation' => 'Rendang2026'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('Rendang2026', $user->fresh()->password));

        // The token is single-use.
        $this->post(route('password.update'), ['token' => $token, 'email' => $user->email, 'password' => 'Sambal2026', 'password_confirmation' => 'Sambal2026'])
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('Rendang2026', $user->fresh()->password));
    }

    public function test_couriers_are_sent_back_to_the_courier_sign_in(): void
    {
        Notification::fake();
        $partner = $this->userWithRole('partner');
        $this->post(route('password.email'), ['email' => $partner->email]);

        Notification::assertSentTo($partner, ResetPassword::class, function (ResetPassword $n) use ($partner) {
            $this->post(route('password.update'), ['token' => $n->token, 'email' => $partner->email, 'password' => 'Kurir2026x', 'password_confirmation' => 'Kurir2026x'])
                ->assertRedirect(route('partner.login'));

            return true;
        });
    }

    public function test_reset_requests_are_rate_limited(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post(route('password.email'), ['email' => "someone{$i}@example.test"])->assertSessionHasNoErrors();
        }

        $this->post(route('password.email'), ['email' => 'someone6@example.test'])->assertSessionHasErrors('email');
    }
}
